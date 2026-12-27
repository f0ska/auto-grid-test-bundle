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

namespace F0ska\AutoGridTestBundle\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Event\ExportEvent;
use F0ska\AutoGridBundle\Event\MassEvent;
use F0ska\AutoGridTestBundle\Entity\SalesOrder;
use F0ska\AutoGridTestBundle\Enum\OrderStatus;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class SalesOrderSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly RequestStack $requestStack
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            MassEvent::EVENT_NAME . '.mark_paid' => 'markPaid',
            MassEvent::EVENT_NAME . '.start_packing' => 'startPacking',
            ExportEvent::EVENT_NAME . '.orders' => 'export',
        ];
    }

    public function markPaid(MassEvent $event): void
    {
        $this->changeStatus($event, OrderStatus::Paid);
    }

    public function startPacking(MassEvent $event): void
    {
        $this->changeStatus($event, OrderStatus::Packing);
        $event->setRedirectUrl($this->urlGenerator->generate(
            'auto_grid_test_orders_picking_list',
            $event->getGrid()->route->prefixParameters
        ));
    }

    public function export(ExportEvent $event): void
    {
        $file = 'orders-' . bin2hex(random_bytes(16)) . '.csv';
        $csv = fopen(sys_get_temp_dir() . '/' . $file, 'w');
        fputcsv($csv, ['Number', 'Client', 'Total', 'Status', 'Placed at'], escape: '');
        /** @var SalesOrder $order */
        foreach ($event->getQueryBuilder()->getQuery()->toIterable() as $order) {
            fputcsv($csv, [
                $order->getNumber(),
                $order->getClient()?->getName(),
                $order->getTotal(),
                $order->getStatus()->name,
                $order->getPlacedAt()->format('Y-m-d H:i'),
            ], escape: '');
        }
        fclose($csv);

        $event->setRedirectUrl($this->urlGenerator->generate('auto_grid_test_orders_export', ['file' => $file]));
    }

    /**
     * The event names only the orders for which the row rules allow the action.
     */
    private function changeStatus(MassEvent $event, OrderStatus $status): void
    {
        $orders = $this->entityManager->getRepository(SalesOrder::class)->findBy(['id' => $event->getIds()]);
        foreach ($orders as $order) {
            $order->setStatus($status);
        }
        $this->entityManager->flush();

        /** @var FlashBagAwareSessionInterface $session */
        $session = $this->requestStack->getSession();
        $session->getFlashBag()->add('success', sprintf('Orders now "%s": %d', $status->name, count($orders)));
    }
}
