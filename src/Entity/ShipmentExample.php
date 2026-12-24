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

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\Entity\ExportAction;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Attribute\Entity\Searchable;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\EntityField\VirtualColumn;
use Symfony\Component\Uid\Uuid;

/**
 * Record with a UUID and with associations to records of every other kind of identifier.
 */
#[ORM\Entity]
#[Searchable(fields: ['reference', 'warehouse.name'])]
#[MassAction('Dispatch')]
#[ExportAction('Shown shipments', 'shown')]
#[ExportAction('All shipments', 'all', full: true)]
class ShipmentExample
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 64)]
    #[Filterable]
    #[Sortable(direction: 'asc')]
    private string $reference;

    #[ORM\Column(length: 64, nullable: true)]
    #[Filterable(additionalFields: ['warehouse:name'])]
    private ?string $note = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(referencedColumnName: 'code')]
    #[AssociatedField('name', canFilter: true, canSort: true)]
    private ?WarehouseExample $warehouse = null;

    /** @var Collection<int, DeviceExample> */
    #[ORM\ManyToMany(targetEntity: DeviceExample::class)]
    #[ORM\InverseJoinColumn(referencedColumnName: 'serial')]
    #[AssociatedField('name')]
    #[AssociatedField('model')]
    private Collection $devices;

    #[ORM\OneToOne(mappedBy: 'shipment')]
    private ?ShipmentLabelExample $label = null; // @phpstan-ignore property.unusedType

    #[VirtualColumn(dql: 'SELECT COUNT(counted.serial) FROM ' . DeviceExample::class
        . ' counted WHERE counted.warehouse = {this}.warehouse')]
    #[Sortable]
    private ?int $stock = null;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->devices = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference ?? '';
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getWarehouse(): ?WarehouseExample
    {
        return $this->warehouse;
    }

    public function setWarehouse(?WarehouseExample $warehouse): static
    {
        $this->warehouse = $warehouse;

        return $this;
    }

    /**
     * @return Collection<int, DeviceExample>
     */
    public function getDevices(): Collection
    {
        return $this->devices;
    }

    public function addDevice(DeviceExample $device): static
    {
        if (!$this->devices->contains($device)) {
            $this->devices->add($device);
        }

        return $this;
    }

    public function removeDevice(DeviceExample $device): static
    {
        $this->devices->removeElement($device);

        return $this;
    }

    public function getLabel(): ?ShipmentLabelExample
    {
        return $this->label;
    }

    public function getStock(): ?int
    {
        return $this->stock;
    }

    public function setStock(?int $stock): static
    {
        $this->stock = $stock;

        return $this;
    }
}
