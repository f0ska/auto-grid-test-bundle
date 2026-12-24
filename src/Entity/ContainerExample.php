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

namespace F0ska\AutoGridTestBundle\Entity;
namespace F0ska\AutoGridTestBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;

/**
 * Record with an association to a record whose identifier consists of raw bytes.
 */
#[ORM\Entity]
class ContainerExample
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 64)]
        #[Filterable]
        public string $name,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(referencedColumnName: 'chip')]
        public ?SealExample $seal = null
    ) {
    }
}
