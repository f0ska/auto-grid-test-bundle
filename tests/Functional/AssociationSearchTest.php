<?php
/*
 * This file is part of the F0ska/AutoGridTest package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociationSearch;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use F0ska\AutoGridBundle\Form\FilterFormBuilder;
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;
use F0ska\AutoGridBundle\Query\Search\DefaultSearch;
use F0ska\AutoGridTestBundle\Entity\BlogArticle;
use F0ska\AutoGridTestBundle\Entity\BlogAuthor;
use F0ska\AutoGridTestBundle\Entity\BlogComment;
use F0ska\AutoGridTestBundle\Entity\BlogTag;
use F0ska\AutoGridTestBundle\Entity\ContainerExample;
use F0ska\AutoGridTestBundle\Entity\SealExample;
use F0ska\AutoGridTestBundle\Entity\WarehouseExample;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Query\CallbackSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\TextType;

/**
 * Choice of associated records by a search on the server.
 */
class AssociationSearchTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    private string $token;

    protected function setUp(): void
    {
        $this->token = bin2hex(random_bytes(6));
    }

    /**
     * @param class-string $class
     */
    #[TestWith([ContainerExample::class, 'seal'])]
    #[TestWith([BlogArticle::class, 'tags'])]
    #[TestWith([BlogArticle::class, 'tags', true])]
    public function testFilterOffersAndAcceptsOnlyRecordsOfTheScope(
        string $class,
        string $field,
        bool $isSingleParameter = false
    ): void {
        if ($isSingleParameter) {
            $this->useSingleParameter();
        }
        $this->enableSearch($field);
        $inScope = $this->createRecord($class, 'inside');
        $this->createRecord($class, 'outside');
        $scope = ['context' => [$class === BlogArticle::class ? 'title' : 'name' => $inScope]];

        $this->startRequest();
        $grid = $this->createGrid($class, 'items', ...$scope);
        $form = $this->renderGrid($grid)->filter(sprintf('form[name="filter-%s-items"]', $field));
        $context = $grid->getContext()['grid']->with(action: 'filter');
        $this->assertCount(0, $form->filter('option'));

        $limited = $this->search($form->filter('select'), $class, $scope);
        $this->assertSame(['inside ' . $this->token], array_column($limited['results'], 'label'));
        $all = $this->search($form->filter('select'), $class);
        $this->assertSame(
            ['inside ' . $this->token, 'outside ' . $this->token],
            array_column($all['results'], 'label')
        );

        [$inside, $outside] = array_column($all['results'], 'value');
        $isMultiple = $form->filter('select[multiple]')->count() > 0;
        foreach ([[$inside, true], [$outside, false]] as [$value, $isAccepted]) {
            $this->submit($form, $class, $field, $isMultiple ? [$value] : $value, $scope);
            $submitted = self::getContainer()->get(FilterFormBuilder::class)
                ->buildFilterForm($context, $context->fields[$field])
                ->handleRequest($this->requestStack()->getCurrentRequest());
            $this->assertSame($isAccepted, $submitted->get($field)->isValid(), $value);

            $this->startRequest();
            $rows = $this->renderGrid($this->createGrid($class, 'items', ...$scope, initialParameters: [
                'filter' => [$field => $isMultiple ? [$value] : $value],
            ]))->filter('tbody')->text();
            $this->assertSame($isAccepted, str_contains($rows, $inScope));
        }
    }

    public function testEditFormOffersAndAcceptsOnlyChoicesOfItsOptions(): void
    {
        $token = $this->token;
        $this->enableSearch('seal', formOptions: [
            'query_builder' => static fn(EntityRepository $seals): QueryBuilder => $seals
                ->createQueryBuilder('seal')
                ->where('seal.name <> :excluded')
                ->setParameter('excluded', 'excluded ' . $token)
                ->orderBy('seal.name', 'DESC'),
        ]);
        foreach (['excluded', 'other', 'present'] as $name) {
            $this->createRecord(ContainerExample::class, $name);
        }
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $container = $entityManager->getRepository(ContainerExample::class)->findOneBy(['name' => 'present ' . $token]);
        $excluded = $entityManager->getRepository(SealExample::class)->findOneBy(['name' => 'excluded ' . $token]);
        // The scope restricts the records of the grid and not their possible targets.
        $scope = ['context' => ['name' => $container->name]];

        $openForm = function () use ($container, $scope): Crawler {
            $this->startRequest(['agId' => 'items', 'agAction' => 'edit', 'agParams' => ['id' => $container->id]]);

            return $this->renderGrid($this->createGrid(ContainerExample::class, 'items', ...$scope))
                ->filter('form[name="form-items"]');
        };
        $form = $openForm();
        $this->assertSame(['present ' . $token], $form->filter('option:not([value=""])')->extract(['_text']));

        $answer = $this->search($form->filter('select'), ContainerExample::class, $scope);
        $this->assertSame(['present ' . $token, 'other ' . $token], array_column($answer['results'], 'label'));

        $form = $openForm();
        $refused = $this->submit($form, ContainerExample::class, 'seal', '~' . bin2hex($excluded->chip), $scope);
        $this->assertNull($refused->getResponse());
        $this->assertCount(1, $this->renderGrid($refused)->filter('form[name="form-items"] .invalid-feedback'));

        $saved = $this->submit($form, ContainerExample::class, 'seal', $answer['results'][1]['value'], $scope);
        $this->assertTrue($saved->getResponse()?->isRedirect());
        $entityManager->refresh($container);
        $this->assertSame('other ' . $token, $container->seal->name);
    }

    /**
     * @param class-string $class Its setter refuses null only for the author of an article.
     */
    #[TestWith([BlogArticle::class, 'author'])]
    #[TestWith([BlogArticle::class, 'author', true])]
    #[TestWith([BlogComment::class, 'article'])]
    public function testMissingRequiredAssociationIsErrorOfItsField(
        string $class,
        string $field,
        bool $isSearch = false
    ): void {
        if ($isSearch) {
            $this->enableSearch($field);
        }
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $title = $this->createRecord(BlogArticle::class, 'article');
        $record = $article = $entityManager->getRepository(BlogArticle::class)->findOneBy(['title' => $title]);
        $authorId = $article->getAuthor()->getId();
        if ($class === BlogComment::class) {
            $record = (new BlogComment())->setComment('Text')->setArticle($article)->setAuthor($article->getAuthor());
            $entityManager->persist($record);
            $entityManager->flush();
        }
        $this->startRequest(['agId' => 'items', 'agAction' => 'edit', 'agParams' => ['id' => $record->getId()]]);
        $form = $this->renderGrid($this->createGrid($class, 'items'))->filter('form[name="form-items"]');

        $refused = $this->submit($form, $class, $field, '', []);
        $this->assertNull($refused->getResponse());
        $form = $this->renderGrid($refused)->filter('form[name="form-items"]');
        $this->assertSame(['This value should not be blank.'], $form->filter('.invalid-feedback')->extract(['_text']));
        $this->assertCount(1, $form->filter(sprintf('select.is-invalid[name="form-items[%s]"]', $field)));
        $entityManager->clear();
        $article = $entityManager->getRepository(BlogArticle::class)->find($article->getId());
        $this->assertSame($authorId, $article->getAuthor()->getId());
    }

    public function testOptionalAssociationIsSavedWithoutValue(): void
    {
        $this->createRecord(ContainerExample::class, 'container');
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $container = $entityManager->getRepository(ContainerExample::class)
            ->findOneBy(['name' => 'container ' . $this->token]);
        $this->startRequest(['agId' => 'items', 'agAction' => 'edit', 'agParams' => ['id' => $container->id]]);
        $form = $this->renderGrid($this->createGrid(ContainerExample::class, 'items'))
            ->filter('form[name="form-items"]');

        $this->assertNotNull($this->submit($form, ContainerExample::class, 'seal', '', [])->getResponse());
        $entityManager->refresh($container);
        $this->assertNull($container->seal);
    }

    /**
     * @param list<Permission> $actions
     * @param list<Permission> $fields
     */
    #[DataProvider('permissions')]
    public function testAccessToFormAndFieldDecides(string $form, array $actions, array $fields, bool $isAnswered): void
    {
        $this->enableSearch('seal');
        $this->customize(static fn(GridContext $grid): GridContext => $grid->with(
            definition: $grid->definition
                ->with(allowedByDefault: false, permissions: $actions)
                ->withField($grid->fields['seal']->with(permissions: $fields))
        ));
        $this->createRecord(ContainerExample::class, 'seal');

        $grid = $this->request(ContainerExample::class, ['agForm' => $form]);
        if ($isAnswered) {
            $this->assertStringContainsString('seal ' . $this->token, (string) $grid->getResponse()?->getContent());

            return;
        }
        $this->assertNull($grid->getResponse());
        $this->assertStringContainsString('Not Allowed', $this->renderGrid($grid)->filter('.alert-danger')->text());
    }

    public static function permissions(): iterable
    {
        foreach (['filter', 'advanced_filter', 'create', 'edit'] as $form) {
            $granted = [new Permission('grid'), new Permission($form)];
            yield $form => [$form, $granted, [], true];
            yield $form . ', denied action' => [$form, [new Permission('grid')], [], false];
            yield $form . ', denied field' => [$form, $granted, [new Permission($form, false)], false];
        }
        yield 'action without the field' => ['view', [new Permission()], [], false];
    }

    #[TestWith([['agForm' => ['filter']]])]
    #[TestWith([['agForm' => 'filter', 'agField' => ['seal']]])]
    #[TestWith([['agForm' => 'filter', 'agTerm' => ['a']]])]
    #[TestWith([['agForm' => 'filter', 'agTerm' => "\xFF"]])]
    #[TestWith([['agForm' => 'filter', 'agField' => 'name']])]
    #[TestWith([['agForm' => 'filter', 'agField' => 'missing']])]
    #[TestWith([[]])]
    public function testUnusableRequestIsGridError(array $parameters): void
    {
        $this->enableSearch('seal');
        $grid = $this->request(ContainerExample::class, $parameters);

        $this->assertNull($grid->getResponse());
        $this->assertCount(1, $this->renderGrid($grid)->filter('.alert-danger'));
    }

    public function testOwnSearchServiceFindsAndOrdersRecords(): void
    {
        self::getContainer()->set(DefaultSearch::class, new CallbackSearch(
            static fn(RecordQueryBuilder $builder, string $term) => $builder
                ->andWhere($builder->getRootAliases()[0] . '.name LIKE :names')
                ->setParameter('names', strrev($term))
                ->orderBy($builder->getRootAliases()[0] . '.name', 'DESC')
        ));
        $this->enableSearch('seal', formOptions: [
            'query_builder' => static fn(EntityRepository $seals): QueryBuilder => $seals
                ->createQueryBuilder('seal')
                ->orderBy('seal.name', 'ASC'),
        ]);
        foreach (['a', 'b'] as $name) {
            $this->createRecord(ContainerExample::class, $name);
        }

        $grid = $this->request(ContainerExample::class, ['agForm' => 'edit', 'agTerm' => strrev('% ' . $this->token)]);
        $this->assertSame(
            ['b ' . $this->token, 'a ' . $this->token],
            array_column(json_decode((string) $grid->getResponse()?->getContent(), true)['results'], 'label')
        );
    }

    public function testJoinOfChoicesDoesNotRepeatRecords(): void
    {
        $token = $this->token;
        $this->enableSearch('author', formOptions: [
            'query_builder' => static fn(EntityRepository $authors): QueryBuilder => $authors
                ->createQueryBuilder('author')
                ->innerJoin(BlogArticle::class, 'article', 'WITH', 'article.author = author')
                ->andWhere('article.title LIKE :title')
                ->setParameter('title', '%' . $token),
        ]);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $author = (new BlogAuthor())->setName('Author ' . $token)->setEmail($token);
        $entityManager->persist($author);
        foreach (range(1, 25) as $number) {
            $entityManager->persist($this->createArticle("$number $token", $author));
        }
        $entityManager->flush();

        $grid = $this->request(BlogArticle::class, ['agField' => 'author', 'agForm' => 'edit']);
        $this->assertSame(
            ['results' => [['value' => (string) $author->getId(), 'label' => 'Author ' . $token]], 'hasMore' => false],
            json_decode((string) $grid->getResponse()?->getContent(), true)
        );
    }

    /**
     * @param class-string $class
     * @param array<string, mixed> $changes
     */
    #[DataProvider('unsupportedFields')]
    public function testUnsupportedFieldFailsWithReason(
        string $class,
        string $field,
        array $changes,
        string $reason
    ): void {
        $this->enableSearch($field, ...$changes);

        $this->expectException(InvalidDefinitionException::class);
        $this->expectExceptionMessageMatches(sprintf('/"%s".*%s/', $field, preg_quote($reason, '/')));
        $this->request($class, ['agForm' => 'edit']);
    }

    public static function unsupportedFields(): iterable
    {
        yield 'list' => [ContainerExample::class, 'seal', ['formOptions' => ['choices' => []]], '"choices"'];
        yield 'buttons' => [ContainerExample::class, 'seal', ['formOptions' => ['expanded' => true]], '"expanded"'];
        yield 'limit' => [
            ContainerExample::class,
            'seal',
            ['formOptions' => [
                'query_builder' => static fn(EntityRepository $seals): QueryBuilder => $seals
                    ->createQueryBuilder('seal')
                    ->setMaxResults(5),
            ]],
            'without a limit',
        ];
        yield 'form type' => [ContainerExample::class, 'seal', ['formType' => TextType::class], 'EntityType'];
        yield 'composite key' => [WarehouseExample::class, 'region', [], 'single identifier'];
        yield 'no association' => [ContainerExample::class, 'name', [], 'needs an association'];
        yield 'searched field' => [
            ContainerExample::class,
            'seal',
            ['associationSearch' => new AssociationSearch('missing')],
            'unknown field "missing"',
        ];
    }

    private function enableSearch(string $field, mixed ...$changes): void
    {
        $this->customize(static fn(GridContext $grid): GridContext => $grid->with(
            definition: $grid->definition->withField($grid->fields[$field]->with(...[
                'associationSearch' => new AssociationSearch('name'),
                ...$changes,
                'formOptions' => ($changes['formOptions'] ?? []) + $grid->fields[$field]->formOptions,
            ]))
        ));
    }

    /**
     * Sends the request of the script for a field of a page.
     *
     * @return array{results: list<array{value: string, label: string}>, hasMore: bool}
     */
    private function search(Crawler $select, string $class, array $arguments = []): array
    {
        parse_str((string) parse_url((string) $select->attr('data-url'), PHP_URL_QUERY), $query);
        $this->startRequest($query + [
            'agForm' => $select->attr('data-form'),
            'agField' => $select->attr('data-field'),
            'agTerm' => $this->token,
        ]);
        $response = $this->createGrid($class, 'items', ...$arguments)->getResponse();
        $this->assertNotNull($response);

        return json_decode((string) $response->getContent(), true);
    }

    private function request(string $class, array $parameters): AutoGrid
    {
        $this->startRequest($parameters + [
            'agId' => 'items',
            'agAction' => 'association_search',
            'agField' => 'seal',
            'agTerm' => $this->token,
        ]);

        return $this->createGrid($class, 'items');
    }

    private function submit(Crawler $form, string $class, string $field, mixed $value, array $arguments): AutoGrid
    {
        parse_str((string) parse_url((string) $form->attr('action'), PHP_URL_QUERY), $query);
        $values = $form->form(null, 'POST')->getPhpValues();
        $values[$form->attr('name')][$field] = $value;
        $this->startRequest($query, $values);

        return $this->createGrid($class, 'items', ...$arguments);
    }

    /**
     * Creates a record and its associated record, both with the returned name.
     */
    private function createRecord(string $class, string $name): string
    {
        $name .= ' ' . $this->token;
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        if ($class === ContainerExample::class) {
            $seal = new SealExample("\xFF\x00" . random_bytes(6), $name);
            $records = [$seal, new ContainerExample($name, $seal)];
        } else {
            $tag = (new BlogTag())->setName($name);
            $author = (new BlogAuthor())->setName($name)->setEmail($name);
            $records = [$tag, $author, $this->createArticle($name, $author)->addTag($tag)];
        }
        array_map($entityManager->persist(...), $records);
        $entityManager->flush();

        return $name;
    }

    private function createArticle(string $title, BlogAuthor $author): BlogArticle
    {
        return (new BlogArticle())->setTitle($title)->setContent('Text')->setPublished(true)->setAuthor($author);
    }
}
