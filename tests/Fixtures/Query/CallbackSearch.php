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
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;

final readonly class CallbackSearch implements SearchInterface
{
    /**
     * @param Closure(QueryBuilder, string): mixed $callback
     */
    public function __construct(private Closure $callback)
    {
    }

    public function apply(QueryBuilder $builder, string $term, array $fields, GridContext $grid): void
    {
        ($this->callback)($builder, $term);
    }
}
