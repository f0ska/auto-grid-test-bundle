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
use F0ska\AutoGridTestBundle\Entity\OtherTypesExample;
use F0ska\AutoGridTestBundle\Enum\Color;
use Faker\Factory;
use Symfony\Component\Clock\DatePoint;

final class OtherTypesExampleFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < 60; $i++) {
            $date = DatePoint::createFromMutable($faker->dateTimeBetween('-1 year', '+1 year'));
            $manager->persist(
                (new OtherTypesExample())
                    ->setEnumType($faker->randomElement(Color::cases()))
                    ->setDecimalType((string) $faker->randomFloat(2, 1, 9999))
                    ->setGuidType($faker->uuid())
                    ->setDatePointType($date)
                    ->setDayPointType($date)
                    ->setTimePointType($date)
            );
        }
        $manager->flush();
    }
}
