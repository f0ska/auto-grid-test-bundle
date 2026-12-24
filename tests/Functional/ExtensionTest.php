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
use DateTimeImmutable;
use Doctrine\ORM\Query\Parameter;
use F0ska\AutoGridBundle\Access\RowAction;
use F0ska\AutoGridBundle\Definition\PermissionRule;
use F0ska\AutoGridBundle\Definition\RowActionRule;
use F0ska\AutoGridBundle\Definition\SearchDefinition;
use F0ska\AutoGridBundle\Definition\SelectableAction;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Event\EntityEvent;
use F0ska\AutoGridBundle\Event\ErrorEvent;
use F0ska\AutoGridBundle\Event\ExportEvent;
use F0ska\AutoGridBundle\Event\MassEvent;
use F0ska\AutoGridBundle\Exception\GridUserMessageException;
use F0ska\AutoGridBundle\Exception\RenderException;
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridScope;
use F0ska\AutoGridBundle\Query\Search\DefaultSearch;
use F0ska\AutoGridBundle\Twig\Extension;
use F0ska\AutoGridTestBundle\Entity\BasicExample;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Form\SearchType;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * What listeners and voters of an application can change.
 */
class ExtensionTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    public function testListenerChangesFieldsPermissionsFormOptionsAndScope(): void
    {
        $record = $this->createRecord();
        $other = $this->createRecord();
        $this->listen(CustomizeEvent::EVENT_NAME . '.items', static function (CustomizeEvent $event) use ($record): void {
            $grid = $event->getGrid();
            $definition = $grid->definition;
            $name = $definition->fields['name'];
            $event->setGrid($grid->with(
                definition: $definition
                    ->withField($name->with(
                        label: 'Changed label',
                        formOptions: ['attr' => ['data-changed' => 'yes']] + $name->formOptions
                    ))
                    ->withField($definition->fields['description']->with(permissions: [new PermissionRule(allow: false)]))
                    ->with(permissions: [new PermissionRule('delete', false)]),
                scope: new GridScope('basicExample.name = :name', [new Parameter('name', $record->getName())])
            ));
        });

        $this->startRequest();
        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items'));
        $this->assertStringContainsString('Changed label', $crawler->filter('thead')->text());
        $this->assertStringNotContainsString('Description', $crawler->filter('thead')->text());
        $this->assertStringContainsString((string) $record->getName(), $crawler->filter('tbody')->text());
        $this->assertStringNotContainsString((string) $other->getName(), $crawler->filter('tbody')->text());
        $this->assertCount(1, $crawler->filter('tbody a[href*="agAction=edit"]'));
        $this->assertCount(0, $crawler->filter('button[name^="delete-"]'));

        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items', initialAction: 'create'));
        $this->assertCount(1, $crawler->filter('input[data-changed="yes"]'));
        $this->assertCount(0, $crawler->filter('[name$="[description]"]'));

        $this->startRequest(['agId' => 'items', 'agAction' => 'grid', 'agParams' => ['order' => ['description' => 'asc']]]);
        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items'));
        $this->assertStringContainsString('"description" is not sortable', $crawler->filter('.alert-danger')->text());
    }

    public function testRequestThatListenerEndsIsNotRestored(): void
    {
        $response = new Response('done');
        $this->listen(CustomizeEvent::EVENT_NAME, static function (CustomizeEvent $event) use ($response): void {
            if ($event->getGrid()->state->has('filter')) {
                $event->setResponse($response);
            }
        });
        $query = ['agId' => 'items', 'agAction' => 'grid'];
        $open = function (array $query): AutoGrid {
            $session = $this->requestStack()->getCurrentRequest()?->getSession();
            $this->startRequest($query);
            if ($session !== null) {
                $this->requestStack()->getCurrentRequest()?->setSession($session);
            }

            return $this->createGrid(BasicExample::class, 'items');
        };

        $open($query + ['agParams' => ['limit' => 50]]);
        $this->assertSame(
            $response,
            $open($query + ['agParams' => ['limit' => 20, 'filter' => ['name' => 'a']]])->getResponse()
        );
        $grid = $open(['agId' => 'other'] + $query);

        $this->assertNull($grid->getResponse());
        $this->assertSame('50', $this->renderGrid($grid)->filter('tfoot .btn-group')->last()->filter('.active')->text());
    }

    public function testScopeOfTheGridPageLimitsExportAndMassAction(): void
    {
        $inside = $this->createRecord();
        $outside = $this->createRecord();
        $requested = [];
        $this->listen(CustomizeEvent::EVENT_NAME, static function (
            CustomizeEvent $event
        ) use ($inside, &$requested): void {
            $requested[] = $event->getRequestedAction();
            $grid = $event->getGrid();
            if ($grid->action === 'grid') {
                $event->setGrid($grid->with(
                    definition: $grid->definition->with(
                        massActions: ['mark' => new SelectableAction('Mark', 'mark')],
                        exportActions: ['all' => new SelectableAction('All', 'all', full: true)]
                    ),
                    scope: new GridScope('basicExample.name = :name', [new Parameter('name', $inside->getName())])
                ));
            }
        });
        $exported = $selected = null;
        $this->listen(ExportEvent::EVENT_NAME, static function (ExportEvent $event) use (&$exported): void {
            $exported = $event->getQueryBuilder()->getQuery()->getResult();
        });
        $this->listen(MassEvent::EVENT_NAME, static function (MassEvent $event) use (&$selected): void {
            $selected = $event->getIds();
        });

        $this->startRequest();
        $page = $this->renderGrid($this->createGrid(BasicExample::class, 'items'));
        $ids = ['ids' => [(string) $inside->getId(), (string) $outside->getId()]];
        foreach (['export-items' => ['code' => 'all'], 'mass-items' => ['code' => 'mark'] + $ids] as $name => $values) {
            $form = $page->filter(sprintf('form[name="%s"]', $name));
            parse_str((string) parse_url((string) $form->attr('action'), PHP_URL_QUERY), $query);
            $this->startRequest($query, [$name => $values + [
                '_token' => $form->filter('[name$="[_token]"]')->attr('value'),
            ]]);
            $this->assertNotNull($this->createGrid(BasicExample::class, 'items')->getResponse());
        }

        $this->assertSame([$inside], $exported);
        $this->assertSame([$inside->getId()], $selected);
        $this->assertSame(['grid', 'export', 'mass'], $requested);
    }

    public function testResponseOfListenerEndsTheRequestOfTheGrid(): void
    {
        $response = new Response('done');
        $this->listen(CustomizeEvent::EVENT_NAME, static fn(CustomizeEvent $event) => $event->setResponse($response));
        $this->startRequest();

        $grid = $this->createGrid(BasicExample::class, 'items', initialAction: 'unknown');

        $this->assertSame($response, $grid->getResponse());
        $this->expectException(RenderException::class);
        $this->expectExceptionMessage('getResponse()');
        self::getContainer()->get(Extension::class)->agRender($grid);
    }

    public function testRowRuleDependsOnActionAndCustomization(): void
    {
        $this->useVoter(new class extends Voter {
            protected function supports(string $attribute, mixed $subject): bool
            {
                return $attribute === 'record.open' && $subject instanceof RowAction;
            }

            protected function voteOnAttribute(
                string $attribute,
                mixed $subject,
                TokenInterface $token,
                ?Vote $vote = null
            ): bool {
                return $subject->action !== 'delete' || $subject->entity === $subject->grid->customization['open'];
            }
        });
        $open = $this->createRecord();
        $closed = $this->createRecord();
        $this->addRule(new RowActionRule('record.open', ['edit', 'delete'], withContext: true));

        $this->startRequest();
        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items', customization: ['open' => $open]));
        $openRow = $crawler->filter(sprintf('tbody tr:contains("%s")', $open->getName()));
        $closedRow = $crawler->filter(sprintf('tbody tr:contains("%s")', $closed->getName()));

        $this->assertCount(1, $openRow->filter('a[href*="agAction=edit"]'));
        $this->assertCount(1, $openRow->filter('button[name^="delete-"]'));
        $this->assertCount(1, $closedRow->filter('a[href*="agAction=edit"]'));
        $this->assertCount(0, $closedRow->filter('button[name^="delete-"]'));

        $form = $crawler->filter('form[name="delete-items"]');
        parse_str((string) parse_url((string) $form->attr('action'), PHP_URL_QUERY), $query);
        $this->startRequest($query, ['delete-items' => [
            'id' => $closed->getId(),
            '_token' => $form->filter('[name$="[_token]"]')->attr('value'),
        ]]);
        $crawler = $this->renderGrid(
            $this->createGrid(BasicExample::class, 'items', customization: ['open' => $open])
        );
        $this->assertStringContainsString('Not Allowed', $crawler->filter('.alert-danger')->text());
    }

    public function testRowRuleWithoutVoterFails(): void
    {
        $record = $this->createRecord();
        $this->addRule(new RowActionRule('record.opne', ['view'], denies: true));
        $this->startRequest();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No security voter votes on the attribute "record.opne"');
        $this->createGrid(
            BasicExample::class,
            'items',
            initialAction: 'view',
            initialParameters: ['id' => $record->getId()]
        );
    }

    public function testListenerOfRecordEventChangesItsFormAndTheRedirect(): void
    {
        $record = $this->createRecord();
        $this->listen(EntityEvent::EDIT_EVENT_NAME . '.items', static function (EntityEvent $event): void {
            $grid = $event->getGrid();
            $event->setGrid($grid->with(definition: $grid->definition
                ->withField($grid->fields['description']->with(permissions: [new PermissionRule('edit', false)]))
                ->with(redirectOnSubmit: 'grid')));
        });
        $query = ['agId' => 'items', 'agAction' => 'edit', 'agParams' => ['id' => $record->getId()]];

        $this->startRequest($query);
        $form = $this->renderGrid($this->createGrid(BasicExample::class, 'items'))->filter('form[name="form-items"]');
        $this->assertCount(1, $form->filter('[name="form-items[name]"]'));
        $this->assertCount(0, $form->filter('[name="form-items[description]"]'));

        $values = $form->form(['form-items[name]' => 'Saved'], 'POST')->getPhpValues();
        $this->startRequest($query, $values);
        $location = (string) $this->createGrid(BasicExample::class, 'items')->getResponse()?->headers->get('Location');

        $this->assertStringContainsString('agAction=grid', $location);
        $this->assertSame('Saved', $record->getName());
        $this->assertSame('Kept', $record->getDescription());
    }

    public function testErrorPageUsesTheContextOfTheLastListener(): void
    {
        $record = $this->createRecord();
        $this->listen(EntityEvent::VIEW_EVENT_NAME, static function (EntityEvent $event): void {
            $grid = $event->getGrid();
            $event->setGrid($grid->with(definition: $grid->definition->with(title: 'Changed title')));

            throw new GridUserMessageException('Record is closed');
        });
        $arguments = ['initialAction' => 'view', 'initialParameters' => ['id' => $record->getId()]];

        $this->startRequest();
        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items', ...$arguments));
        $this->assertStringContainsString('Changed title', $crawler->text());
        $this->assertStringContainsString('Record is closed', $crawler->filter('.alert-danger')->text());

        $this->listen(
            ErrorEvent::EVENT_NAME,
            static fn(ErrorEvent $event) => throw new GridUserMessageException('Ask the owner')
        );
        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items', ...$arguments));
        $this->assertStringContainsString('Ask the owner', $crawler->filter('.alert-danger')->text());
    }

    public function testFormTypeOfTheApplicationDefinesTheSearchForm(): void
    {
        $this->listen(CustomizeEvent::EVENT_NAME, static function (CustomizeEvent $event): void {
            $grid = $event->getGrid();
            $event->setGrid($grid->with(definition: $grid->definition->with(
                search: new SearchDefinition(['name'], DefaultSearch::class),
                formTypes: ['search' => SearchType::class]
            )));
        });
        $this->startRequest();

        $crawler = $this->renderGrid($this->createGrid(
            BasicExample::class,
            'items',
            initialParameters: ['search' => ['term' => 'found']]
        ));

        $this->assertSame('found', $crawler->filter('input[type="search"][name="search-items[term]"]')->attr('value'));
    }

    private function createRecord(): BasicExample
    {
        $record = (new BasicExample())
            ->setName('Record ' . bin2hex(random_bytes(6)))
            ->setDescription('Kept')
            ->setEnabled(true)
            ->setPublishAt(new DateTimeImmutable('2026-01-01'));
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->persist($record);
        $entityManager->flush();

        return $record;
    }

    private function listen(string $event, Closure $listener): void
    {
        self::getContainer()->get('event_dispatcher')->addListener($event, $listener);
    }

    private function addRule(RowActionRule $rule): void
    {
        $this->listen(CustomizeEvent::EVENT_NAME, static function (CustomizeEvent $event) use ($rule): void {
            $grid = $event->getGrid();
            $event->setGrid($grid->with(
                definition: $grid->definition->with(rowActionRules: [$rule], defaultOrder: ['id' => 'desc'])
            ));
        });
    }

    private function useVoter(Voter $voter): void
    {
        self::getContainer()->set('security.authorization_checker', new AuthorizationChecker(
            self::getContainer()->get('security.token_storage'),
            new AccessDecisionManager([$voter])
        ));
    }
}
