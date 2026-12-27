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

enum StockPreset: string
{
    case Overview = 'overview';
    case Counting = 'counting';
    case Purchasing = 'purchasing';

    /**
     * @return list<string> Fields in the order of the columns.
     */
    public function getFields(): array
    {
        return match ($this) {
            self::Overview => ['sku', 'name', 'shelf', 'quantity', 'weight', 'supplier', 'expectedDelivery'],
            self::Counting => ['shelf', 'sku', 'name', 'quantity'],
            self::Purchasing => ['supplier', 'sku', 'name', 'quantity', 'reorderLevel', 'expectedDelivery'],
        };
    }
}
