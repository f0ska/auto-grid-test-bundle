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

namespace F0ska\AutoGridTestBundle\Tests\Functional;

use F0ska\AutoGridTestBundle\Entity\BlogComment;
use F0ska\AutoGridTestBundle\Entity\BlogArticle;
use F0ska\AutoGridTestBundle\Entity\BlogAuthor;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class EmbeddedModeTest extends WebTestCase
{
    public function testUserProfileUsesEmbeddedViewWithShellTabs(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/blog');
        $this->assertResponseIsSuccessful();

        $link = $crawler->filter('a[href*="/blog/authors/"]')->first();
        $name = $link->closest('tr')->filter('td')->first()->text();
        $profileUrl = $link->attr('href');
        $this->assertStringContainsString('/blog/authors/', $profileUrl);

        $crawler = $client->request('GET', $profileUrl);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('h1', $name);
        $this->assertSelectorTextContains('nav[aria-label="Profile sections"]', 'Profile');
        $this->assertSelectorTextContains('nav[aria-label="Profile sections"]', 'Articles');
        $this->assertSelectorTextContains('nav[aria-label="Profile sections"]', 'Comments');

        $this->assertSame(0, $crawler->filter('.autogrid a[href*="agAction=create"]')->count());
        $this->assertSame(0, $crawler->filter('.autogrid a[href="#autogrid"]')->count());
    }

    public function testEmbeddedGridKeepsRowActionsButMovesCreateButtonToShell(): void
    {
        $client = static::createClient();
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $user = (new BlogAuthor())
            ->setEmail('embedded-row-actions-' . bin2hex(random_bytes(4)) . '@example.test')
            ->setName('Row actions ' . bin2hex(random_bytes(4)));
        $article = (new BlogArticle())
            ->setTitle('Embedded row actions')
            ->setContent('Embedded row actions fixture.')
            ->setPublished(true)
            ->setAuthor($user);

        $entityManager->persist($user);
        $entityManager->persist($article);
        $entityManager->flush();
        $entityManager->clear();

        $profileUrl = sprintf('/auto-grid-bootstrap/blog/authors/%d', $user->getId());
        $crawler = $client->request('GET', $profileUrl);
        $articlesUrl = $crawler->selectLink('Articles')->link()->getUri();

        $crawler = $client->request('GET', $articlesUrl);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'New article');

        $this->assertSame(0, $crawler->filter('.autogrid a[href*="agAction=create"]')->count());
        $this->assertGreaterThan(0, $crawler->filter('.autogrid a[href*="agAction=view"]')->count());
        $this->assertSame(0, $crawler->filter('form[name^="filter-author-"]')->count());

        $articleViewUrl = $crawler->filter('.autogrid a[href*="agAction=view"]')->first()->attr('href');
        $crawler = $client->request('GET', $articleViewUrl);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Back to articles');
    }

    public function testProfileIsEditedFromShellAndSavingLeadsBack(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/blog');
        $profileUrl = (string) $crawler->filter('a[href*="/blog/authors/"]')->first()->attr('href');

        $crawler = $client->request('GET', $profileUrl);
        $editUrl = $crawler->selectLink('Edit profile')->link()->getUri();
        $crawler = $client->request('GET', $editUrl);
        $this->assertResponseIsSuccessful();
        $this->assertSame(1, $crawler->filter('button[form="form-author-profile"]')->count());

        $client->submit($crawler->filter('form[id="form-author-profile"]')->form());
        $this->assertResponseRedirects($profileUrl);
    }

    public function testEmbeddedSubgridCreateFormCanBeSubmittedFromShell(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/blog');
        $profileUrl = (string) $crawler->filter('a[href*="/blog/authors/"]')->first()->attr('href');

        $crawler = $client->request('GET', $profileUrl);
        $articlesUrl = $crawler->selectLink('Articles')->link()->getUri();

        $crawler = $client->request('GET', $articlesUrl);
        $createUrl = $crawler->selectLink('New article')->link()->getUri();

        $crawler = $client->request('GET', $createUrl);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Back to articles');
        $this->assertSame(1, $crawler->filter('button[form="form-author-articles"]')->count());
        $this->assertSame(1, $crawler->filter('form[id="form-author-articles"]')->count());
        $this->assertSame(0, $crawler->filter('#form-author-articles_author')->count());
    }

    public function testEmbeddedArticleCreateUsesProfileUserAsAuthor(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/blog');
        $profileUrl = (string) $crawler->filter('a[href*="/blog/authors/"]')->first()->attr('href');

        preg_match('#/blog/authors/(\d+)$#', $profileUrl, $matches);
        $userId = (int) $matches[1];

        $crawler = $client->request('GET', $profileUrl);
        $articlesUrl = $crawler->selectLink('Articles')->link()->getUri();

        $crawler = $client->request('GET', $articlesUrl);
        $createUrl = $crawler->selectLink('New article')->link()->getUri();

        $crawler = $client->request('GET', $createUrl);
        $form = $crawler->filter('form[id="form-author-articles"]')->form();
        $title = 'Embedded Article ' . uniqid();

        $client->submit($form, [
            $form->getName() . '[title]' => $title,
            $form->getName() . '[content]' => 'Created from embedded profile context.',
            $form->getName() . '[published]' => '1',
        ]);
        $client->followRedirect();
        $this->assertResponseIsSuccessful();

        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->clear();
        $article = $entityManager->getRepository(BlogArticle::class)->findOneBy(['title' => $title]);

        $this->assertNotNull($article);
        $this->assertSame($userId, $article->getAuthor()?->getId());
    }

    public function testEmbeddedCommentCreateUsesProfileUserAsAuthor(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/blog');
        $profileUrl = (string) $crawler->filter('a[href*="/blog/authors/"]')->first()->attr('href');

        preg_match('#/blog/authors/(\d+)$#', $profileUrl, $matches);
        $userId = (int) $matches[1];

        $crawler = $client->request('GET', $profileUrl);
        $commentsUrl = $crawler->selectLink('Comments')->link()->getUri();

        $crawler = $client->request('GET', $commentsUrl);
        $createUrl = $crawler->selectLink('New comment')->link()->getUri();

        $crawler = $client->request('GET', $createUrl);
        $this->assertSame(0, $crawler->filter('#form-author-comments_author')->count());

        $form = $crawler->filter('form[id="form-author-comments"]')->form();
        $articleValue = $crawler->filter('select[name="' . $form->getName() . '[article]"] option')->eq(1)->attr('value');
        $comment = 'Embedded comment ' . uniqid();

        $client->submit($form, [
            $form->getName() . '[article]' => $articleValue,
            $form->getName() . '[comment]' => $comment,
        ]);
        $client->followRedirect();
        $this->assertResponseIsSuccessful();

        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->clear();
        $createdComment = $entityManager->getRepository(BlogComment::class)->findOneBy(['comment' => $comment]);

        $this->assertNotNull($createdComment);
        $this->assertSame($userId, $createdComment->getAuthor()?->getId());
    }
}
