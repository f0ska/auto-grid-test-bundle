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

namespace F0ska\AutoGridTestBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\EntityField\FormOptions;
use F0ska\AutoGridBundle\Attribute\EntityField\FormType;
use F0ska\AutoGridTestBundle\Entity\BlogAuthor;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

/**
 * Associations with a form type of the developer.
 */
#[ORM\Entity]
class TypedAssociationHolder
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[FormType(EntityType::class)]
    public BlogAuthor $author;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[FormType(EntityType::class)]
    #[FormOptions(['setter' => [self::class, 'writeReviewer']])]
    public ?BlogAuthor $reviewer = null;

    #[ORM\ManyToOne]
    #[FormType(EntityType::class)]
    #[FormOptions(['required' => true])]
    public ?BlogAuthor $editor = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[FormType(EntityType::class)]
    #[FormOptions(['required' => false])]
    public ?BlogAuthor $translator = null;

    #[ORM\ManyToOne]
    #[FormType(EntityType::class)]
    public ?BlogAuthor $sponsor = null;

    public static function writeReviewer(self $record, ?BlogAuthor $reviewer): void
    {
        $record->reviewer = $reviewer;
    }
}
