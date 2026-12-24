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

use F0ska\AutoGridTestBundle\Entity\BlogArticleExample;
use F0ska\AutoGridTestBundle\Entity\CategoryExample;
use F0ska\AutoGridTestBundle\Entity\ContentExample;
use F0ska\AutoGridTestBundle\Entity\PageExample;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Access to fields and actions that a request names; the grid "public" hides fields of the categories.
 */
class AccessTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    /**
     * @param class-string $entityClass
     */
    #[DataProvider('deniedFields')]
    public function testRequestCannotUseDeniedField(
        string $entityClass,
        string $gridId,
        array $parameters,
        string $message
    ): void {
        $this->startRequest(['agId' => $gridId, 'agAction' => 'grid', 'agParams' => $parameters]);
        $crawler = $this->renderGrid($this->createGrid($entityClass, $gridId));

        $this->assertStringContainsString($message, $crawler->filter('.alert-danger')->text(''));
    }

    public static function deniedFields(): iterable
    {
        yield 'filter' => [CategoryExample::class, 'public', ['filter' => ['shortCode' => 'x']], '"shortCode" is not filterable'];
        yield 'order' => [CategoryExample::class, 'public', ['order' => ['shortCode' => 'asc']], '"shortCode" is not sortable'];
        yield 'search' => [
            CategoryExample::class,
            'public',
            ['search' => ['term' => 'x', 'fields' => ['shortCode']]],
            'unknown search field "shortCode"',
        ];
        yield 'not sortable' => [
            CategoryExample::class,
            'all',
            ['order' => ['externalRef' => 'asc']],
            '"externalRef" is not sortable',
        ];
        yield 'virtual without DQL' => [
            CategoryExample::class,
            'all',
            ['order' => ['path' => 'asc']],
            '"path" is not sortable',
        ];
        yield 'to-many' => [BlogArticleExample::class, 'all', ['order' => ['tags' => 'asc']], '"tags" is not sortable'];
    }

    public function testDeniedFieldsAreHiddenAndLeftOutOfFilterAndSearch(): void
    {
        $this->startRequest();
        $code = bin2hex(random_bytes(4));
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $parent = $this->createCategory('Parent ' . $code, 'p', 'ref-' . $code);
        $entityManager->persist($parent);
        $entityManager->persist($this->createCategory('Child ' . $code, 'c')->setParent($parent));
        $entityManager->persist($this->createCategory('By code', $code));
        $entityManager->persist($this->createCategory('By note', 'n')->setNote('note ' . $code));
        $entityManager->flush();

        $list = fn(string $gridId, array $state, string $part = 'tbody'): string => $this
            ->renderGrid($this->createGrid(CategoryExample::class, $gridId, initialParameters: $state))
            ->filter($part)
            ->text();

        $byName = ['filter' => ['name' => $code]];
        $this->assertStringContainsString('By code', $list('all', $byName));
        $this->assertStringNotContainsString('By code', $list('public', $byName));

        $byTerm = ['search' => ['term' => $code]];
        $this->assertStringContainsString('By code', $list('all', $byTerm));
        $this->assertStringNotContainsString('By code', $list('public', $byTerm));
        $this->assertStringContainsString('By note', $list('public', $byTerm), 'The permission for "search" applies.');

        $byParent = ['search' => ['term' => 'ref-' . $code]];
        $this->assertStringContainsString('Child ' . $code, $list('all', $byParent));
        $this->assertStringNotContainsString('Child ' . $code, $list('public', $byParent));

        $this->assertStringContainsString('Parent path', $list('all', $byName, 'thead'));
        $this->assertStringNotContainsString('Parent path', $list('public', $byName, 'thead'));
        $this->assertStringNotContainsString('Parent code', $list('public', $byName, 'thead'));
    }

    public function testInitialStateMayUseFieldsThatTheUserMayNotUse(): void
    {
        $initial = ['filter' => ['shortCode' => 'none'], 'order' => ['shortCode' => 'desc']];
        $this->startRequest(['agId' => 'public', 'agAction' => 'grid', 'agParams' => $initial + ['page' => 1]]);
        $crawler = $this->renderGrid($this->createGrid(CategoryExample::class, 'public', initialParameters: $initial));
        $this->assertCount(0, $crawler->filter('.alert-danger'));

        $this->startRequest([
            'agId' => 'public',
            'agAction' => 'grid',
            'agParams' => ['filter' => ['shortCode' => 'other']],
        ]);
        $crawler = $this->renderGrid($this->createGrid(CategoryExample::class, 'public', initialParameters: $initial));
        $this->assertCount(1, $crawler->filter('.alert-danger'));
    }

    public function testRecordOfAbstractClassCannotBeCreated(): void
    {
        $this->startRequest();
        $abstract = $this->renderGrid($this->createGrid(ContentExample::class, 'contents'));
        $concrete = $this->renderGrid($this->createGrid(PageExample::class, 'pages'));
        $this->assertCount(0, $abstract->filter('a[href*="agAction=create"]'));
        $this->assertCount(1, $concrete->filter('a[href*="agAction=create"]'));

        $create = $this->renderGrid($this->createGrid(ContentExample::class, 'contents', initialAction: 'create'));
        $this->assertStringContainsString('Not Allowed', $create->filter('.alert-danger')->text(''));
    }

    private function createCategory(string $name, string $shortCode, ?string $externalRef = null): CategoryExample
    {
        return (new CategoryExample())
            ->setName($name)
            ->setShortCode($shortCode)
            ->setExternalRef($externalRef ?? bin2hex(random_bytes(6)));
    }
}
