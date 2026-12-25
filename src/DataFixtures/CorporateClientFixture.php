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
use F0ska\AutoGridTestBundle\Entity\CorporateClient;
use Faker\Factory;

final class CorporateClientFixture extends Fixture
{
    public const int COUNT = 80;

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < self::COUNT; $i++) {
            $name = $faker->unique()->company();
            $domain = trim((string) preg_replace('/\W+/', '-', strtolower($name)), '-');
            $client = (new CorporateClient())
                ->setName($name)
                ->setContactEmail(strtolower($faker->firstName()) . '@' . $domain . '.example')
                ->setRevenue((string) $faker->randomFloat(2, 100_000, 1_000_000))
                ->setStatus($faker->randomElement(['active', 'active', 'active', 'pending', 'inactive', 'archived']))
                ->setLastAuditAt(DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-2 years')));
            $manager->persist($client);
            $this->addReference('client-' . $i, $client);
        }
        $manager->flush();
    }
}
