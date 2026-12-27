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
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\Entity\HtmlClass;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\Label;
use F0ska\AutoGridBundle\Attribute\EntityField\Position;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\EntityField\ViewTemplate;
use F0ska\AutoGridBundle\Attribute\EntityField\VirtualColumn;
use F0ska\AutoGridBundle\Attribute\Permission;

#[ORM\Entity]
// Keeps the buttons in view while a wide table scrolls: first the classes of Bootstrap, then those of Tailwind CSS.
#[HtmlClass(
    actionColumnHeader: 'position-sticky end-0 z-1 text-end text-nowrap align-middle'
        . ' sticky bg-zinc-50 py-2 pr-4 pl-3',
    actionColumnValue: 'position-sticky end-0 text-end text-nowrap pt-0 pb-0 align-middle'
        . ' sticky bg-white [tr:hover>&]:bg-zinc-50 py-1! pr-4 pl-3',
)]
class BlogArticle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Permission(allow: false)]
    private ?int $id = null; // @phpstan-ignore property.unusedType

    #[ORM\Column(length: 64)]
    #[Filterable]
    #[Sortable]
    #[Position(1)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Filterable]
    #[Permission('grid', allow: false)]
    #[Position(2)]
    private ?string $content = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Filterable]
    #[AssociatedField(name: 'email', label: 'Author email', position: 4)]
    #[Position(3)]
    private ?BlogAuthor $author = null;

    /**
     * @var Collection<int, BlogTag>
     */
    #[ORM\ManyToMany(targetEntity: BlogTag::class)]
    #[Filterable(formOptions: ['multiple' => true])]
    #[ViewTemplate('@F0skaAutoGridTest/blog/tags.html.twig')]
    #[Position(5)]
    private Collection $tags;

    #[VirtualColumn(dql: 'SELECT COUNT(c.id) FROM F0ska\AutoGridTestBundle\Entity\BlogComment c WHERE c.article = {this}')]
    #[Label('Comments')]
    #[Sortable]
    #[Position(6)]
    private ?int $commentsCount = null;

    #[ORM\Column]
    #[Filterable]
    #[Sortable]
    #[Position(7)]
    private ?bool $published = null;

    #[ORM\Column]
    #[Permission('create', allow: false)]
    #[Permission('edit', allow: false)]
    #[Sortable(direction: 'desc')]
    #[Position(8)]
    private DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->tags = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getAuthor(): ?BlogAuthor
    {
        return $this->author;
    }

    public function setAuthor(BlogAuthor $author): static
    {
        $this->author = $author;

        return $this;
    }

    /**
     * @return Collection<int, BlogTag>
     */
    public function getTags(): Collection
    {
        return $this->tags;
    }

    public function addTag(BlogTag $tag): static
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }

        return $this;
    }

    public function removeTag(BlogTag $tag): static
    {
        $this->tags->removeElement($tag);

        return $this;
    }

    public function getCommentsCount(): ?int
    {
        return $this->commentsCount;
    }

    public function setCommentsCount(?int $commentsCount): static
    {
        $this->commentsCount = $commentsCount;

        return $this;
    }

    public function isPublished(): ?bool
    {
        return $this->published;
    }

    public function setPublished(?bool $published): static
    {
        $this->published = $published;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
