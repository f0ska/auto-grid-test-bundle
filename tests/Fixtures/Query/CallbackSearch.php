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
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;

final readonly class CallbackSearch implements SearchInterface
{
    /**
     * @param Closure(RecordQueryBuilder, string): mixed $callback
     */
    public function __construct(private Closure $callback)
    {
    }

    public function apply(RecordQueryBuilder $builder, string $term, array $fields, GridContext $grid): void
    {
        ($this->callback)($builder, $term);
    }
}
