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
use F0ska\AutoGridTestBundle\Entity\Employee;
use Faker\Factory;

final class EmployeeFixture extends Fixture
{
    private const array JOB_TITLES = [
        'Customer support' => ['Support agent', 'Support team lead'],
        'Engineering' => ['Software engineer', 'QA engineer', 'System administrator'],
        'Finance' => ['Accountant', 'Payroll specialist'],
        'Marketing' => ['Content editor', 'Graphic designer', 'Event manager'],
        'Sales' => ['Account manager', 'Sales representative'],
    ];
    private const array APPRAISALS = [
        'Reached all goals of the year. Ready to lead a small team.',
        'Good work with the clients. Should delegate more.',
        'Wishes to work four days a week from spring.',
        'Has asked for a language course.',
    ];

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < 60; $i++) {
            $department = $faker->randomElement(array_keys(self::JOB_TITLES));
            $firstName = $faker->unique()->firstName();
            $lastName = $faker->lastName();
            $manager->persist(
                (new Employee())
                    ->setName($firstName . ' ' . $lastName)
                    ->setDepartment($department)
                    ->setJobTitle($faker->randomElement(self::JOB_TITLES[$department]))
                    ->setStartedOn(DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-12 years', '-1 month')))
                    ->setEmail(strtolower($firstName . '.' . preg_replace('/\W/', '', $lastName)) . '@example.com')
                    ->setPhone($faker->numerify('+49 30 5550 ###'))
                    ->setSalary($faker->numberBetween(38, 96) * 1000)
                    ->setBirthday(DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-62 years', '-22 years')))
                    ->setAppraisal($faker->optional(0.7)->randomElement(self::APPRAISALS))
            );
        }
        $manager->flush();
    }
}
