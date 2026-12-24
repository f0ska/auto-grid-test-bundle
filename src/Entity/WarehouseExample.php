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
 * Record whose identifier is a text and not named "id".
 */
#[ORM\Entity]
class WarehouseExample
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'region_country', referencedColumnName: 'country')]
    #[ORM\JoinColumn(name: 'region_code', referencedColumnName: 'code')]
    public ?RegionExample $region = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 16)]
        public readonly string $code,
        #[ORM\Column(length: 64)]
        #[Filterable]
        public string $name
    ) {
    }
}
