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
use F0ska\AutoGridTestBundle\Entity\BlogArticle;
use F0ska\AutoGridTestBundle\Entity\BlogAuthor;
use F0ska\AutoGridTestBundle\Entity\BlogTag;
use Faker\Factory;

final class BlogArticleFixture extends Fixture implements DependentFixtureInterface
{
    public const int COUNT = 120;

    private const array TOPICS = [
        ['A weekend by bike around %s', ['cycling', 'travel']],
        ['The best coffee in %s', ['coffee', 'travel']],
        ['Three easy hikes near %s', ['hiking', 'travel', 'photography']],
        ['%s at sunrise: ten photos', ['photography', 'travel']],
        ['A small garden in %s', ['gardening']],
        ['Rye bread like in %s', ['baking']],
        ['Street musicians of %s', ['music', 'travel']],
        ['Cinnamon rolls from %s', ['baking', 'coffee']],
    ];

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < self::COUNT; $i++) {
            [$title, $tags] = $faker->randomElement(self::TOPICS);
            $article = (new BlogArticle())
                ->setTitle(sprintf($title, $faker->city()))
                ->setContent($faker->realText(800))
                ->setAuthor($this->getReference('author-' . $faker->numberBetween(0, BlogAuthorFixture::COUNT - 1), BlogAuthor::class))
                ->setPublished($faker->boolean(80))
                ->setCreatedAt(DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-1 year')));
            foreach ($tags as $tag) {
                $article->addTag($this->getReference($tag, BlogTag::class));
            }
            $manager->persist($article);
            $this->addReference('article-' . $i, $article);
        }
        $manager->flush();
    }

    /**
     * @return class-string[]
     */
    public function getDependencies(): array
    {
        return [BlogAuthorFixture::class, BlogTagFixture::class];
    }
}
