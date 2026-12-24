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

/**
 * Record with a composite key, which only an association can use.
 */
#[ORM\Entity]
class RegionExample
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(length: 2)]
        public readonly string $country,
        #[ORM\Id]
        #[ORM\Column(length: 8)]
        public readonly string $code,
        #[ORM\Column(length: 64)]
        public string $name
    ) {
    }
}
