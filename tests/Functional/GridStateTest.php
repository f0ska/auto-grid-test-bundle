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

use DateTimeImmutable;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridTestBundle\Entity\Announcement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * State of a grid that a request describes.
 */
class GridStateTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    #[DataProvider('malformedRequests')]
    public function testMalformedRequestShowsGridError(bool $isSingleParameter, array $query, string $message): void
    {
        if ($isSingleParameter) {
            $this->useSingleParameter();
        }
        $this->startRequest($query);

        $crawler = $this->renderGrid($this->createGrid(Announcement::class, 'items'));

        $this->assertStringContainsStringIgnoringCase($message, $crawler->filter('.alert-danger')->text(''));
    }

    public static function malformedRequests(): iterable
    {
        $grid = ['agId' => 'items', 'agAction' => 'grid'];

        yield 'parameters are scalar' => [false, $grid + ['agParams' => 'x'], 'Bad request'];
        yield 'grid id is an array' => [false, ['agId' => ['items'], 'agAction' => 'grid'], 'Bad request'];
        yield 'action is missing' => [false, ['agId' => 'items'], 'Bad request'];
        yield 'text is not UTF-8' => [false, $grid + ['agParams' => ['filter' => ['name' => "\xFF"]]], 'Bad request'];
        yield 'unknown parameter' => [false, $grid + ['agParams' => ['other' => 1]], 'unknown parameter "other"'];
        yield 'page is an array' => [false, $grid + ['agParams' => ['page' => [1]]], 'page must be'];
        yield 'page is not a number of the platform' => [
            false,
            $grid + ['agParams' => ['page' => '1e30']],
            'page must be',
        ];
        yield 'filter is scalar' => [false, $grid + ['agParams' => ['filter' => 'x']], 'filter must be'];
        yield 'filter value is nested' => [
            false,
            $grid + ['agParams' => ['filter' => ['name' => ['a' => ['b' => 'c']]]]],
            'invalid filter value',
        ];
        yield 'encoded scalar' => [true, ['_ag' => base64_encode('5')], 'Bad request'];
        yield 'encoded text is not JSON' => [true, ['_ag' => 'x'], 'Bad request'];
        yield 'encoded action is missing' => [true, ['_ag' => base64_encode('["items"]')], 'Bad request'];
        yield 'code is an array' => [true, ['_ag' => ['x']], 'Bad request'];
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testLinkOfGridWithIdZeroIsUsed(bool $isSingleParameter): void
    {
        if ($isSingleParameter) {
            $this->useSingleParameter();
        }
        $this->startRequest();
        $link = $this->renderGrid($this->createGrid(Announcement::class, '0'))->selectLink('50')->attr('href');
        parse_str((string) parse_url((string) $link, PHP_URL_QUERY), $query);

        $this->startRequest($query);
        $page = $this->renderGrid($this->createGrid(Announcement::class, '0'));

        $this->assertCount(0, $page->filter('.alert-danger'));
        $this->assertSame('50', $page->filter('tfoot .btn-group')->last()->filter('.active')->text());
    }

    #[TestWith([false, ['agId' => '', 'agAction' => '', 'agParams' => '']])]
    #[TestWith([true, ['_ag' => '']])]
    public function testEmptyRequestAddressesNoGrid(bool $isSingleParameter, array $query): void
    {
        if ($isSingleParameter) {
            $this->useSingleParameter();
        }
        $this->startRequest($query);

        $page = $this->renderGrid($this->createGrid(Announcement::class, 'items'));

        $this->assertCount(0, $page->filter('.alert-danger'));
    }

    public function testHugePageOfEmptyResultShowsEmptyGrid(): void
    {
        $this->startRequest([
            'agId' => 'items',
            'agAction' => 'grid',
            'agParams' => ['page' => (string) PHP_INT_MAX, 'filter' => ['name' => 'missing ' . uniqid()]],
        ]);
        $crawler = $this->renderGrid($this->createGrid(Announcement::class, 'items'));

        $this->assertCount(1, $crawler->filter('tbody tr'));
        $this->assertStringNotContainsString((string) PHP_INT_MAX, $crawler->filter('tfoot')->html());
    }

    public function testChangedFilterLeavesThePage(): void
    {
        $this->startRequest(['agId' => 'items', 'agAction' => 'grid', 'agParams' => ['page' => 2, 'limit' => 20]]);
        $crawler = $this->renderGrid($this->createGrid(Announcement::class, 'items'));
        $form = $crawler->filter('form[name="filter-name-items"]');
        parse_str((string) parse_url((string) $form->attr('action'), PHP_URL_QUERY), $query);
        $this->assertSame('2', $query['agParams']['page']);

        $this->startRequest($query, [
            'filter-name-items' => ['name' => 'a', '_token' => $form->filter('[name$="[_token]"]')->attr('value')],
        ]);
        $location = (string) $this->createGrid(Announcement::class, 'items')->getResponse()?->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame(['limit' => '20', 'filter' => ['name' => 'a']], $query['agParams']);
    }

    public function testOnlyPagesAreRestoredWhileAnotherGridIsUsed(): void
    {
        $pages = ['agId' => 'items', 'agAction' => 'grid', 'agParams' => ['limit' => 50]];
        $this->startRequest($pages);
        $session = $this->requestStack()->getSession();
        $this->createGrid(Announcement::class, 'items');
        foreach ([['agAction' => 'filter'], ['agAction' => 'view', 'agParams' => ['id' => 0]]] as $notPage) {
            $this->startRequest($notPage + $pages);
            $this->requestStack()->getCurrentRequest()?->setSession($session);
            $this->createGrid(Announcement::class, 'items');
        }

        $this->startRequest(['agId' => 'other', 'agAction' => 'grid']);
        $this->requestStack()->getCurrentRequest()?->setSession($session);
        $grid = $this->createGrid(Announcement::class, 'items');

        $this->assertNull($grid->getResponse());
        $this->assertSame('50', $this->renderGrid($grid)->filter('tfoot .btn-group')->last()->filter('.active')->text());
    }

    public function testRestoredPageOfMissingRecordBecomesInitialPage(): void
    {
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $name = 'Deleted ' . bin2hex(random_bytes(6));
        $record = (new Announcement())->setName($name)->setEnabled(true)->setPublishAt(new DateTimeImmutable());
        $entityManager->persist($record);
        $entityManager->flush();
        $view = ['agId' => 'items', 'agAction' => 'view', 'agParams' => ['id' => $record->getId()]];
        $isViewAllowed = true;
        $this->customize(static function (GridContext $grid) use (&$isViewAllowed): GridContext {
            return $grid->action === 'view' ? $grid->withDefinition(
                title: 'Title of the record',
                permissions: [new Permission('view', $isViewAllowed)]
            ) : $grid;
        });
        $this->startRequest($view);
        $session = $this->requestStack()->getSession();
        $this->createGrid(Announcement::class, 'items');
        $open = function (array $query, mixed ...$arguments) use ($session): Crawler {
            $this->startRequest($query);
            $this->requestStack()->getCurrentRequest()?->setSession($session);
            $this->createGrid(Announcement::class, 'other');

            return $this->renderGrid($this->createGrid(Announcement::class, 'items', ...$arguments));
        };
        $useOther = ['agId' => 'other', 'agAction' => 'grid'];
        $this->assertStringContainsString($name, $open($useOther)->text());

        $isViewAllowed = false;
        $this->assertStringContainsString('Not Allowed', $open($useOther)->filter('.alert-danger')->text(''));

        $isViewAllowed = true;
        $missing = ['id' => $record->getId()];
        $entityManager->remove($record);
        $entityManager->flush();
        $page = $open($useOther, initialParameters: ['limit' => 50]);
        $this->assertCount(0, $page->filter('.alert-danger'));
        $this->assertSame('50', $page->filter('tfoot .btn-group')->last()->filter('.active')->text());
        $this->assertStringNotContainsString('Title of the record', $page->text());

        $page = $open($useOther, initialAction: 'view', initialParameters: $missing);
        $this->assertStringContainsString('Not found', $page->filter('.alert-danger')->text(''));
        $this->assertStringContainsString('Not found', $open($view)->filter('.alert-danger')->text(''));
    }
}
