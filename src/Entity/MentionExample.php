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
namespace F0ska\AutoGridTestBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\EntityField\AssociatedField;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\FormOptions;
use F0ska\AutoGridBundle\Attribute\Permission;

/**
 * Record with an association to a class with subclasses and with a virtual DQL field of an associated record.
 */
#[ORM\Entity]
class MentionExample
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\Column(length: 64)]
        #[Filterable]
        public string $name,
        #[ORM\ManyToOne]
        #[FormOptions(['choice_label' => 'heading'])]
        public ?ContentExample $content = null,
        #[ORM\ManyToOne]
        #[AssociatedField('articlesCount', label: 'Articles of the author')]
        #[Permission(allow: false)]
        public ?BlogUserExample $author = null
    ) {
    }
}
