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

use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Event\GridEvent;
use F0ska\AutoGridBundle\Exception\GridUserMessageException;
use F0ska\AutoGridTestBundle\Entity\StockItem;
use F0ska\AutoGridTestBundle\Service\SupplierDeliveries;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class StockReportSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly SupplierDeliveries $deliveries)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CustomizeEvent::EVENT_NAME . '.stock' => 'applyPreset',
            GridEvent::EVENT_NAME . '.stock' => 'addExpectedDeliveries',
        ];
    }

    public function applyPreset(CustomizeEvent $event): void
    {
        $grid = $event->getGrid();
        ['warehouse' => $warehouse, 'preset' => $preset] = $grid->customization;
        $event->setGrid($grid->withDefinition(
            title: sprintf('Stock in %s', $warehouse->name),
            fields: array_map(static fn(string $name) => $grid->fields[$name], $preset->getFields())
        ));
        if ($warehouse->isClosedForStocktaking()) {
            throw new GridUserMessageException(sprintf('The warehouse %s is closed for stocktaking.', $warehouse->name));
        }
    }

    /**
     * Asks once for all items of the page.
     */
    public function addExpectedDeliveries(GridEvent $event): void
    {
        /** @var list<StockItem> $items */
        $items = $event->getEntities();
        $dates = $this->deliveries->findDates(array_map(static fn(StockItem $item) => $item->getSku(), $items));
        foreach ($items as $item) {
            $item->setExpectedDelivery(isset($dates[$item->getSku()]) ? $dates[$item->getSku()]->format('j M Y') : null);
        }
    }
}
