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
use F0ska\AutoGridTestBundle\Entity\ContestPhoto;
use Faker\Factory;
use GdImage;

final class ContestPhotoFixture extends Fixture
{
    /** Title, categories, colours of the sky and colour of the ground. */
    private const array MOTIFS = [
        ['Sunset over %s', ['city'], [[70, 60, 120], [250, 150, 90]], [60, 45, 70]],
        ['Morning hills near %s', ['landscape'], [[120, 170, 220], [250, 225, 190]], [70, 120, 80]],
        ['%s by night', ['city', 'night'], [[8, 12, 40], [50, 50, 110]], [30, 34, 60]],
        ['The lake of %s', ['landscape', 'water'], [[140, 190, 230], [225, 240, 250]], [50, 110, 150]],
        ['Fog in %s', ['landscape', 'minimalism'], [[190, 195, 200], [235, 235, 235]], [140, 150, 155]],
        ['Moonlight on the hills', ['landscape', 'night'], [[10, 14, 34], [60, 70, 110]], [30, 45, 50]],
    ];

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < 48; $i++) {
            [$title, $categories, $sky, $ground] = self::MOTIFS[$i % count(self::MOTIFS)];
            $status = $faker->randomElement([
                ContestPhoto::PENDING,
                ContestPhoto::PENDING,
                ContestPhoto::APPROVED,
                ContestPhoto::REJECTED,
            ]);
            $sentAt = DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-3 weeks', '-1 day'));
            $manager->persist(
                (new ContestPhoto())
                    ->setTitle(sprintf($title, $faker->city()))
                    ->setParticipant($faker->name())
                    ->setCategories($categories)
                    ->setStatus($status)
                    ->setSentAt($sentAt)
                    ->setModeratedAt($status === ContestPhoto::PENDING ? null : $sentAt->modify('+9 hours'))
                    ->setPhoto($this->draw($sky, $ground, in_array('city', $categories, true)))
            );
        }
        $manager->flush();
    }

    /**
     * @param array{array{int, int, int}, array{int, int, int}} $sky Colours of the top and of the horizon.
     * @param array{int, int, int} $ground
     */
    private function draw(array $sky, array $ground, bool $isCity): string
    {
        [$width, $height] = [960, 640];
        $image = imagecreatetruecolor($width, $height);
        for ($y = 0; $y < $height; $y++) {
            $color = $this->mix($image, $sky[0], $sky[1], $y / $height);
            imageline($image, 0, $y, $width, $y, $color);
        }
        imagefilledellipse($image, random_int(150, 800), random_int(100, 300), 90, 90, (int) imagecolorallocate($image, 255, 244, 214));

        foreach ([0.45, 0.7, 1.0] as $shade) {
            $color = $this->mix($image, [0, 0, 0], $ground, $shade);
            $base = (int) ($height * (1.15 - $shade * 0.35));
            $isCity ? $this->drawHouses($image, $base, $color) : $this->drawHills($image, $base, $color);
        }

        ob_start();
        imagejpeg($image, quality: 85);

        return (string) ob_get_clean();
    }

    /**
     * @param array{int, int, int} $from
     * @param array{int, int, int} $to
     */
    private function mix(GdImage $image, array $from, array $to, float $share): int
    {
        $part = static fn(int $index): int => (int) ($from[$index] + ($to[$index] - $from[$index]) * $share);

        return (int) imagecolorallocate($image, $part(0), $part(1), $part(2));
    }

    private function drawHills(GdImage $image, int $base, int $color): void
    {
        $phase = random_int(0, 600);
        for ($x = 0; $x < 960; $x++) {
            $y = $base - (int) (60 * sin(($x + $phase) / 130) + 25 * sin(($x + $phase) / 47));
            imageline($image, $x, $y, $x, 640, $color);
        }
    }

    private function drawHouses(GdImage $image, int $base, int $color): void
    {
        for ($x = 0; $x < 960; $x += $width) {
            $width = random_int(45, 110);
            imagefilledrectangle($image, $x, $base - random_int(40, 190), $x + $width - 6, 640, $color);
        }
    }
}
