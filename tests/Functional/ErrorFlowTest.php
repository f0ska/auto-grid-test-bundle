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

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ErrorFlowTest extends WebTestCase
{
    private const ERROR_SELECTOR = '.alert-danger';

    public function testInvalidActionShowsGridErrorState(): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/auto-grid-bootstrap/photo-contest?agId=moderation&agAction=missing_action'
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains(self::ERROR_SELECTOR, 'Unknown Action');
    }

    public function testInvalidIdParameterShowsGridErrorState(): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/auto-grid-bootstrap/photo-contest?agId=moderation&agAction=view&agParams[id]=bad'
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains(self::ERROR_SELECTOR, 'Invalid request parameter');
    }

    public function testListenerCanStopGridWithMessageForUser(): void
    {
        $client = static::createClient();
        $client->request('GET', '/auto-grid-bootstrap/stock/porto');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains(self::ERROR_SELECTOR, 'The warehouse Porto is closed for stocktaking.');
    }

    public function testMissingEntityShowsGridNotFoundMessage(): void
    {
        $client = static::createClient();
        $client->request(
            'GET',
            '/auto-grid-bootstrap/photo-contest?agId=moderation&agAction=view&agParams[id]=999999999'
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains(self::ERROR_SELECTOR, 'Not found');
    }

    #[TestWith(['articles', 'authors', 'blog_article', 'blog_comment', 'article_id'])]
    #[TestWith(['authors', 'articles', 'blog_author', 'blog_article', 'author_id'])]
    public function testDeletionOfUsedRecordShowsMessage(
        string $gridId,
        string $otherGridId,
        string $table,
        string $referringTable,
        string $column
    ): void {
        $client = static::createClient();
        // Keeps the connection, on which SQLite enforces foreign keys only after this statement.
        $client->disableReboot();
        /** @var Connection $connection */
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $connection->executeStatement('PRAGMA foreign_keys = ON');
        $id = $connection->fetchOne("SELECT MIN($column) FROM $referringTable");
        $recordQuery = "SELECT * FROM $table WHERE id = $id";
        $referringQuery = "SELECT * FROM $referringTable WHERE $column = $id";
        $record = $connection->fetchAssociative($recordQuery);
        $referring = $connection->fetchAllAssociative($referringQuery);

        $form = $client->request('GET', '/auto-grid-bootstrap/blog')->filter(".instance-$gridId form[name='delete-$gridId']");
        $client->request('POST', $form->attr('action'), ["delete-$gridId" => [
            'id' => $id,
            '_token' => $form->filter("[name='delete-{$gridId}[_token]']")->attr('value'),
        ]]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame(
            ".instance-$gridId " . self::ERROR_SELECTOR,
            'This record cannot be deleted because other records use it.'
        );
        $this->assertSelectorExists(".instance-$otherGridId tbody a[href*='agAction=edit']");
        $this->assertSame($record, $connection->fetchAssociative($recordQuery));
        $this->assertSame($referring, $connection->fetchAllAssociative($referringQuery));

        $client->request('GET', '/auto-grid-bootstrap/blog');
        $this->assertSelectorExists(".instance-$gridId tbody button[name='delete-{$gridId}[id]']");
    }
}
