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

use DateTimeImmutable;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Event\EntityEvent;
use F0ska\AutoGridBundle\Event\SaveEvent;
use F0ska\AutoGridTestBundle\Entity\ContestPhoto;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class ContestPhotoSubscriber implements EventSubscriberInterface
{
    private const string PARTICIPANT = 'photo_contest_participant';

    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CustomizeEvent::EVENT_NAME . '.submission' => 'openEditFormAfterCreate',
            EntityEvent::CREATE_EVENT_NAME . '.submission' => 'fillParticipant',
            SaveEvent::EVENT_NAME . '.submission' => 'rememberParticipant',
            SaveEvent::EVENT_NAME . '.moderation' => 'noteModeration',
        ];
    }

    public function openEditFormAfterCreate(CustomizeEvent $event): void
    {
        $grid = $event->getGrid();
        if ($grid->action === 'create') {
            $event->setGrid($grid->withDefinition(redirectOnSubmit: 'edit'));
        }
    }

    public function fillParticipant(EntityEvent $event): void
    {
        /** @var ContestPhoto $entry */
        $entry = $event->getEntity();
        $entry->setParticipant($this->requestStack->getSession()->get(self::PARTICIPANT));
    }

    public function rememberParticipant(SaveEvent $event): void
    {
        /** @var ContestPhoto $entry */
        $entry = $event->getEntity();
        $this->requestStack->getSession()->set(self::PARTICIPANT, $entry->getParticipant());
    }

    public function noteModeration(SaveEvent $event): void
    {
        /** @var ContestPhoto $entry */
        $entry = $event->getEntity();
        $entry->setModeratedAt($entry->getStatus() === ContestPhoto::PENDING ? null : new DateTimeImmutable());
    }
}
