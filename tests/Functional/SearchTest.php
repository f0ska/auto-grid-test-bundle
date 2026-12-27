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

use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Metadata\DefinitionProvider;
use F0ska\AutoGridBundle\Request\SearchParameter;
use F0ska\AutoGridTestBundle\Entity\CorporateClient;
use F0ska\AutoGridTestBundle\Entity\ContestPhoto;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\DomCrawler\Form;

class SearchTest extends WebTestCase
{
    use GridFactoryTestTrait;

    private const ERROR_SELECTOR = '.alert-danger';

    public function testSearchFormRendersForSearchableEntity(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');

        $this->assertResponseIsSuccessful();
        $this->assertSame(1, $crawler->filter('form[name^="search-"]')->count());
        $this->assertSame('1', $crawler->filter('form[name^="search-"] input[name$="[term]"]')->attr('minlength'));
        $this->assertSame('255', $crawler->filter('form[name^="search-"] input[name$="[term]"]')->attr('maxlength'));
        $this->assertSame(2, $crawler->filter('form[name^="search-"] input[type="checkbox"][name$="[fields][]"]')->count());
        $this->assertSame(2, $crawler->filter('form[name^="search-"] input[type="checkbox"][name$="[fields][]"][checked]')->count());
        $this->assertGreaterThan(0, $crawler->filter('form[name^="search-"]:contains("Company Name")')->count());
        $this->assertGreaterThan(0, $crawler->filter('form[name^="search-"]:contains("Primary Contact")')->count());
    }

    public function testSearchActionRedirectsToGridWithNormalizedTerm(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $form = $crawler->filter('form[name^="search-"]')->form();

        $client->submit($form, [$form->getName() . '[term]' => '  invoice  ']);

        $this->assertTrue($client->getResponse()->isRedirect());
        $location = $client->getResponse()->headers->get('Location') ?? '';
        $this->assertStringContainsString('agAction=grid', $location);
        $this->assertStringContainsString('agParams%5Bsearch%5D%5Bterm%5D=invoice', $location);
    }

    public function testSearchActionRedirectsWithSelectedFields(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $form = $crawler->filter('form[name^="search-"]')->form();
        $this->untickSearchField($form, 1);

        $client->submit($form, [$form->getName() . '[term]' => 'invoice']);

        $this->assertTrue($client->getResponse()->isRedirect());
        $location = $client->getResponse()->headers->get('Location') ?? '';
        $this->assertStringContainsString('agParams%5Bsearch%5D%5Bterm%5D=invoice', $location);
        $this->assertStringContainsString('agParams%5Bsearch%5D%5Bfields%5D%5B0%5D=name', $location);
        $this->assertStringNotContainsString('contactEmail', $location);
    }

    public function testSearchActionReindexesSelectedFields(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $form = $crawler->filter('form[name^="search-"]')->form();
        $this->untickSearchField($form, 0);

        $client->submit($form, [$form->getName() . '[term]' => 'invoice']);

        $this->assertTrue($client->getResponse()->isRedirect());
        $location = $client->getResponse()->headers->get('Location') ?? '';
        $this->assertStringContainsString('agParams%5Bsearch%5D%5Bterm%5D=invoice', $location);
        $this->assertStringContainsString('agParams%5Bsearch%5D%5Bfields%5D%5B0%5D=contactEmail', $location);
        $this->assertStringNotContainsString('agParams%5Bsearch%5D%5Bfields%5D%5B1%5D', $location);
    }

    public function testEmptySearchRemovesSearchState(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $agId = $this->getAgIdFromForm($crawler, 'form[name^="search-"]');

        $crawler = $client->request(
            'GET',
            sprintf('/auto-grid-bootstrap/clients?agId=%s&agAction=grid&agParams[search][term]=invoice', $agId)
        );
        $form = $crawler->filter('form[name^="search-"]')->form();
        $client->submit($form, [$form->getName() . '[term]' => '']);

        $this->assertTrue($client->getResponse()->isRedirect());
        $location = $client->getResponse()->headers->get('Location') ?? '';
        $this->assertStringNotContainsString('search', $location);
    }

