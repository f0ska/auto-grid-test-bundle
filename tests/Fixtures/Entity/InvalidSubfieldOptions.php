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

namespace F0ska\AutoGridTestBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;

#[ORM\Entity]
class InvalidSubfieldOptions
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\ManyToOne]
    // @phpstan-ignore argument.type
    #[AssociatedField('name', options: ['value_prefix' => '$'])]
    public ?UnknownAdditionalField $target = null;
}
