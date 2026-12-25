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

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\Entity\Template;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\Label;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\EntityField\ValueSuffix;
use F0ska\AutoGridBundle\Attribute\EntityField\VirtualColumn;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Attribute\Permission\DisallowActionsByDefault;
use F0ska\AutoGridBundle\View\TemplateArea;
use F0ska\AutoGridTestBundle\Enum\Warehouse;
use F0ska\AutoGridTestBundle\Query\StockLevelCondition;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

#[ORM\Entity]
#[DisallowActionsByDefault]
#[Permission('grid')]
#[Permission('filter')]
#[Template(TemplateArea::BEFORE, '@F0skaAutoGridTest/stock/before.html.twig')]
#[Template(TemplateArea::AFTER, '@F0skaAutoGridTest/stock/after.html.twig')]
#[Template(TemplateArea::GRID_ROW_CLASS, '@F0skaAutoGridTest/stock/row_class.html.twig')]
class StockItem
{
    #[ORM\Id]
    #[ORM\Column(length: 16)]
    #[Label('SKU')]
    #[Filterable]
    #[Sortable]
    private string $sku;

    #[ORM\Column(length: 16)]
    private Warehouse $warehouse;

    #[ORM\Column(length: 64)]
    #[Filterable]
    #[Sortable]
    private ?string $name = null;

    #[ORM\Column(length: 8)]
    #[Sortable]
    private ?string $shelf = null;

    #[ORM\Column]
    #[Label('In stock')]
    #[ValueSuffix(' pcs')]
    #[Filterable(
        condition: StockLevelCondition::class,
        formType: ChoiceType::class,
        formOptions: ['choices' => StockLevelCondition::LEVELS]
    )]
    #[Sortable]
    private int $quantity = 0;

    #[ORM\Column]
    #[Label('Reorder at')]
    #[ValueSuffix(' pcs')]
    private int $reorderLevel = 0;

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 1)]
    #[ValueSuffix(' kg')]
    private ?string $weight = null;

    #[ORM\Column(length: 64)]
    #[Filterable]
    #[Sortable]
    private ?string $supplier = null;

    #[VirtualColumn]
    private ?string $expectedDelivery = null;

    public function __construct(string $sku, Warehouse $warehouse)
    {
        $this->sku = $sku;
        $this->warehouse = $warehouse;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getWarehouse(): Warehouse
    {
        return $this->warehouse;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getShelf(): ?string
    {
        return $this->shelf;
    }

    public function setShelf(?string $shelf): static
    {
        $this->shelf = $shelf;

        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getReorderLevel(): int
    {
        return $this->reorderLevel;
    }

    public function setReorderLevel(int $reorderLevel): static
    {
        $this->reorderLevel = $reorderLevel;

        return $this;
    }

    public function getWeight(): ?string
    {
        return $this->weight;
    }

    public function setWeight(?string $weight): static
    {
        $this->weight = $weight;

        return $this;
    }

    public function getSupplier(): ?string
    {
        return $this->supplier;
    }

    public function setSupplier(?string $supplier): static
    {
        $this->supplier = $supplier;

        return $this;
    }

    public function getExpectedDelivery(): ?string
    {
        return $this->expectedDelivery;
    }

    public function setExpectedDelivery(?string $expectedDelivery): static
    {
        $this->expectedDelivery = $expectedDelivery;

        return $this;
    }
}
