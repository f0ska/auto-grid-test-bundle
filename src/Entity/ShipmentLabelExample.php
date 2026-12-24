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

use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;

/**
 * Record whose identifier is an association.
 */
#[ORM\Entity]
class ShipmentLabelExample
{
    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(inversedBy: 'label')]
        public readonly ShipmentExample $shipment,
        #[ORM\Column(length: 64)]
        #[Filterable]
        public string $name
    ) {
    }
}
