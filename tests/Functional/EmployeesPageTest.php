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
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Permissions, fieldsets and the redirect after saving.
 */
class EmployeesPageTest extends WebTestCase
{
    /**
     * @param list<string> $columns
     */
    #[TestWith(['employee', ['department', 'name', 'job title', 'email', 'phone']])]
    #[TestWith(['hr', ['department', 'name', 'job title', 'email', 'phone', 'salary']])]
    public function testRoleDecidesAboutFieldsAndActions(string $viewer, array $columns): void
    {
        $client = static::createClient();
        $isManager = $viewer === 'hr';
        $id = self::getContainer()->get('doctrine')->getRepository(Employee::class)->findOneBy([])->getId();

        $crawler = $client->request('GET', '/auto-grid-bootstrap/employees/' . $viewer);
        $headers = $crawler->filter('thead th')->each(static fn(Crawler $header): string => strtolower($header->text()));
        $this->assertSame($columns, array_values(array_filter($headers)));
        $this->assertCount($isManager ? 1 : 0, $crawler->filter('a[href*="agAction=create"]'));
        $this->assertCount(0, $crawler->filter('tbody a[href*="agAction=edit"]'));
        $this->assertCount(0, $crawler->filter('button[name^="delete-"]'));

        $viewUrl = $crawler->filter('a[href*="agAction=view"]')->attr('href');
        $crawler = $client->request('GET', $viewUrl);
        $this->assertSame(
            $isManager ? ['Job', 'Contact', 'Confidential'] : ['Job', 'Contact'],
            $crawler->filter('section h5')->each(static fn(Crawler $fieldset): string => $fieldset->text())
        );
        $this->assertCount($isManager ? 1 : 0, $crawler->filter('a[href*="agAction=edit"]'));

        parse_str((string) parse_url($viewUrl, PHP_URL_QUERY), $query);
        $client->request('GET', '/auto-grid-bootstrap/employees/' . $viewer . '?' . http_build_query([
            'agId' => $query['agId'],
            'agAction' => 'edit',
            'agParams' => ['id' => $id],
        ]));
        $this->assertSelectorCount($isManager ? 0 : 1, '.alert-danger');
    }

    public function testSavingLeadsBackToTheList(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/auto-grid-bootstrap/employees/hr');
        $crawler = $client->request('GET', $crawler->filter('a[href*="agAction=view"]')->attr('href'));
        $crawler = $client->request('GET', $crawler->filter('a[href*="agAction=edit"]')->attr('href'));
        $form = $crawler->filter('form[name^="form-"]')->form();

        $values = $form->getPhpValues();
        $values[$form->getName()]['_token'] = 'invalid';
        $refused = $client->request('POST', $form->getUri(), $values)->filter('form[name^="form-"]');
        $this->assertCount(1, $refused->filter('.alert-danger'));
        $this->assertCount(1, $refused->filterXPath('//*[contains(@class, "alert-danger")][following::section]'));
        $this->assertStringContainsString('CSRF', $refused->filter('.alert-danger')->text());

        $client->submit($form);
        $this->assertStringContainsString('agAction=grid', (string) $client->getResponse()->headers->get('Location'));
    }
}
