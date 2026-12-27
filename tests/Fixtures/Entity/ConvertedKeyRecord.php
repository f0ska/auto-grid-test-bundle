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
use F0ska\AutoGridTestBundle\Tests\Fixtures\Doctrine\UpperCaseType;

#[ORM\Entity]
class ConvertedKeyRecord
{
    #[ORM\Id]
    #[ORM\Column(type: UpperCaseType::NAME)]
    public string $code = '';
}
