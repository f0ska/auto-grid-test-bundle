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
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use F0ska\AutoGridTestBundle\Entity\CorporateClient;
use F0ska\AutoGridTestBundle\Entity\SalesOrder;
use F0ska\AutoGridTestBundle\Enum\OrderStatus;
use Faker\Factory;

final class SalesOrderFixture extends Fixture implements DependentFixtureInterface
{
    private const array PRODUCTS = ['Oak desk', 'Office chair', 'Desk lamp', 'Bookshelf', 'Filing cabinet', 'Whiteboard'];

    /** From the newest order on, so that the first page shows every status. */
    private const array LATEST_STATUSES = [
        OrderStatus::New,
        OrderStatus::New,
        OrderStatus::Paid,
        OrderStatus::New,
        OrderStatus::Packing,
        OrderStatus::Paid,
        OrderStatus::Cancelled,
        OrderStatus::Packing,
        OrderStatus::Shipped,
        OrderStatus::Paid,
    ];
    private const int COUNT = 120;

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        $placedAt = new DateTimeImmutable('-40 days 9:00');
        for ($i = 0; $i < self::COUNT; $i++) {
            $placedAt = $placedAt->modify(sprintf('+%d minutes', $faker->numberBetween(60, 850)));
            $status = self::LATEST_STATUSES[self::COUNT - 1 - $i] ?? $this->chooseStatus($i, $faker->numberBetween(0, 9));
            $manager->persist(
                (new SalesOrder())
                    ->setNumber('SO-' . (10_400 + $i))
                    ->setClient($this->getReference(
                        'client-' . $faker->numberBetween(0, CorporateClientFixture::COUNT - 1),
                        CorporateClient::class
                    ))
                    ->setContents(implode("\n", array_map(
                        static fn(string $product): string => $faker->numberBetween(1, 12) . ' x ' . $product,
                        $faker->randomElements(self::PRODUCTS, $faker->numberBetween(1, 3))
                    )))
                    ->setTotal((string) $faker->randomFloat(2, 80, 4_500))
                    ->setStatus($status)
                    ->setPlacedAt($placedAt)
                    ->setTrackingNumber($status === OrderStatus::Shipped ? $faker->numerify('DE##########') : null)
            );
        }
        $manager->flush();
    }

    /**
     * @return class-string[]
     */
    public function getDependencies(): array
    {
        return [CorporateClientFixture::class];
    }

    /**
     * The older an order is, the further it has come.
     */
    private function chooseStatus(int $position, int $chance): OrderStatus
    {
        return match (true) {
            $chance === 0 => OrderStatus::Cancelled,
            $position >= 100 => $chance < 7 ? OrderStatus::New : OrderStatus::Paid,
            $position >= 85 => $chance < 4 ? OrderStatus::New : OrderStatus::Paid,
            $position >= 70 => OrderStatus::Packing,
            default => OrderStatus::Shipped,
        };
    }
}
