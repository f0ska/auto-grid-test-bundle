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

#[ORM\Entity]
class CompositeKeyRecord
{
    #[ORM\Id]
    #[ORM\Column(length: 2)]
    public string $country = '';

    #[ORM\Id]
    #[ORM\Column(length: 8)]
    public string $code = '';
}
