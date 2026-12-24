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

use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;
use F0ska\AutoGridBundle\Query\Search\SearchInterface;

class CustomFormSearchService implements SearchInterface
{
    public static int $calls = 0;

    public function apply(RecordQueryBuilder $builder, string $term, array $fields, GridContext $grid): void
    {
        self::$calls++;

        $isNegated = str_starts_with(strtolower($term), 'not ');
        $searchTerm = $isNegated ? trim(substr($term, 4)) : $term;

        if ($searchTerm === '') {
            return;
        }

        $expressions = [];
        foreach ($fields as $field) {
            $path = sprintf("COALESCE(%s, '')", $builder->resolvePath($field));
            $expression = $builder->like($path, $searchTerm);
            $expressions[] = $isNegated ? 'NOT (' . $expression . ')' : $expression;
        }

        if ($expressions === []) {
            return;
        }

        $builder->andWhere(
            $isNegated ? $builder->expr()->andX(...$expressions) : $builder->expr()->orX(...$expressions)
        );
    }
}
