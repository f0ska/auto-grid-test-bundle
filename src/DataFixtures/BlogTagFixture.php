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

namespace F0ska\AutoGridTestBundle\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use F0ska\AutoGridTestBundle\Entity\BlogTag;

final class BlogTagFixture extends Fixture
{
    public const array NAMES = ['baking', 'coffee', 'cycling', 'gardening', 'hiking', 'music', 'photography', 'travel'];

    public function load(ObjectManager $manager): void
    {
        foreach (self::NAMES as $name) {
            $tag = (new BlogTag())->setName($name);
            $manager->persist($tag);
            $this->addReference($name, $tag);
        }
        $manager->flush();
    }
}
