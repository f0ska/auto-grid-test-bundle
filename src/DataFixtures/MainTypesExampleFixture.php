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
use F0ska\AutoGridTestBundle\Entity\MainTypesExample;
use Faker\Factory;

final class MainTypesExampleFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < 60; $i++) {
            $manager->persist(
                (new MainTypesExample())
                    ->setStringType($faker->city())
                    ->setAsciiStringType($faker->postcode())
                    ->setTextType($faker->realText(120))
                    ->setBooleanType($faker->boolean())
                    ->setIntegerType($faker->numberBetween(1_000, 9_000_000))
                    ->setSmallintType($faker->numberBetween(1, 32_000))
                    ->setBigintType((string) $faker->numberBetween(3_000_000_000, 9_000_000_000_000))
                    ->setFloatType($faker->randomFloat(3, 0, 100))
            );
        }
        $manager->flush();
    }
}
