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

namespace F0ska\AutoGridTestBundle\Tests\Fixtures\Attribute;

use Attribute;
use F0ska\AutoGridBundle\Attribute\EntityField\Label;

#[Attribute(Attribute::TARGET_PROPERTY)]
class ShortLabel extends Label
{
    public function __construct(string $label)
    {
        parent::__construct(substr($label, 0, 3));
    }
}
