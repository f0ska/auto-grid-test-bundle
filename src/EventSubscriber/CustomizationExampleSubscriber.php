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
use F0ska\AutoGridBundle\Exception\GridUserMessageException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class CustomizationExampleSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            CustomizeEvent::EVENT_NAME                          => 'showMessage',
            CustomizeEvent::EVENT_NAME . '.random-column-order' => 'shuffleColumns',
        ];
    }

    public function showMessage(CustomizeEvent $event): void
    {
        $message = $event->getGrid()->customization['throw_message'] ?? null;
        if ($message !== null) {
            throw new GridUserMessageException($message);
        }
    }

    public function shuffleColumns(CustomizeEvent $event): void
    {
        $grid = $event->getGrid();
        $fields = $grid->definition->fields;
        shuffle($fields);

        $event->setGrid($grid->with(definition: $grid->definition->with(
            fields: $fields,
            title: 'The order of the columns is random on each reload 😁'
        )));
    }
}
