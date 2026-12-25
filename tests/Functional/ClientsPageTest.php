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

use DateTimeImmutable;
use F0ska\AutoGridTestBundle\Entity\CorporateClient;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Values that attributes of the fields change in a cell.
 */
class ClientsPageTest extends WebTestCase
{
    public function testValuesAreShortenedDecoratedAndCalculated(): void
    {
        $client = static::createClient();
        $record = (new CorporateClient())
            ->setName('Northern Lights ' . bin2hex(random_bytes(8)))
            ->setContactEmail('office@northern-lights.example')
            ->setRevenue('1234.56')
            ->setStatus('active')
            ->setLastAuditAt(new DateTimeImmutable());
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->persist($record);
        $entityManager->flush();

        $form = $client->request('GET', '/auto-grid-bootstrap/clients')->filter('form[name^="filter-name-"]')->form();
        $client->submit($form, [$form->getName() . '[name]' => $record->getName()]);
        $cells = $client->followRedirect()->filter('tbody tr td')->each(static fn(Crawler $cell): string => $cell->text());

        $this->assertSame(
            [mb_substr((string) $record->getName(), 0, 24) . '…', 'office@northern-lights.example', '$ 1234.56', '$ 246.91', 'Active'],
            array_slice($cells, 0, 5)
        );
    }
}
