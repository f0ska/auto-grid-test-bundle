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
use F0ska\AutoGridTestBundle\Entity\CorporateClient;
use F0ska\AutoGridTestBundle\Entity\SalesOrder;
use F0ska\AutoGridTestBundle\Enum\OrderStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Row rules, own action and routes, mass actions and exports.
 */
class OrdersPageTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('buttons')]
    public function testStatusDecidesAboutButtons(OrderStatus $status, array $expected): void
    {
        $row = $this->openList($this->createOrder($status))->filter('tbody tr');
        $selectors = [
            'view' => 'a[href*="agAction=view"]',
            'edit' => 'a[href*="agAction=edit"]',
            'cancel' => 'button[name="delete-orders[id]"]',
            'packing slip' => 'a[href*="/packing-slip"]',
            'ship' => 'a[href*="agAction=ship"]',
        ];

        $this->assertSame($expected, array_keys(array_filter(
            $selectors,
            static fn(string $selector): bool => $row->filter($selector)->count() === 1
        )));
    }

    public static function buttons(): iterable
    {
        yield 'new' => [OrderStatus::New, ['view', 'edit', 'cancel']];
        yield 'paid' => [OrderStatus::Paid, ['view', 'cancel']];
        yield 'packing' => [OrderStatus::Packing, ['view', 'packing slip', 'ship']];
        yield 'shipped' => [OrderStatus::Shipped, ['view']];
    }

    public function testShippingNeedsTrackingNumberAndClosesOrder(): void
    {
        $order = $this->createOrder(OrderStatus::Packing);
        $crawler = $this->client->request('GET', $this->openList($order)->filter('a[href*="agAction=ship"]')->attr('href'));

        $crawler = $this->client->submit($crawler->filter('form#ship-order')->form());
        $this->assertStringContainsString('Enter the tracking number', $crawler->filter('form#ship-order')->text());
        $this->assertSame(OrderStatus::Packing, $this->read($order)->getStatus());

        $this->client->submit($crawler->filter('form#ship-order')->form(), ['ship_order[trackingNumber]' => 'DE123']);
        $this->assertResponseRedirects();
        $this->assertSame(OrderStatus::Shipped, $this->read($order)->getStatus());
        $this->assertSame('DE123', $this->read($order)->getTrackingNumber());
    }

    public function testDirectRequestsRespectRowRules(): void
    {
        $new = $this->createOrder(OrderStatus::New);
        $shipped = $this->createOrder(OrderStatus::Shipped);

        $this->client->request('POST', '/auto-grid-bootstrap/orders?' . http_build_query([
            'agId' => 'orders',
            'agAction' => 'ship',
            'agParams' => ['id' => (string) $new->getId()],
        ]), ['ship_order' => ['trackingNumber' => 'DE123']]);
        $this->assertSelectorExists('.alert-danger');
        $this->assertSame(OrderStatus::New, $this->read($new)->getStatus());

        $this->client->request('GET', sprintf('/auto-grid-bootstrap/orders/%s/packing-slip', $new->getId()));
        $this->assertFalse($this->client->getResponse()->isSuccessful());

        $this->cancel($shipped);
        $this->assertSame(OrderStatus::Shipped, $this->read($shipped)->getStatus());
        $this->cancel($new);
        $this->assertSame(OrderStatus::Cancelled, $this->read($new)->getStatus());
    }

    public function testMassActionChangesOnlyAllowedOrders(): void
    {
        $new = $this->createOrder(OrderStatus::New);
        $shipped = $this->createOrder(OrderStatus::Shipped);

        $this->runMassAction('mark_paid', $new, $shipped);
        $this->assertStringContainsString('agAction=grid', (string) $this->client->getResponse()->headers->get('Location'));
        $this->assertSame(OrderStatus::Paid, $this->read($new)->getStatus());
        $this->assertSame(OrderStatus::Shipped, $this->read($shipped)->getStatus());

        $this->runMassAction('start_packing', $new);
        $this->assertResponseRedirects('/auto-grid-bootstrap/orders/picking-list');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('table', (string) $new->getNumber());
    }

    public function testExportsContainCurrentViewOrAllOrders(): void
    {
        $order = $this->createOrder(OrderStatus::New);
        $total = self::getContainer()->get(EntityManagerInterface::class)->getRepository(SalesOrder::class)->count();

        foreach (['export_view' => 1, 'export_all' => $total] as $code => $count) {
            $button = $this->openList($order)->filter(sprintf('button[value="%s"]', $code));
            $this->client->submit($button->form());
            $this->client->followRedirect();
            $this->assertResponseHeaderSame('Content-Disposition', 'attachment; filename=orders.csv');

            $rows = explode("\n", trim($this->client->getInternalResponse()->getContent()));
            $this->assertSame('Number,Client,Total,Status,"Placed at"', $rows[0]);
            $this->assertCount($count + 1, $rows);
        }
    }

    public function testClientIsChosenBySearchInFilterAndForm(): void
    {
        $order = $this->createOrder(OrderStatus::New);
        $list = $this->openList($order);
        $edit = $this->client->request('GET', $list->filter('tbody a[href*="agAction=edit"]')->attr('href'));

        foreach (['filter-client-orders' => $list, 'form-orders' => $edit] as $name => $page) {
            $select = $page->filter(sprintf('select[name="%s[client]"]', $name));
            $this->assertCount($page === $edit ? 1 : 0, $select->filter('option:not([value=""])'));
            $this->client->request('GET', strstr($select->attr('data-url'), '#', true) . '&' . http_build_query([
                'agForm' => $select->attr('data-form'),
                'agField' => $select->attr('data-field'),
            ]));
            $answer = json_decode((string) $this->client->getResponse()->getContent(), true);
            $this->assertCount(20, $answer['results']);
            $this->assertTrue($answer['hasMore']);
        }
    }

    private function openList(SalesOrder $order): Crawler
    {
        return $this->client->request('GET', '/auto-grid-bootstrap/orders?' . http_build_query([
            'agId' => 'orders',
            'agAction' => 'grid',
            'agParams' => ['filter' => ['number' => $order->getNumber()]],
        ]));
    }

    /**
     * Submits the button of another order with the identifier of the given one.
     */
    private function cancel(SalesOrder $order): void
    {
        $form = $this->openList($this->createOrder(OrderStatus::New))->filter('form[name="delete-orders"]')->form();
        $values = $form->getPhpValues();
        $values['delete-orders']['id'] = (string) $order->getId();
        $this->client->request('POST', $form->getUri(), $values);
    }

    private function runMassAction(string $code, SalesOrder ...$orders): void
    {
        $form = $this->openList($orders[0])->filter(sprintf('button[value="%s"]', $code))->form();
        $values = $form->getPhpValues();
        $values['mass-orders']['ids'] = array_map(static fn(SalesOrder $order): string => (string) $order->getId(), $orders);
        $this->client->request('POST', $form->getUri(), $values);
    }

    private function createOrder(OrderStatus $status): SalesOrder
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $order = (new SalesOrder())
            ->setNumber('T-' . bin2hex(random_bytes(6)))
            ->setClient($entityManager->getRepository(CorporateClient::class)->findOneBy([]))
            ->setContents('1 x Oak desk')
            ->setTotal('250.00')
            ->setStatus($status);
        $entityManager->persist($order);
        $entityManager->flush();

        return $order;
    }

    private function read(SalesOrder $order): SalesOrder
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        return $entityManager->find(SalesOrder::class, $order->getId());
    }
}
