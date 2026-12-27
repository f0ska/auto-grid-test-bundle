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

use F0ska\AutoGridTestBundle\Entity\ArrayObjectTypesExample;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Text areas for JSON and lists, whose entity properties accept only an array.
 */
class ArrayFieldFormTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    /**
     * @param array{list<string>, array<mixed>}|null $expected Saved list and JSON, null for a form error.
     */
    #[DataProvider('submissions')]
    public function testSubmittedTextIsSavedOrRejected(string $list, string $json, ?array $expected): void
    {
        $record = (new ArrayObjectTypesExample())
            ->setSimpleArray(['old'])
            ->setJsonType(['old'])
            ->setBinaryType('binary')
            ->setBlobType('blob');
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->persist($record);
        $entityManager->flush();
        $query = ['agId' => 'items', 'agAction' => 'edit', 'agParams' => ['id' => $record->getId()]];

        $this->startRequest($query);
        $form = $this->renderGrid($this->createGrid(ArrayObjectTypesExample::class, 'items'))
            ->filter('form[name="form-items"]');
        $values = $form->form(null, 'POST')->getPhpValues();
        $values['form-items'] = ['simpleArray' => $list, 'jsonType' => $json] + $values['form-items'];
        $this->startRequest($query, $values);
        $grid = $this->createGrid(ArrayObjectTypesExample::class, 'items');

        if ($expected === null) {
            $this->assertNull($grid->getResponse());
            $form = $this->renderGrid($grid)->filter('form[name="form-items"]');
            $this->assertStringContainsString('This value is not valid.', $form->text());
            $this->assertSame($json, $form->filter('[name="form-items[jsonType]"]')->text());

            return;
        }
        $this->assertNotNull($grid->getResponse());
        $entityManager->refresh($record);
        $this->assertSame($expected, [$record->getSimpleArray(), $record->getJsonType()]);
    }

    public static function submissions(): iterable
    {
        yield 'values' => ["one\ntwo", '{"a": 1}', [['one', 'two'], ['a' => 1]]];
        yield 'empty list' => ['', '[1]', [[], [1]]];
        yield 'JSON text' => ['one', '"text"', null];
        yield 'JSON zero' => ['one', '0', null];
    }
}
