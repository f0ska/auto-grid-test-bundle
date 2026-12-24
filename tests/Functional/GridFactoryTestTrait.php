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

use F0ska\AutoGridBundle\Factory\AutoGridFactory;
use F0ska\AutoGridBundle\Model\AutoGrid;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Creates and renders grids of entities that have no demo page.
 */
trait GridFactoryTestTrait
{
    private function startRequest(array $query = []): void
    {
        $request = Request::create('/auto-grid/', 'GET', $query);
        $request->attributes->set('_route', 'auto_grid_test_basic');
        $request->attributes->set('_route_params', ['_theme' => 'auto-grid']);
        $request->setSession(new Session(new MockArraySessionStorage()));

        $requestStack = $this->requestStack();
        while ($requestStack->pop() !== null) {
        }
        $requestStack->push($request);
    }

    private function requestStack(): RequestStack
    {
        return self::getContainer()->get(RequestStack::class);
    }

    private function createGrid(string $entityClass, mixed ...$arguments): AutoGrid
    {
        return self::getContainer()->get(AutoGridFactory::class)->create($entityClass, ...$arguments);
    }

    private function renderGrid(AutoGrid $grid): Crawler
    {
        return new Crawler(self::getContainer()->get('twig')->render($grid->getTemplate(), $grid->getContext()));
    }
}
