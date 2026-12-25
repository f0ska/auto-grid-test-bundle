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

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SmokeTest extends WebTestCase
{
    #[DataProvider('demoRoutesProvider')]
    public function testDemoRoutesLoadSuccessfully(string $url): void
    {
        $client = static::createClient();
        $client->request('GET', $url);

        $this->assertResponseIsSuccessful(sprintf('URL "%s" failed to load.', $url));
    }

    public function testNavigationDoesNotCarryParametersOfPresentPage(): void
    {
        $crawler = static::createClient()->request('GET', '/auto-grid/stock/lviv/counting');

        $this->assertSame(
            [
                '/auto-grid/',
                '/auto-grid/field-types',
                '/auto-grid/blog',
                '/auto-grid/employees',
                '/auto-grid/clients',
                '/auto-grid/orders',
                '/auto-grid/photo-contest',
                '/auto-grid/stock',
            ],
            $crawler->filter('.navbar-nav a')->extract(['href'])
        );
    }

    public static function demoRoutesProvider(): array
    {
        $themes = [
            'auto-grid'
        ];

        $pages = [
            '/',
            '/field-types',
            '/blog',
            '/employees',
            '/employees/hr',
            '/clients',
            '/orders',
            '/orders/picking-list',
            '/photo-contest',
            '/photo-contest/submission',
            '/stock',
        ];

        $routes = [];
        foreach ($themes as $theme) {
            foreach ($pages as $page) {
                $routes[] = ["/$theme$page"];
            }
        }

        return $routes;
    }
}
