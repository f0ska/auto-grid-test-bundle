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

use F0ska\AutoGridTestBundle\Entity\Employee;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdvancedFilterTest extends WebTestCase
{
    public function testBootstrap5AdvancedFilterUsesModalByDefault(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/employees');

        $this->assertResponseIsSuccessful();

        $modal = $crawler->filter('.modal[id^="adv"]')->first();
        $button = $crawler->filter('button[data-bs-toggle="modal"][data-bs-target^="#adv"]')->first();

        $this->assertGreaterThan(0, $modal->count());
        $this->assertGreaterThan(0, $button->count());
        $this->assertNull($modal->attr('data-bs-backdrop'));
        $this->assertNull($button->attr('data-bs-backdrop'));
        $this->assertSame(0, $crawler->filter('details form[name^="filter-"]')->count());
    }

    public function testClientsPageCanRenderCollapsedInlineAdvancedFilter(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');

        $this->assertResponseIsSuccessful();

        $inlineFilter = $crawler->filter('details form[name^="filter-"]');

        $this->assertGreaterThan(0, $inlineFilter->count());
        $this->assertSame(0, $crawler->filter('.modal[id^="adv"]')->count());
        $this->assertSame(0, $crawler->filter('button[data-bs-toggle="modal"][data-bs-target^="#adv"]')->count());
        $this->assertNull($crawler->filter('details')->first()->attr('open'));
        $content = $client->getResponse()->getContent();
        $this->assertGreaterThan(
            strpos($content, 'name="search-'),
            strpos($content, '<details class="autogrid-inline-details mb-0"')
        );
    }

    public function testAdvancedFiltering(): void
    {
        $client = static::createClient();

        // 1. Load grid with Advanced Filter enabled
        $crawler = $client->request('GET', '/auto-grid-bootstrap/employees');
        $this->assertResponseIsSuccessful();

        // 2. Find the advanced filter form (starting with 'filter-')
        $forms = $crawler->filter('form')->reduce(function ($node) {
            return preg_match('/^filter-[a-z0-9]{31}$/', $node->attr('name') ?? '');
        });

        $this->assertGreaterThan(0, $forms->count(), 'Advanced filter form not found.');
        $form = $forms->first()->form();
        $formName = $forms->first()->attr('name');

        // 3. Get search criteria from DB
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entity = $entityManager->getRepository(Employee::class)->findOneBy([]);
        $name = $entity->getName();

        // 4. Submit advanced filter
        $client->submit($form, [
            $formName . '[name]' => $name,
        ]);

        $client->followRedirect();
        $this->assertResponseIsSuccessful();

        // 5. Verify results
        $crawler = $client->getCrawler();
        $this->assertGreaterThan(0, $crawler->filter('table tbody tr:contains("' . $name . '")')->count());
    }
}
