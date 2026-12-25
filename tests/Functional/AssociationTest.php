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

use Closure;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\View\DefaultViewService;
use F0ska\AutoGridTestBundle\Entity\BlogArticleExample;
use F0ska\AutoGridTestBundle\Entity\BlogArticleTagExample;
use F0ska\AutoGridTestBundle\Entity\BlogUserExample;
use F0ska\AutoGridTestBundle\Entity\ContainerExample;
use F0ska\AutoGridTestBundle\Entity\MentionExample;
use F0ska\AutoGridTestBundle\Entity\NewsExample;
use F0ska\AutoGridTestBundle\Entity\SealExample;
use F0ska\AutoGridTestBundle\Entity\ShipmentExample;
use F0ska\AutoGridTestBundle\Entity\ShipmentLabelExample;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;

/**
 * Associated records on the pages of a grid.
 */
class AssociationTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    #[TestWith([10])]
    #[TestWith([50])]
    public function testNumberOfQueriesDoesNotDependOnNumberOfRows(int $limit): void
    {
        $name = bin2hex(random_bytes(6));
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        foreach (range(101, 150) as $number) {
            $user = (new BlogUserExample())
                ->setEmail($name . '@example.test')
                ->setUsername("Author $number")
                ->setLastIp('127.0.0.1');
            $article = (new BlogArticleExample())
                ->setTitle("$name $number")
                ->setContent('Text')
                ->setPublished(true)
                ->setAuthor($user);
            foreach (['First', 'Second'] as $tagName) {
                $tag = (new BlogArticleTagExample())->setName("$tagName tag $number");
                $entityManager->persist($tag);
                $article->addTag($tag);
            }
            $entityManager->persist($user);
            $entityManager->persist($article);
        }
        $entityManager->flush();
        $queries = self::getContainer()->get('doctrine.debug_data_holder');

        $entityManager->clear();
        $queries->reset();
        $this->startRequest(['agId' => 'items', 'agAction' => 'grid', 'agParams' => [
            'filter' => ['title' => $name],
            'order' => ['title' => 'asc'],
            'limit' => $limit,
        ]]);
        $rows = $this->renderGrid($this->createGrid(BlogArticleExample::class, 'items'))->filter('tbody tr');

        // Number of records, records, their authors, their tags, tags to choose in the filter.
        $this->assertCount(5, $queries->getData()['default']);
        $texts = $rows->each(static fn(Crawler $row): string => $row->text());
        $this->assertCount($limit, $texts);
        foreach ($texts as $index => $text) {
            $number = 101 + $index;
            $this->assertStringContainsString("Author $number", $text);
            $this->assertStringContainsString("First tag $number, Second tag $number", $text);
        }
    }

    /**
     * @param Closure(BlogUserExample, int): list<object> $create Creates a record, last in the list, with its associated
     *     records.
     * @param string|null $label Text of the row of the first record, null if the page has no visible association.
     */
    #[DataProvider('associationsLoadedWithTheirRecord')]
    public function testAssociationIsNotLoadedRecordByRecord(
        Closure $create,
        string $field,
        ?string $label,
        array $order = []
    ): void {
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $name = bin2hex(random_bytes(6));
        foreach (range(101, 150) as $number) {
            $user = (new BlogUserExample())->setEmail($name)->setUsername($name)->setLastIp('127.0.0.1');
            $records = [$user, ...$create($user, $number)];
            array_map($entityManager->persist(...), $records);
        }
        $entityManager->flush();
        $class = end($records)::class;
        $this->customize(static function (GridContext $grid) use ($field, $label): GridContext {
            $definition = $grid->definition;
            // The list of a filter would load the targets before the page.
            foreach ($definition->fields as $other) {
                $definition = $definition->withField($other->with(
                    filter: $other->target === null ? $other->filter : null,
                    permissions: $other->name === $field && $label === null
                        ? [new Permission('grid', false)]
                        : $other->permissions
                ));
            }

            return $grid->with(definition: $definition);
        });

        $counts = [];
        foreach ([10, 50] as $limit) {
            $entityManager->clear();
            $queries = self::getContainer()->get('doctrine.debug_data_holder');
            $queries->reset();
            $this->startRequest(['agId' => 'items', 'agAction' => 'grid', 'agParams' => [
                'order' => $order + ['id' => 'desc'],
                'limit' => $limit,
            ]]);
            $rows = $this->renderGrid($this->createGrid($class, 'items'))->filter('tbody tr');
            $counts[] = count($queries->getData()['default']);
            $this->assertCount($limit, $rows);
            if ($label !== null) {
                $this->assertStringContainsString($label, $rows->first()->text());
            }
        }
        $this->assertSame($counts[0], $counts[1]);
    }

    public static function associationsLoadedWithTheirRecord(): iterable
    {
        yield 'inverse side' => [
            static function (BlogUserExample $user, int $number): array {
                $shipment = (new ShipmentExample())->setReference("Shipment $number");

                return [new ShipmentLabelExample($shipment, "Label $number"), $shipment];
            },
            'label',
            'Label 150',
        ];
        yield 'target with subclasses' => [
            static function (BlogUserExample $user, int $number): array {
                $news = (new NewsExample())->setSource('Source')->setHeading("News $number");

                return [$news, new MentionExample("Mention $number", $news)];
            },
            'content',
            'News 150',
        ];
        $createWithAuthor = static function (BlogUserExample $user, int $number): array {
            $article = (new BlogArticleExample())->setTitle('Title')->setContent('')->setPublished(true)->setAuthor($user);

            return [$article, new MentionExample("Mention $number", author: $user)];
        };
        yield 'virtual field' => [$createWithAuthor, 'author:articlesCount', 'Mention 150 - 1'];
        yield 'hidden virtual field' => [$createWithAuthor, 'author:articlesCount', null];
        yield 'hidden virtual field in the order' => [
            $createWithAuthor,
            'author:articlesCount',
            null,
            ['author:articlesCount' => 'desc'],
        ];
    }

    public function testViewServiceOfAssociationIsUsed(): void
    {
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $seal = new SealExample(random_bytes(8), 'Seal ' . bin2hex(random_bytes(4)));
        $container = new ContainerExample('Container', $seal);
        array_map($entityManager->persist(...), [$seal, $container]);
        $entityManager->flush();
        self::getContainer()->get('twig')->setLoader(new ChainLoader([
            new ArrayLoader(['seal' => '[{{ value.name }}|{{ labels is defined ? "labels" }}]']),
            self::getContainer()->get('twig')->getLoader(),
        ]));
        $this->customize(static function (GridContext $grid): GridContext {
            $definition = $grid->definition;

            return $grid->with(definition: $definition->withField(
                $definition->fields['seal']->with(viewService: DefaultViewService::class, viewTemplate: 'seal')
            ));
        });

        $this->startRequest(['agId' => 'items', 'agAction' => 'view', 'agParams' => ['id' => $container->id]]);
        $page = $this->renderGrid($this->createGrid(ContainerExample::class, 'items'));
        $this->assertStringContainsString("[{$seal->name}|]", $page->text());
    }
}
