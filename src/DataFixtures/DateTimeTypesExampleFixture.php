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

use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use F0ska\AutoGridTestBundle\Entity\DateTimeTypesExample;
use Faker\Factory;

final class DateTimeTypesExampleFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < 60; $i++) {
            $date = $faker->dateTimeBetween('-1 year', '+1 year');
            $immutable = DateTimeImmutable::createFromMutable($date);
            $manager->persist(
                (new DateTimeTypesExample())
                    ->setDatetimeType($date)
                    ->setDatetimeImmutableType($immutable)
                    ->setDatetimetzType($date)
                    ->setDatetimetzImmutableType($immutable)
                    ->setDateType($date)
                    ->setDateImmutableType($immutable)
                    ->setTimeType($date)
                    ->setTimeImmutableType($immutable)
                    ->setDateintervalType($immutable->diff($immutable->modify(sprintf(
                        '+%d days +%d hours',
                        $faker->numberBetween(1, 90),
                        $faker->numberBetween(0, 23)
                    ))))
            );
        }
        $manager->flush();
    }
}
