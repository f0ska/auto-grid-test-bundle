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
use F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Attribute\Hint;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Attribute\ShortLabel;

#[ORM\Entity]
#[Hint('entity')]
#[RowActionPermission('holder.open', ['edit', 'edit'], RowActionPermission::Deny, withContext: true)]
class CompositeKeyHolder
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\Column]
    #[Hint('field')]
    #[ShortLabel('Reference')]
    public string $reference = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'region_country', referencedColumnName: 'country')]
    #[ORM\JoinColumn(name: 'region_code', referencedColumnName: 'code')]
    public ?CompositeKeyRecord $region = null;
}
