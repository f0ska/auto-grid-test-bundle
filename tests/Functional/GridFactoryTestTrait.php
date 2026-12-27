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
use F0ska\AutoGridBundle\BundleConfiguration;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Event\GridEvent;
use F0ska\AutoGridBundle\Factory\AutoGridFactory;
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridContext;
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
    /**
     * @param array<string, mixed>|null $submitted Submitted form values; the session of the last request is kept for them.
     */
    private function startRequest(array $query = [], ?array $submitted = null): void
    {
        $url = '/auto-grid-bootstrap/?' . http_build_query($query);
        $request = Request::create($url, $submitted === null ? 'GET' : 'POST', $submitted ?? []);
        $request->headers->set('Origin', 'http://localhost');
        $request->attributes->set('_route', 'auto_grid_test_announcements');
        $request->attributes->set('_route_params', ['_theme' => 'auto-grid-bootstrap']);

        $requestStack = $this->requestStack();
        $request->setSession(
            $submitted === null
                ? new Session(new MockArraySessionStorage())
                : $requestStack->getSession()
        );
        while ($requestStack->pop() !== null) {
        }
        $requestStack->push($request);
    }

    private function requestStack(): RequestStack
    {
        return self::getContainer()->get(RequestStack::class);
    }

    /**
     * Puts the whole state of a grid into one parameter of its URLs.
     */
    private function useSingleParameter(): void
    {
        $config = self::getContainer()->getParameter('f0ska_auto_grid.config');
        $config['request']['single_parameter_mode'] = true;
        self::getContainer()->set(BundleConfiguration::class, new BundleConfiguration($config));
    }

    /**
     * Changes every grid that is created afterwards.
     *
     * @param Closure(GridContext): GridContext $change
     */
    private function customize(Closure $change): void
    {
        self::getContainer()->get('event_dispatcher')->addListener(
            CustomizeEvent::EVENT_NAME,
            static fn(CustomizeEvent $event) => $event->setGrid($change($event->getGrid()))
        );
    }

    private function createGrid(string $entityClass, mixed ...$arguments): AutoGrid
    {
        return self::getContainer()->get(AutoGridFactory::class)->create($entityClass, ...$arguments);
    }

    private function renderGrid(AutoGrid $grid): Crawler
    {
        return new Crawler(
            self::getContainer()->get('twig')->render($grid->getTemplate(), $grid->getContext()),
            'http://localhost/auto-grid-bootstrap/'
        );
    }

    /**
     * Runs a grid and reads the records of its page.
     *
     * @param array<string, mixed> $state
     *
     * @return array{list<object>, int} Records of the page and the number of all records.
     */
    private function readPage(string $entityClass, array $state, mixed ...$arguments): array
    {
        $page = null;
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $listener = static function (GridEvent $event) use (&$page): void {
            $page = [$event->getEntities(), $event->getCount()];
        };
        $dispatcher->addListener(GridEvent::EVENT_NAME, $listener);
        try {
            $grid = $this->createGrid($entityClass, 'items', ...$arguments, initialParameters: $state);
        } finally {
            $dispatcher->removeListener(GridEvent::EVENT_NAME, $listener);
        }

        return $page ?? $this->fail((string) ($grid->getContext()['grid'] ?? null)?->message);
    }

    /**
     * Compares objects by identity; a message with the exported entities would contain the whole entity manager.
     *
     * @param list<object> $expected
     * @param array{list<object>, int} $page
     */
    private function assertPage(array $expected, array $page): void
    {
        $this->assertSame(
            [array_map(spl_object_id(...), $expected), count($expected)],
            [array_map(spl_object_id(...), $page[0]), $page[1]]
        );
    }
}
