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
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;
use F0ska\AutoGridBundle\Attribute\EntityField\FormOptions;

/**
 * Tree of records with indexes declared by field and by column names.
 */
#[ORM\Entity]
#[ORM\Index(name: 'category_name_idx', fields: ['name'])]
#[ORM\Index(name: 'category_short_code_idx', columns: ['short_code'])]
#[ORM\UniqueConstraint(name: 'category_external_ref_uniq', fields: ['externalRef'])]
class CategoryExample
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null; // @phpstan-ignore property.unusedType

    #[ORM\Column(length: 32)]
    private ?string $name = null;

    #[ORM\Column(length: 8)]
    private ?string $shortCode = null;

    #[ORM\Column(length: 16)]
    private ?string $externalRef = null;

    #[ORM\Column(length: 64)]
    #[FormOptions(['required' => false, 'empty_data' => '', 'attr' => ['maxlength' => 20]])]
    private string $note = '';

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[AssociatedField(name: 'shortCode', label: 'Parent code')]
    private ?self $parent = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getShortCode(): ?string
    {
        return $this->shortCode;
    }

    public function setShortCode(string $shortCode): static
    {
        $this->shortCode = $shortCode;

        return $this;
    }

    public function getExternalRef(): ?string
    {
        return $this->externalRef;
    }

    public function setExternalRef(string $externalRef): static
    {
        $this->externalRef = $externalRef;

        return $this;
    }

    public function getNote(): string
    {
        return $this->note;
    }

    public function setNote(string $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): static
    {
        $this->parent = $parent;

        return $this;
    }
}
