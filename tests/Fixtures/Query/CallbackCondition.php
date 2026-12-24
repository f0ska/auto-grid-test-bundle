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

namespace F0ska\AutoGridTestBundle\Tests\Fixtures\Query;

use Closure;
use Doctrine\ORM\QueryBuilder;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\Filter\FilterConditionInterface;

final readonly class CallbackCondition implements FilterConditionInterface
{
    /**
     * @param Closure(QueryBuilder, string, mixed): mixed $callback
     */
    public function __construct(private Closure $callback)
    {
    }

    public function buildExpression(
        QueryBuilder $builder,
        string $path,
        FieldDefinition $field,
        mixed $value,
        GridContext $grid
    ): mixed {
        return ($this->callback)($builder, $path, $value);
    }
}
