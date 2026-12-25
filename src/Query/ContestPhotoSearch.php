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

use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;

/**
 * Finds the photos that contain the term, and after "not " those that do not.
 */
final class ContestPhotoSearch implements SearchInterface
{
    public function apply(RecordQueryBuilder $builder, string $term, array $fields, GridContext $grid): void
    {
        $isNegated = str_starts_with(strtolower($term), 'not ');
        $term = $isNegated ? trim(substr($term, 4)) : $term;
        $matches = array_map(
            static fn(string $field): string => $builder->like($builder->resolvePath($field), $term),
            $fields
        );

        $builder->andWhere(sprintf($isNegated ? 'NOT (%s)' : '(%s)', implode(' OR ', $matches)));
    }
}
