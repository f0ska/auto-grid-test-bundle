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

use F0ska\AutoGridBundle\Service\ConfigurationService;
use F0ska\AutoGridTestBundle\Entity\BasicExample;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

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
            $config = self::getContainer()->getParameter('f0ska_auto_grid.config');
            $config['request']['single_parameter_mode'] = true;
            self::getContainer()->set(
                ConfigurationService::class,
                new ConfigurationService($config, $this->requestStack())
            );
        }
        $this->startRequest($query);

        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items'));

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

    public function testHugePageOfEmptyResultShowsEmptyGrid(): void
    {
        $this->startRequest([
            'agId' => 'items',
            'agAction' => 'grid',
            'agParams' => ['page' => (string) PHP_INT_MAX, 'filter' => ['name' => 'missing ' . uniqid()]],
        ]);
        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items'));

        $this->assertCount(1, $crawler->filter('tbody tr'));
        $this->assertStringNotContainsString((string) PHP_INT_MAX, $crawler->filter('tfoot')->html());
    }

    public function testChangedFilterLeavesThePage(): void
    {
        $this->startRequest(['agId' => 'items', 'agAction' => 'grid', 'agParams' => ['page' => 2, 'limit' => 20]]);
        $crawler = $this->renderGrid($this->createGrid(BasicExample::class, 'items'));
        $form = $crawler->filter('form[name="filter-name-items"]');
        parse_str((string) parse_url((string) $form->attr('action'), PHP_URL_QUERY), $query);
        $this->assertSame('2', $query['agParams']['page']);

        $this->startRequest($query, [
            'filter-name-items' => ['name' => 'a', '_token' => $form->filter('[name$="[_token]"]')->attr('value')],
        ]);
        $location = (string) $this->createGrid(BasicExample::class, 'items')->getResponse()?->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame(['limit' => '20', 'filter' => ['name' => 'a']], $query['agParams']);
    }

    public function testOnlyPagesAreRestoredWhileAnotherGridIsUsed(): void
    {
        $pages = ['agId' => 'items', 'agAction' => 'grid', 'agParams' => ['limit' => 50]];
        $this->startRequest($pages);
        $session = $this->requestStack()->getSession();
        $this->createGrid(BasicExample::class, 'items');
        $this->startRequest(['agAction' => 'filter'] + $pages);
        $this->requestStack()->getCurrentRequest()?->setSession($session);
        $this->createGrid(BasicExample::class, 'items');

        $this->startRequest(['agId' => 'other', 'agAction' => 'grid']);
        $this->requestStack()->getCurrentRequest()?->setSession($session);
        $grid = $this->createGrid(BasicExample::class, 'items');

        $this->assertNull($grid->getResponse());
        $this->assertSame('50', $this->renderGrid($grid)->filter('tfoot .btn-group')->last()->filter('.active')->text());
    }
}
