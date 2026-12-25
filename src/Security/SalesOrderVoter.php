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

namespace F0ska\AutoGridTestBundle\Security;

use F0ska\AutoGridTestBundle\Entity\SalesOrder;
use F0ska\AutoGridTestBundle\Enum\OrderStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Decides which step an order may take next.
 *
 * @extends Voter<string, SalesOrder>
 */
final class SalesOrderVoter extends Voter
{
    public const string PAY = 'sales_order.pay';
    public const string PACK = 'sales_order.pack';
    public const string SHIP = 'sales_order.ship';
    public const string CANCEL = 'sales_order.cancel';

    private const array STATUSES = [
        self::PAY => [OrderStatus::New],
        self::PACK => [OrderStatus::Paid],
        self::SHIP => [OrderStatus::Packing],
        self::CANCEL => [OrderStatus::New, OrderStatus::Paid],
    ];

    protected function supports(string $attribute, mixed $subject): bool
    {
        return isset(self::STATUSES[$attribute]) && $subject instanceof SalesOrder;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null
    ): bool {
        return in_array($subject->getStatus(), self::STATUSES[$attribute], true);
    }
}
