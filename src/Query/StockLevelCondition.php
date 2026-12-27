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

namespace F0ska\AutoGridTestBundle\Query;

use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\Filter\FilterConditionInterface;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;

/**
 * Compares the quantity in stock with the level at which the item is ordered again.
 */
final class StockLevelCondition implements FilterConditionInterface
{
    public const array LEVELS = ['Enough' => 'enough', 'Low' => 'low', 'Out of stock' => 'out'];

    public function buildExpression(
        RecordQueryBuilder $builder,
        string $path,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): mixed {
        $reorderLevel = $builder->resolvePath('reorderLevel');

        return match ($value) {
            'enough' => "$path > $reorderLevel",
            'low' => "$path > 0 AND $path <= $reorderLevel",
            default => "$path = 0",
        };
    }
}
