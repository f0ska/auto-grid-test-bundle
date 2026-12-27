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
use F0ska\AutoGridBundle\Attribute\Entity\ActionRoute;
use F0ska\AutoGridBundle\Attribute\EntityField\Label;
use F0ska\AutoGridBundle\Attribute\EntityField\Position;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\EntityField\VirtualColumn;
use F0ska\AutoGridBundle\Attribute\Permission;

#[ORM\Entity]
#[ActionRoute(action: 'view', route: 'auto_grid_test_blog_author', parameters: ['_theme'])]
class BlogAuthor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Permission(allow: false)]
    private ?int $id = null; // @phpstan-ignore property.unusedType

    #[ORM\Column(length: 64)]
    private ?string $name = null;

    #[ORM\Column(length: 128)]
    private ?string $email = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Permission('grid', allow: false)]
    private ?string $bio = null;

    #[VirtualColumn(dql: 'SELECT COUNT(a.id) FROM F0ska\AutoGridTestBundle\Entity\BlogArticle a WHERE a.author = {this}')]
    #[Label('Articles')]
    #[Position(1)]
    #[Sortable]
    private ?int $articlesCount = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = $bio;

        return $this;
    }

    public function getArticlesCount(): ?int
    {
        return $this->articlesCount;
    }

    public function setArticlesCount(?int $articlesCount): static
    {
        $this->articlesCount = $articlesCount;

        return $this;
    }
}
