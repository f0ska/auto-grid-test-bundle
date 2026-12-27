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

use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Listeners, templates and the filter condition of the stock report.
 */
class StockPageTest extends WebTestCase
{
    public function testListenerChoosesTitleAndColumns(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/stock/lviv/counting');

        $this->assertSelectorTextContains('.autogrid', 'Stock in Lviv');
        $this->assertSame(
            ['Shelf', 'SKU', 'Name', 'In stock'],
            $crawler->filter('thead th span[title]')->each(static fn(Crawler $header): string => $header->text())
        );
    }

    public function testTemplatesBeforeAndAfterGridGetItsContext(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/stock');

        $this->assertCount(1, $crawler->filter('.autogrid .stock-report-date'));
        $this->assertCount(1, $crawler->filter('.autogrid .stock-legend'));

        $client->request('GET', '/auto-grid-bootstrap/stock/porto');
        $this->assertSelectorTextContains('.autogrid', 'Stock in Porto');
        $this->assertSelectorNotExists('.stock-legend');
    }

    #[TestWith(['out', 'table-danger'])]
    #[TestWith(['low', 'table-warning'])]
    #[TestWith(['enough', ''])]
    public function testFilterByStockLevelMatchesRowColour(string $level, string $rowClass): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/stock?' . http_build_query([
            'agId' => 'stock',
            'agAction' => 'grid',
            'agParams' => ['filter' => ['quantity' => $level]],
        ]));

        $classes = $crawler->filter('tbody tr')->each(static fn(Crawler $row): string => (string) $row->attr('class'));
        $this->assertSame([$rowClass], array_values(array_unique($classes)));
    }
}
