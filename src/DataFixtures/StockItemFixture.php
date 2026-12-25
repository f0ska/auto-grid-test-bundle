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
use F0ska\AutoGridTestBundle\Entity\StockItem;
use F0ska\AutoGridTestBundle\Enum\Warehouse;
use Faker\Factory;

final class StockItemFixture extends Fixture
{
    /** Code, supplier and weight. */
    private const array PRODUCTS = [
        'Oak desk' => ['DSK', 'Waldmann Holz', 31.5],
        'Office chair' => ['CHR', 'Sitwell', 14.2],
        'Desk lamp' => ['LMP', 'Lumen & Co', 1.8],
        'Bookshelf' => ['SHF', 'Waldmann Holz', 22.0],
        'Filing cabinet' => ['CAB', 'Stalwerk', 27.4],
        'Coat rack' => ['RCK', 'Stalwerk', 6.3],
        'Waste bin' => ['BIN', 'Stalwerk', 1.1],
        'Wall clock' => ['CLK', 'Lumen & Co', 0.9],
    ];
    private const array COLORS = [
        'black', 'white', 'grey', 'blue', 'red', 'green', 'yellow', 'brown', 'orange', 'beige', 'silver', 'turquoise',
    ];

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        $number = 1000;
        foreach (self::PRODUCTS as $product => [$code, $supplier, $weight]) {
            foreach (self::COLORS as $position => $color) {
                $reorderLevel = $faker->numberBetween(2, 8) * 5;
                $manager->persist(
                    (new StockItem($code . '-' . ++$number, Warehouse::cases()[$position % 3]))
                        ->setName($product . ', ' . $color)
                        ->setSupplier($supplier)
                        ->setWeight((string) $weight)
                        ->setShelf($faker->randomElement(['A', 'B', 'C']) . $faker->numerify('-##'))
                        ->setReorderLevel($reorderLevel)
                        // The first page of Berlin has every stock level.
                        ->setQuantity(match ($number % 7) {
                            1 => $faker->numberBetween(1, $reorderLevel),
                            2 => 0,
                            default => $faker->numberBetween($reorderLevel + 1, 400),
                        })
                );
            }
        }
        $manager->flush();
    }
}
