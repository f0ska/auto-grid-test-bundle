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

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridTestBundle\Entity\DeviceExample;

#[ORM\Entity]
class AdditionalToManySubfield
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\Column(length: 64)]
    #[Filterable(additionalFields: ['devices:name'])]
    public string $name = '';

    /** @var Collection<int, DeviceExample> */
    #[ORM\ManyToMany(targetEntity: DeviceExample::class)]
    #[ORM\InverseJoinColumn(referencedColumnName: 'serial')]
    #[AssociatedField('name')]
    public Collection $devices;
}
