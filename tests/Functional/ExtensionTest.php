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
use F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Event\EntityEvent;
use F0ska\AutoGridBundle\Exception\GridUserMessageException;
use F0ska\AutoGridBundle\Exception\RenderException;
use F0ska\AutoGridBundle\Grid\GridScope;
use F0ska\AutoGridBundle\Twig\Extension;
use F0ska\AutoGridTestBundle\Entity\Announcement;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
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
                    ->withField($definition->fields['description']->with(permissions: [new Permission(allow: false)]))
                    ->with(permissions: [new Permission('delete', false)]),
                scope: new GridScope('announcement.name = :name', [new Parameter('name', $record->getName())])
            ));
        });

        $this->startRequest();
        $crawler = $this->renderGrid($this->createGrid(Announcement::class, 'items'));
        $this->assertStringContainsString('Changed label', $crawler->filter('thead')->text());
        $this->assertStringNotContainsString('Description', $crawler->filter('thead')->text());
        $this->assertStringContainsString((string) $record->getName(), $crawler->filter('tbody')->text());
        $this->assertStringNotContainsString((string) $other->getName(), $crawler->filter('tbody')->text());
        $this->assertCount(1, $crawler->filter('tbody a[href*="agAction=edit"]'));
        $this->assertCount(0, $crawler->filter('button[name^="delete-"]'));

        $crawler = $this->renderGrid($this->createGrid(Announcement::class, 'items', initialAction: 'create'));
        $this->assertCount(1, $crawler->filter('input[data-changed="yes"]'));
        $this->assertCount(0, $crawler->filter('[name$="[description]"]'));

        $this->startRequest(['agId' => 'items', 'agAction' => 'grid', 'agParams' => ['order' => ['description' => 'asc']]]);
        $crawler = $this->renderGrid($this->createGrid(Announcement::class, 'items'));
        $this->assertStringContainsString('"description" is not sortable', $crawler->filter('.alert-danger')->text());
    }

    public function testGridWithResponseCannotBeRendered(): void
    {
        $this->startRequest();
        $grid = $this->createGrid(Announcement::class, 'items');
        $grid->setResponse(new Response('done'));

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
        $this->addRule(new RowActionPermission('record.open', ['edit', 'delete'], withContext: true));

        $this->startRequest();
        $crawler = $this->renderGrid($this->createGrid(Announcement::class, 'items', customization: ['open' => $open]));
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
            $this->createGrid(Announcement::class, 'items', customization: ['open' => $open])
        );
        $this->assertStringContainsString('Not Allowed', $crawler->filter('.alert-danger')->text());
    }

    public function testRowRuleWithoutVoterFails(): void
    {
        $record = $this->createRecord();
        $this->addRule(new RowActionPermission('record.opne', ['view'], RowActionPermission::Deny));
        $this->startRequest();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No security voter votes on the attribute "record.opne"');
        $this->createGrid(
            Announcement::class,
            'items',
            initialAction: 'view',
            initialParameters: ['id' => $record->getId()]
        );
    }

    #[DataProvider('failingEvents')]
    public function testErrorPageUsesTheContextThatCustomizeListenersLeave(string $event): void
    {
        $record = $this->createRecord();
        $this->listen(CustomizeEvent::EVENT_NAME, static function (CustomizeEvent $event): void {
            $event->setGrid($event->getGrid()->withDefinition(title: 'Changed title'));
        });
        $this->listen($event, static fn() => throw new GridUserMessageException('Record is closed'));

        $this->startRequest();
        $crawler = $this->renderGrid($this->createGrid(
            Announcement::class,
            'items',
            initialAction: 'view',
            initialParameters: ['id' => $record->getId()]
        ));

        $this->assertStringContainsString('Changed title', $crawler->text());
        $this->assertStringContainsString('Record is closed', $crawler->filter('.alert-danger')->text());
    }

    public static function failingEvents(): iterable
    {
        yield 'another listener' => [CustomizeEvent::EVENT_NAME . '.items'];
        yield 'event of the action' => [EntityEvent::VIEW_EVENT_NAME];
    }

    private function createRecord(): Announcement
    {
        $record = (new Announcement())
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

    private function addRule(RowActionPermission $rule): void
    {
        $this->listen(CustomizeEvent::EVENT_NAME, static function (CustomizeEvent $event) use ($rule): void {
            $grid = $event->getGrid();
            $event->setGrid($grid->withDefinition(rowActionPermissions: [$rule], defaultOrder: ['id' => 'desc']));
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
