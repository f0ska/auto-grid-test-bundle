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

namespace F0ska\AutoGridTestBundle\Service;

use DateTimeImmutable;

/**
 * Stands for the system of the suppliers that knows the next deliveries.
 */
final class SupplierDeliveries
{
    /**
     * @param list<string> $skus
     *
     * @return array<string, DateTimeImmutable> Dates by SKU; an item without a delivery is missing.
     */
    public function findDates(array $skus): array
    {
        $dates = [];
        foreach ($skus as $sku) {
            $days = crc32($sku) % 30;
            if ($days > 9) {
                $dates[$sku] = new DateTimeImmutable("+$days days");
            }
        }

        return $dates;
    }
}
