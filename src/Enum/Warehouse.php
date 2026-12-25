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

enum Warehouse: string
{
    case Berlin = 'berlin';
    case Lviv = 'lviv';
    case Porto = 'porto';

    public function isClosedForStocktaking(): bool
    {
        return $this === self::Porto;
    }
}
