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

use Closure;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\Persistence\Mapping\Driver\MappingDriverChain;
use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Definition\FilterDefinition;
use F0ska\AutoGridBundle\Definition\RowActionRule;
use F0ska\AutoGridBundle\Definition\SearchDefinition;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use F0ska\AutoGridBundle\Metadata\DefinitionProvider;
use F0ska\AutoGridBundle\Query\Filter\ContainsCondition;
use F0ska\AutoGridBundle\Query\Filter\ExactCondition;
use F0ska\AutoGridBundle\Query\Filter\RangeCondition;
use F0ska\AutoGridBundle\Query\Search\DefaultSearch;
use F0ska\AutoGridTestBundle\Config\ExampleEnum;
use F0ska\AutoGridTestBundle\Entity\ArrayObjectTypesExample;
use F0ska\AutoGridTestBundle\Entity\BlogArticleExample;
use F0ska\AutoGridTestBundle\Entity\BlogUserExample;
use F0ska\AutoGridTestBundle\Entity\CustomActionExample;
use F0ska\AutoGridTestBundle\Entity\DeviceExample;
use F0ska\AutoGridTestBundle\Entity\OtherTypesExample;
use F0ska\AutoGridTestBundle\Entity\ShipmentExample;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Attribute\Hint;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Doctrine\UpperCaseType;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\AdditionalToManySubfield;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\CompositeKeyHolder;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\CompositeKeyRecord;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\ConvertedKeyRecord;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\FilterableCompositeKeyHolder;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\FilterableToManySubfield;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\FilterableToManySubfieldOption;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\InvalidSubfieldOptions;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\SearchableCompositeKeyHolder;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\SearchableToManyPath;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\SearchableToManySubfield;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\UnknownAdditionalField;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\UnknownFilterCondition;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\UnknownSearchField;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\UnknownSubfield;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;

class DefinitionProviderTest extends KernelTestCase
{
    public function testGuessesFormAndFilterTogether(): void
    {
        $enum = $this->define(OtherTypesExample::class)->fields['enumType'];
        $this->assertSame(EnumType::class, $enum->formType);
        $this->assertSame(ExampleEnum::class, $enum->formOptions['class']);

        $date = $this->define(CustomActionExample::class)->fields['publishAt'];
        $this->assertSame(DateTimeType::class, $date->formType);
        $this->assertSame(RangeCondition::class, $date->filter?->condition);
        $this->assertSame(DateTimeType::class, $date->filter->formOptions['entry_type']);

        $text = $this->define(BlogArticleExample::class)->fields['content'];
        $this->assertSame(ContainsCondition::class, $text->filter?->condition);

        $fields = $this->define(ArrayObjectTypesExample::class)->fields;
        foreach (['binaryType', 'blobType'] as $name) {
            $this->assertFalse($fields[$name]->editable);
            $this->assertFalse($fields[$name]->sortable);
            $this->assertNull($fields[$name]->filter);
        }
    }

    #[DataProvider('textFormats')]
    public function testStructuredValuesAreEditedAsText(string $field, string $text, mixed $expected): void
    {
        $definition = $this->define(ArrayObjectTypesExample::class)->fields[$field];
        $form = self::getContainer()->get(FormFactoryInterface::class)
            ->create($definition->formType, null, ['csrf_protection' => false] + $definition->formOptions);

        $form->submit($text);

        $this->assertTrue($form->isSynchronized());
        $this->assertEquals($expected, $form->getData());
        $this->assertSame(5, $form->createView()->vars['attr']['rows']);
    }

    /**
     * @return iterable<string, array{string, string, mixed}>
     */
    public static function textFormats(): iterable
    {
        yield 'JSON' => ['jsonType', '{"x":1}', ['x' => 1]];
        yield 'simple array' => ['simpleArray', "a\n\n b ", ['a', 'b']];
    }

    public function testReadsEntityAndFieldAttributes(): void
    {
        $article = $this->define(BlogArticleExample::class);
        $this->assertSame(['createdAt' => 'desc'], $article->defaultOrder);
        $this->assertSame('username', $article->fields['author']->target?->label);
        $this->assertSame('username', $article->fields['author']->formOptions['choice_label']);
        $this->assertSame('Author Email', $article->fields['author:email']->label);
        $this->assertSame(FieldKind::AssociatedSubfield, $article->fields['author:email']->kind);
        $this->assertTrue($article->fields['tags']->filter?->formOptions['multiple']);
        $this->assertSame(FieldKind::Virtual, $article->fields['commentsCount']->kind);
        $this->assertTrue($article->fields['commentsCount']->sortable);
    }

    public function testVirtualFieldDoesNotReplaceMappedField(): void
    {
        $fields = $this->define(BlogUserExample::class)->fields;

        $this->assertArrayHasKey('id', $fields);
        $this->assertNotEmpty(array_filter($fields, static fn($field) => $field->kind === FieldKind::Virtual));
    }

    public function testAttributesAreReadByClassAndSubclassActsAsParent(): void
    {
        $definition = $this->define(CompositeKeyHolder::class);

        $this->assertSame('entity', $definition->getAttribute(Hint::class)?->text);
        $this->assertSame('field', $definition->fields['reference']->getAttribute(Hint::class)?->text);
        $this->assertSame('Ref', $definition->fields['reference']->label);
        $this->assertEquals(
            [new RowActionRule('holder.open', ['edit'], denies: true, withContext: true)],
            $definition->rowActionRules
        );
    }

