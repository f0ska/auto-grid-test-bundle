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
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridTestBundle\Enum\Color;
use Symfony\Component\Clock\DatePoint;

#[ORM\Entity]
class OtherTypesExample
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Permission('grid', allow: false)]
    private ?int $id = null; // @phpstan-ignore property.unusedType

    #[ORM\Column(enumType: Color::class)]
    #[Filterable]
    private ?Color $enumType = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Filterable]
    private ?string $decimalType = null;

    #[ORM\Column(type: Types::GUID)]
    #[Filterable]
    private ?string $guidType = null;

    #[ORM\Column(type: 'date_point')]
    #[Filterable]
    private ?DatePoint $datePointType = null;

    #[ORM\Column(type: 'day_point')]
    #[Filterable]
    private ?DatePoint $dayPointType = null;

    #[ORM\Column(type: 'time_point')]
    #[Filterable]
    private ?DatePoint $timePointType = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEnumType(): ?Color
    {
        return $this->enumType;
    }

    public function setEnumType(Color $enumType): static
    {
        $this->enumType = $enumType;

        return $this;
    }

    public function getDecimalType(): ?string
    {
        return $this->decimalType;
    }

    public function setDecimalType(string $decimalType): static
    {
        $this->decimalType = $decimalType;

        return $this;
    }

    public function getGuidType(): ?string
    {
        return $this->guidType;
    }

    public function setGuidType(string $guidType): static
    {
        $this->guidType = $guidType;

        return $this;
    }

    public function getDatePointType(): ?DatePoint
    {
        return $this->datePointType;
    }

    public function setDatePointType(?DatePoint $datePointType): static
    {
        $this->datePointType = $datePointType;

        return $this;
    }

    public function getDayPointType(): ?DatePoint
    {
        return $this->dayPointType;
    }

    public function setDayPointType(?DatePoint $dayPointType): static
    {
        $this->dayPointType = $dayPointType;

        return $this;
    }

    public function getTimePointType(): ?DatePoint
    {
        return $this->timePointType;
    }

    public function setTimePointType(?DatePoint $timePointType): static
    {
        $this->timePointType = $timePointType;

        return $this;
    }
}
