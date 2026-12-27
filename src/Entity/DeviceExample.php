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
use F0ska\AutoGridTestBundle\Doctrine\DeviceSerial;
use F0ska\AutoGridTestBundle\Doctrine\DeviceSerialType;

/**
 * Record whose identifier has a Doctrine type of the application with binary storage.
 */
#[ORM\Entity]
#[ORM\Index(fields: ['model'])]
class DeviceExample
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(referencedColumnName: 'code')]
    public ?WarehouseExample $warehouse = null;

    #[ORM\Column(length: 64, nullable: true)]
    public ?string $model = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: DeviceSerialType::NAME)]
        public readonly DeviceSerial $serial,
        #[ORM\Column(length: 64)]
        #[Filterable]
        public string $name
    ) {
    }
}