    public function testClearedFieldSelectionSearchesInAllFields(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $agId = $this->getAgIdFromForm($crawler, 'form[name^="search-"]');

        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients?' . http_build_query([
            'agId' => $agId,
            'agAction' => 'grid',
            'agParams' => ['search' => ['term' => 'invoice', 'fields' => ['name']]],
        ]));
        $form = $crawler->filter('form[name^="search-"]')->form();
        $values = $form->getPhpValues();
        $this->assertSame(['name'], array_values($values[$form->getName()]['fields']));
        unset($values[$form->getName()]['fields']);
        $client->request('POST', $form->getUri(), $values);

        $location = $client->getResponse()->headers->get('Location') ?? '';
        $this->assertStringContainsString('agParams%5Bsearch%5D%5Bterm%5D=invoice', $location);
        $this->assertStringNotContainsString('agParams%5Bsearch%5D%5Bfields%5D', $location);
    }

    public function testSearchResetsPageAndPreservesFilterOrderAndLimit(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $agId = $this->getAgIdFromForm($crawler, 'form[name^="search-"]');

        $crawler = $client->request(
            'GET',
            sprintf(
                '/auto-grid-bootstrap/clients?agId=%s&agAction=grid&agParams[filter][status]=active&agParams[order][name]=desc&agParams[limit]=50&agParams[page]=2',
                $agId
            )
        );
        $form = $crawler->filter('form[name^="search-"]')->form();
        $client->submit($form, [$form->getName() . '[term]' => 'abc']);

        $this->assertTrue($client->getResponse()->isRedirect());
        $location = $client->getResponse()->headers->get('Location') ?? '';
        $this->assertStringContainsString('filter', $location);
        $this->assertStringContainsString('order', $location);
        $this->assertStringContainsString('limit', $location);
        $this->assertStringNotContainsString('page', $location);
    }

    public function testDefaultSearchReturnsRowsMatchingAnyConfiguredField(): void
    {
        $client = static::createClient();
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $name = 'Search ' . bin2hex(random_bytes(4));
        $entity = (new CorporateClient())
            ->setName($name)
            ->setContactEmail($name . '@example.test')
            ->setRevenue('100.00')
            ->setStatus('active')
            ->setLastAuditAt(new \DateTimeImmutable());

        $entityManager->persist($entity);
        $entityManager->flush();
        $entityManager->clear();

        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $form = $crawler->filter('form[name^="search-"]')->form();

        $client->submit($form, [$form->getName() . '[term]' => $name]);
        $crawler = $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filter('table tbody tr:contains("' . $name . '")')->count());
    }

    public function testSearchCanBeLimitedToSelectedFields(): void
    {
        $client = static::createClient();
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $needle = 'fs-' . bin2hex(random_bytes(4));
        $nameMatch = (new CorporateClient())
            ->setName('Name ' . $needle)
            ->setContactEmail('name-control@example.test')
            ->setRevenue('100.00')
            ->setStatus('active')
            ->setLastAuditAt(new \DateTimeImmutable());
        $emailMatch = (new CorporateClient())
            ->setName('Email control')
            ->setContactEmail($needle . '@example.test')
            ->setRevenue('100.00')
            ->setStatus('active')
            ->setLastAuditAt(new \DateTimeImmutable());

        $entityManager->persist($nameMatch);
        $entityManager->persist($emailMatch);
        $entityManager->flush();
        $entityManager->clear();

        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $form = $crawler->filter('form[name^="search-"]')->form();
        $this->untickSearchField($form, 1);

        $client->submit($form, [$form->getName() . '[term]' => $needle]);
        $crawler = $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filter('table tbody tr:contains("Name ' . $needle . '")')->count());
        $this->assertSame(0, $crawler->filter('table tbody tr:contains("' . $needle . '@example.test")')->count());
    }

    public function testInvalidSearchParamsAreRejected(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $agId = $this->getAgIdFromForm($crawler, 'form[name^="search-"]');

        $client->request(
            'GET',
            sprintf('/auto-grid-bootstrap/clients?agId=%s&agAction=grid&agParams[search]=bad', $agId)
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains(self::ERROR_SELECTOR, 'Invalid request parameter');
    }

    public function testInvalidSearchFieldsAreRejected(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/clients');
        $agId = $this->getAgIdFromForm($crawler, 'form[name^="search-"]');

        $client->request(
            'GET',
            sprintf('/auto-grid-bootstrap/clients?agId=%s&agAction=grid&agParams[search][term]=invoice&agParams[search][fields][]=unknown', $agId)
        );

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains(self::ERROR_SELECTOR, 'unknown search field "unknown"');
    }

    public function testInvalidSearchFormShowsValidationError(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/photo-contest');
        $form = $crawler->filter('form[name^="search-"]')->form();

        $client->submit($form, [$form->getName() . '[term]' => 'ab']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains(self::ERROR_SELECTOR, 'This value is too short');
    }

    public function testSearchTermLengthUsesMultibyteCharacters(): void
    {
        foreach ([255 => 0, 256 => 1] as $length => $errors) {
            $this->startRequest();
            $crawler = $this->renderGrid($this->createGrid(
                CorporateClient::class,
                initialParameters: ['search' => ['term' => str_repeat('ї', $length)]]
            ));
            $this->assertCount($errors, $crawler->filter(self::ERROR_SELECTOR));
        }
    }

    public function testSearchParameterNormalizesSelectedFieldsStrictly(): void
    {
        $parameter = new SearchParameter();
        $grid = $this->createContext();

        $this->assertSame(
            ['term' => 'invoice', 'fields' => ['name']],
            $parameter->normalize(['term' => ' invoice ', 'fields' => ['name', 'name']], $grid)
        );
        $this->assertSame(
            ['term' => 'invoice'],
            $parameter->normalize(['term' => 'invoice', 'fields' => []], $grid)
        );
    }

    public function testDeniedSearchHasNoFormAndIsRefused(): void
    {
        $this->customize(static fn(GridContext $grid): GridContext => $grid->withDefinition(
            permissions: [new Permission('search', false)]
        ));

        $this->startRequest();
        $page = $this->renderGrid($this->createGrid(CorporateClient::class, 'clients'));
        $this->assertCount(0, $page->filter('form[name^="search-"]'));

        $this->startRequest(['agId' => 'clients', 'agAction' => 'search']);
        $page = $this->renderGrid($this->createGrid(CorporateClient::class, 'clients'));
        $this->assertStringContainsString('Not Allowed', $page->filter(self::ERROR_SELECTOR)->text());
    }

    public function testSearchServiceFindsTermAndSupportsNegation(): void
    {
        $this->startRequest();
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $token = bin2hex(random_bytes(6));
        $create = static fn(string $title, string $participant): ContestPhoto => (new ContestPhoto())
            ->setPhoto('')
            ->setTitle($title)
            ->setParticipant($participant)
            ->setStatus($token);
        $byTitle = $create('Lighthouse at noon', 'Ada');
        $byParticipant = $create('Harbour', 'Mr Lighthouse');
        $other = $create('Harbour', 'Ada');
        array_map($entityManager->persist(...), [$byTitle, $byParticipant, $other]);
        $entityManager->flush();

        $find = fn(string $term): array => $this->readPage(
            ContestPhoto::class,
            ['search' => ['term' => $term]],
            context: ['status' => $token]
        );
        $this->assertPage([$byTitle, $byParticipant], $find('lighthouse'));
        $this->assertPage([$other], $find('not lighthouse'));
    }

    private function createContext(): GridContext
    {
        return new GridContext(
            'test',
            'grid',
            self::getContainer()->get(DefinitionProvider::class)->get(CorporateClient::class)
        );
    }

    private function getAgIdFromForm(Crawler $crawler, string $selector): string
    {
        $action = $crawler->filter($selector)->first()->attr('action');
        parse_str((string) parse_url((string) $action, PHP_URL_QUERY), $query);

        $this->assertArrayHasKey('agId', $query);
        return (string) $query['agId'];
    }

    private function untickSearchField(Form $form, int $index): void
    {
        $field = $form[sprintf('%s[fields][%d]', $form->getName(), $index)];
        if (!$field instanceof ChoiceFormField) {
            throw new \LogicException('Expected a checkbox search field.');
        }

        $field->untick();
    }
}
