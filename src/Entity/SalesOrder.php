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

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\Entity\ActionButtonDisplay;
use F0ska\AutoGridBundle\Attribute\Entity\ActionRoute;
use F0ska\AutoGridBundle\Attribute\Entity\ExportAction;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission;
use F0ska\AutoGridBundle\Attribute\Entity\Template;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociationSearch;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\FormOptions;
use F0ska\AutoGridBundle\Attribute\EntityField\FormType;
use F0ska\AutoGridBundle\Attribute\EntityField\Position;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Query\Filter\InCondition;
use F0ska\AutoGridBundle\Query\Filter\RangeCondition;
use F0ska\AutoGridBundle\View\TemplateArea;
use F0ska\AutoGridTestBundle\Enum\OrderStatus;
use F0ska\AutoGridTestBundle\Security\SalesOrderVoter;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[Permission('create', allow: false)]
#[ActionButtonDisplay('delete', displayOnEdit: false, displayOnView: false)]
#[MassAction('Mark as paid', code: 'mark_paid')]
#[MassAction('Start packing', code: 'start_packing')]
#[ExportAction('Export this view', code: 'export_view')]
#[ExportAction('Export all orders', code: 'export_all', full: true)]
#[ActionRoute('packing_slip', parameters: ['_theme'])]
#[ActionRoute('delete', route: 'cancel', parameters: ['_theme'])]
#[RowActionPermission(SalesOrderVoter::PAY, actions: ['edit', 'mark_paid'])]
#[RowActionPermission(SalesOrderVoter::PACK, actions: ['start_packing'])]
#[RowActionPermission(SalesOrderVoter::SHIP, actions: ['ship', 'packing_slip'])]
#[RowActionPermission(SalesOrderVoter::CANCEL, actions: ['delete'])]
#[Template(TemplateArea::GRID_COLUMN_VALUE_ACTION, '@F0skaAutoGridTest/orders/row_actions.html.twig')]
class SalesOrder
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    #[Permission('grid', allow: false)]
    private Uuid $id;

    #[ORM\Column(length: 16, unique: true)]
    #[Permission('edit', allow: false)]
    #[Position(-2)]
    private ?string $number = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Filterable]
    #[AssociationSearch('name')]
    #[Position(-1)]
    private ?CorporateClient $client = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Permission('grid', allow: false)]
    private ?string $contents = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[FormType(MoneyType::class)]
    #[FormOptions(['currency' => 'EUR'])]
    #[Filterable(condition: RangeCondition::class)]
    #[Sortable]
    private ?string $total = null;

    #[ORM\Column(length: 16)]
    #[Permission('edit', allow: false)]
    #[Filterable(condition: InCondition::class)]
    private OrderStatus $status = OrderStatus::New;

    #[ORM\Column]
    #[Permission('edit', allow: false)]
    #[Sortable(direction: 'desc')]
    private DateTimeImmutable $placedAt;

    #[ORM\Column(length: 32, nullable: true)]
    #[Permission('grid', allow: false)]
    #[Permission('edit', allow: false)]
    private ?string $trackingNumber = null;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->placedAt = new DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getNumber(): ?string
    {
        return $this->number;
    }

    public function setNumber(?string $number): static
    {
        $this->number = $number;

        return $this;
    }

    public function getClient(): ?CorporateClient
    {
        return $this->client;
    }

    public function setClient(?CorporateClient $client): static
    {
        $this->client = $client;

        return $this;
    }

    public function getContents(): ?string
    {
        return $this->contents;
    }

    public function setContents(?string $contents): static
    {
        $this->contents = $contents;

        return $this;
    }

    public function getTotal(): ?string
    {
        return $this->total;
    }

    public function setTotal(?string $total): static
    {
        $this->total = $total;

        return $this;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function setStatus(OrderStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getPlacedAt(): DateTimeImmutable
    {
        return $this->placedAt;
    }

    public function setPlacedAt(DateTimeImmutable $placedAt): static
    {
        $this->placedAt = $placedAt;

        return $this;
    }

    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    public function setTrackingNumber(?string $trackingNumber): static
    {
        $this->trackingNumber = $trackingNumber;

        return $this;
    }
}
