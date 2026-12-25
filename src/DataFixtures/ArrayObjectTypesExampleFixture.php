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
use F0ska\AutoGridTestBundle\Entity\ArrayObjectTypesExample;
use Faker\Factory;

final class ArrayObjectTypesExampleFixture extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < 60; $i++) {
            $manager->persist(
                (new ArrayObjectTypesExample())
                    ->setSimpleArray($faker->randomElements(['red', 'green', 'blue', 'white', 'black'], 3))
                    ->setJsonType(['width' => $faker->numberBetween(40, 200), 'material' => $faker->randomElement(['oak', 'steel'])])
                    ->setBinaryType(random_bytes(20))
                    ->setBlobType($this->drawSwatch())
            );
        }
        $manager->flush();
    }

    private function drawSwatch(): string
    {
        $image = imagecreatetruecolor(50, 50);
        imagefill($image, 0, 0, imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
