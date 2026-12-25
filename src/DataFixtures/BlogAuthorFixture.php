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
use F0ska\AutoGridTestBundle\Entity\BlogAuthor;
use Faker\Factory;

final class BlogAuthorFixture extends Fixture
{
    public const int COUNT = 25;

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < self::COUNT; $i++) {
            $firstName = $faker->unique()->firstName();
            $lastName = $faker->lastName();
            $author = (new BlogAuthor())
                ->setName($firstName . ' ' . $lastName)
                ->setEmail(strtolower($firstName . '.' . preg_replace('/\W/', '', $lastName)) . '@example.com')
                ->setBio(sprintf('%s lives in %s and writes about life outdoors and good food.', $firstName, $faker->city()));
            $manager->persist($author);
            $this->addReference('author-' . $i, $author);
        }
        $manager->flush();
    }
}
