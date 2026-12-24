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

use F0ska\AutoGridBundle\Definition\ColumnHtmlClasses;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Model\FieldParameter;
use F0ska\AutoGridBundle\Twig\Extension as AutoGridExtension;
use F0ska\AutoGridTestBundle\Entity\BasicExample;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GridThemeClassTest extends WebTestCase
{
    #[DataProvider('gridTableClassProvider')]
    public function testThemeGridTableKeepsFixedUxClasses(string $url, array $expectedClasses): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', $url);

        $this->assertResponseIsSuccessful();

        $tableClass = $crawler->filter('table')->first()->attr('class') ?? '';

        foreach ($expectedClasses as $expectedClass) {
            $this->assertStringContainsString($expectedClass, $tableClass);
        }
    }

    public static function gridTableClassProvider(): array
    {
        return [
            'bootstrap 5' => ['/auto-grid/corporate', ['table', 'table-hover', 'table-striped', 'table-sm']],
        ];
    }

    public function testColumnHtmlClassHelperCanAppendOrOverrideThemeDefaults(): void
    {
        static::createClient();

        $extension = static::getContainer()->get(AutoGridExtension::class);
        $definition = new FieldDefinition(
            entityClass: BasicExample::class,
            name: 'name',
            kind: FieldKind::Virtual,
            label: 'Name',
            property: 'name',
            htmlClasses: new ColumnHtmlClasses(column: 'w-25', header: 'text-end')
        );
        $field = new FieldParameter($definition);

        $this->assertSame('align-middle w-25 text-end', $extension->agColumnClass($field, 'header', 'align-middle'));

        $field = new FieldParameter($definition->with(htmlClasses: $definition->htmlClasses->with(override: true)));

        $this->assertSame('w-25 text-end', $extension->agColumnClass($field, 'header', 'align-middle'));
    }
}
