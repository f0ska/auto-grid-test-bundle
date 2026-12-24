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

use F0ska\AutoGridTestBundle\Entity\CategoryExample;
use F0ska\AutoGridTestBundle\Entity\ContentExample;
use F0ska\AutoGridTestBundle\Entity\NewsExample;
use F0ska\AutoGridTestBundle\Entity\PageExample;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Effects of mapping and attributes that are visible on the pages of a grid.
 */
class DefinitionBehaviourTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    public function testIndexesDeclaredByFieldOrColumnMakeFieldsFilterable(): void
    {
        $this->startRequest();

        $crawler = $this->renderGrid($this->createGrid(CategoryExample::class, 'categories'));

        foreach (['name', 'shortCode', 'externalRef'] as $field) {
            $this->assertCount(1, $crawler->filter(sprintf('form[name="filter-%s-categories"]', $field)), $field);
        }
        $this->assertCount(0, $crawler->filter('form[name="filter-note-categories"]'));
    }

    public function testGridOfSubclassListsOnlyItsRecordsAndUsesParentAttributes(): void
    {
        $this->startRequest();
        $suffix = bin2hex(random_bytes(4));
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->persist((new PageExample())->setHeading('Page ' . $suffix)->setSlug($suffix));
        $entityManager->persist((new NewsExample())->setHeading('News ' . $suffix)->setSource($suffix));
        $entityManager->flush();

        $initial = ['limit' => 100, 'order' => ['id' => 'desc']];
        $pages = $this->renderGrid($this->createGrid(PageExample::class, 'pages', initialParameters: $initial));
        $all = $this->renderGrid($this->createGrid(ContentExample::class, 'contents', initialParameters: $initial));

        $this->assertStringContainsString('Page ' . $suffix, $pages->text());
        $this->assertStringNotContainsString('News ' . $suffix, $pages->text());
        $this->assertStringContainsString('Page ' . $suffix, $all->text());
        $this->assertStringContainsString('News ' . $suffix, $all->text());

        $labels = $pages->filter('thead th span[title]')->extract(['title']);
        $this->assertContains('Content heading', $labels);
        $this->assertContains('Slug', $labels);
        $this->assertNotContains('Internal Note', $labels);
        $this->assertCount(1, $pages->filter('form[name="filter-heading-pages"]'));
    }

    public function testFormOptionsAreNotReplacedByGuesses(): void
    {
        $this->startRequest();

        $crawler = $this->renderGrid($this->createGrid(CategoryExample::class, 'categories', initialAction: 'create'));
        $note = $crawler->filter('input[name="form-categories[note]"]');
        $name = $crawler->filter('input[name="form-categories[name]"]');

        $this->assertNull($note->attr('required'));
        $this->assertSame('20', $note->attr('maxlength'));
        $this->assertNotNull($name->attr('required'));
        $this->assertSame('32', $name->attr('maxlength'));
    }
}
