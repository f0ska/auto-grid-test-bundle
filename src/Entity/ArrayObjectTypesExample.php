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
use F0ska\AutoGridBundle\Attribute\EntityField\GridTruncate;
use F0ska\AutoGridBundle\Attribute\Permission;

#[ORM\Entity]
class ArrayObjectTypesExample
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Permission('grid', allow: false)]
    private ?int $id = null; // @phpstan-ignore property.unusedType

    #[ORM\Column(type: Types::SIMPLE_ARRAY, nullable: true)]
    #[GridTruncate(20)]
    #[Filterable]
    private array $simpleArray = [];

    #[ORM\Column]
    #[GridTruncate(20)]
    #[Filterable]
    private array $jsonType = [];

    #[ORM\Column(type: Types::BINARY, length: 255)]
    private $binaryType = null;

    #[ORM\Column(type: Types::BLOB)]
    private $blobType = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSimpleArray(): array
    {
        return $this->simpleArray;
    }

    public function setSimpleArray(array $simpleArray): static
    {
        $this->simpleArray = $simpleArray;

        return $this;
    }

    public function getJsonType(): array
    {
        return $this->jsonType;
    }

    public function setJsonType(array $jsonType): static
    {
        $this->jsonType = $jsonType;

        return $this;
    }

    public function getBinaryType()
    {
        return $this->binaryType;
    }

    public function setBinaryType($binaryType): static
    {
        $this->binaryType = $binaryType;

        return $this;
    }

    public function getBlobType()
    {
        return $this->blobType;
    }

    public function setBlobType($blobType): static
    {
        $this->blobType = $blobType;

        return $this;
    }
}
