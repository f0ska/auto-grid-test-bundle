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

namespace F0ska\AutoGridTestBundle\Enum;

enum OrderStatus: string
{
    case New = 'new';
    case Paid = 'paid';
    case Packing = 'packing';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';
}
