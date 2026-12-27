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
use F0ska\AutoGridTestBundle\Entity\Announcement;
use Faker\Factory;

final class AnnouncementFixture extends Fixture
{
    private const array TOPICS = [
        'Fire drill' => 'The alarm sounds on %s at 10:00. Leave the building by the stairs.',
        'Water outage' => 'There is no water on %s from 8:00 to 12:00.',
        'Lift maintenance' => 'The main lift stands still on %s.',
        'Flu vaccination' => 'The doctor comes on %s. Book your time at the reception.',
        'First aid course' => 'The next course starts on %s and has twelve places.',
        'Network upgrade' => 'The Wi-Fi is off on %s after 18:00.',
        'Summer party' => 'We meet on %s in the garden. Bring your family.',
        'Board game night' => 'The next game night is on %s in the canteen.',
        'Parking closed' => 'The car park is repaired on %s.',
        'New canteen menu' => 'The new menu starts on %s, with two vegan dishes every day.',
    ];
    private const array OFFICES = ['Berlin', 'Lviv', 'Porto', 'Tallinn', 'Lyon', 'Ghent'];

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 1; $i <= 9000; $i++) {
            $topic = $faker->randomElement(array_keys(self::TOPICS));
            $date = DateTimeImmutable::createFromInterface($faker->dateTimeBetween('-2 years', '+3 months'));
            $manager->persist(
                (new Announcement())
                    ->setName($topic . ' in ' . $faker->randomElement(self::OFFICES))
                    ->setDescription(sprintf(self::TOPICS[$topic], $date->modify('+3 days')->format('j F')))
                    ->setEnabled($faker->boolean(85))
                    ->setPublishAt($date)
            );
            if ($i % 1000 === 0) {
                $manager->flush();
                $manager->clear();
            }
        }
    }
}
