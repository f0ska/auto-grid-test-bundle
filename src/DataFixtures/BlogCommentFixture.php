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
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use F0ska\AutoGridTestBundle\Entity\BlogArticle;
use F0ska\AutoGridTestBundle\Entity\BlogAuthor;
use F0ska\AutoGridTestBundle\Entity\BlogComment;
use Faker\Factory;

final class BlogCommentFixture extends Fixture implements DependentFixtureInterface
{
    private const array COMMENTS = [
        'Great photos! Which camera do you use?',
        'I was there last year and loved it.',
        'Thank you, this is just what I was looking for.',
        'We tried it on Sunday, the children were happy.',
        'Do you have a map of the route?',
        'My grandmother does it in the same way.',
        'Too many people there in summer, better go in May.',
        'Looking forward to the second part.',
    ];

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();
        for ($i = 0; $i < 300; $i++) {
            $manager->persist(
                (new BlogComment())
                    ->setArticle($this->getReference('article-' . $faker->numberBetween(0, BlogArticleFixture::COUNT - 1), BlogArticle::class))
                    ->setAuthor($this->getReference('author-' . $faker->numberBetween(0, BlogAuthorFixture::COUNT - 1), BlogAuthor::class))
                    ->setComment($faker->randomElement(self::COMMENTS))
            );
        }
        $manager->flush();
    }

    /**
     * @return class-string[]
     */
    public function getDependencies(): array
    {
        return [BlogArticleFixture::class, BlogAuthorFixture::class];
    }
}
