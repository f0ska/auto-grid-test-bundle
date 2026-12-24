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

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;

/**
 * Record whose identifier consists of raw bytes.
 */
#[ORM\Entity]
#[MassAction('Break')]
class SealExample
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: Types::BINARY, length: 8)]
        public readonly string $chip,
        #[ORM\Column(length: 64)]
        #[Filterable]
        public string $name
    ) {
    }
}