    public function testAssociationWithCompositeKeyIsEditableButNotFilterable(): void
    {
        $region = $this->define(CompositeKeyHolder::class)->fields['region'];

        $this->assertTrue($region->editable);
        $this->assertNull($region->filter);
    }

    public function testIndexAndFilterableOfTheTargetGiveToManyFieldNoFilter(): void
    {
        $target = $this->define(DeviceExample::class)->fields;
        $this->assertNotNull($target['name']->filter);
        $this->assertNotNull($target['model']->filter);

        $fields = $this->define(ShipmentExample::class)->fields;
        $this->assertNotNull($fields['devices']->filter);
        $this->assertNull($fields['devices:name']->filter);
        $this->assertNull($fields['devices:model']->filter);
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('invalidEntities')]
    public function testInvalidConfigurationNamesClassAndField(string $class, string $field, string $reason): void
    {
        $this->expectException(InvalidDefinitionException::class);
        $this->expectExceptionMessageMatches(
            sprintf('/"%s".*"%s".*%s/', preg_quote($field, '/'), preg_quote($class, '/'), preg_quote($reason, '/'))
        );

        $this->define($class);
    }

    /**
     * @return iterable<string, array{class-string, string, string}>
     */
    public static function invalidEntities(): iterable
    {
        yield 'composite grid key' => [CompositeKeyRecord::class, 'country, code', 'composite key'];
        yield 'grid key with SQL conversion' => [ConvertedKeyRecord::class, 'code', 'SQL conversion'];
        yield 'filter by composite key' => [FilterableCompositeKeyHolder::class, 'region', 'composite key'];
        yield 'search by composite key' => [SearchableCompositeKeyHolder::class, 'region', 'composite key'];
        yield 'filter by to-many field' => [FilterableToManySubfield::class, 'devices:name', 'to-many'];
        yield 'filter option of to-many field' => [FilterableToManySubfieldOption::class, 'devices:name', 'to-many'];
        yield 'search by to-many field' => [SearchableToManySubfield::class, 'devices.name', 'to-many'];
        yield 'search by to-many field that is not shown' => [SearchableToManyPath::class, 'devices.name', 'to-many'];
        yield 'additional to-many field' => [AdditionalToManySubfield::class, 'name', '"devices:name"'];
        yield 'search field' => [UnknownSearchField::class, 'missing', 'unknown field'];
        yield 'additional filter field' => [UnknownAdditionalField::class, 'name', '"missing"'];
        yield 'filter condition' => [UnknownFilterCondition::class, 'name', 'not registered'];
        yield 'subfield' => [UnknownSubfield::class, 'target:missing', 'mapped field'];
        yield 'subfield options' => [InvalidSubfieldOptions::class, 'target:name', 'field attributes'];
    }

    /**
     * @param Closure(EntityDefinition): EntityDefinition $change
     */
    #[DataProvider('invalidChanges')]
    public function testCopyIsCheckedAndLeavesTheOriginalUnchanged(Closure $change, string $field): void
    {
        $definition = $this->define(CompositeKeyHolder::class);
        $renamed = $definition->withField($definition->fields['reference']->with(label: 'Renamed'));
        $this->assertSame('Renamed', $renamed->fields['reference']->label);
        $this->assertSame('Ref', $this->define(CompositeKeyHolder::class)->fields['reference']->label);

        $this->expectException(InvalidDefinitionException::class);
        $this->expectExceptionMessageMatches(sprintf('/"%s".*"%s"/', $field, preg_quote(CompositeKeyHolder::class, '/')));

        $change($definition);
    }

    /**
     * @return iterable<string, array{Closure, string}>
     */
    public static function invalidChanges(): iterable
    {
        yield 'order' => [static fn(EntityDefinition $d) => $d->with(defaultOrder: ['missing' => 'asc']), 'missing'];
        yield 'search' => [
            static fn(EntityDefinition $d) => $d->with(
                search: new SearchDefinition(['missing'], DefaultSearch::class)
            ),
            'missing',
        ];
        yield 'filter by composite key' => [
            static fn(EntityDefinition $d) => $d->withField(
                $d->fields['region']->with(filter: new FilterDefinition(ExactCondition::class, TextType::class))
            ),
            'region',
        ];
        yield 'sortable virtual field without DQL' => [
            static fn(EntityDefinition $d) => $d->withField(new FieldDefinition(
                entityClass: $d->entityClass,
                name: 'total',
                kind: FieldKind::Virtual,
                label: 'Total',
                property: 'total',
                sortable: true
            )),
            'total',
        ];
    }

    /**
     * @param class-string $class
     */
    private function define(string $class): EntityDefinition
    {
        if (!Type::hasType(UpperCaseType::NAME)) {
            Type::addType(UpperCaseType::NAME, UpperCaseType::class);
        }
        $driver = self::getContainer()->get('doctrine')->getManager()->getConfiguration()->getMetadataDriverImpl();
        if (method_exists($driver, 'getDriver')) {
            $driver = $driver->getDriver();
        }
        $this->assertInstanceOf(MappingDriverChain::class, $driver);
        $directory = dirname(__DIR__) . '/Fixtures/Entity';
        $driver->addDriver(new AttributeDriver([$directory]), 'F0ska\AutoGridTestBundle\Tests\Fixtures\Entity');

        return self::getContainer()->get(DefinitionProvider::class)->get($class);
    }
}
