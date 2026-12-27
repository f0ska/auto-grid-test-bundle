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
use F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission;
use F0ska\AutoGridBundle\Attribute\Entity\Searchable;
use F0ska\AutoGridBundle\Definition\EntityDefinition;
use F0ska\AutoGridBundle\Definition\FieldDefinition;
use F0ska\AutoGridBundle\Definition\FieldKind;
use F0ska\AutoGridBundle\Definition\FilterDefinition;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use F0ska\AutoGridBundle\Metadata\DefinitionProvider;
use F0ska\AutoGridBundle\Query\Filter\ContainsCondition;
use F0ska\AutoGridBundle\Query\Filter\ExactCondition;
use F0ska\AutoGridBundle\Query\Filter\RangeCondition;
use F0ska\AutoGridTestBundle\Enum\Color;
use F0ska\AutoGridTestBundle\Entity\ArrayObjectTypesExample;
use F0ska\AutoGridTestBundle\Entity\BlogArticle;
use F0ska\AutoGridTestBundle\Entity\BlogAuthor;
use F0ska\AutoGridTestBundle\Entity\DateTimeTypesExample;
use F0ska\AutoGridTestBundle\Entity\DeviceExample;
use F0ska\AutoGridTestBundle\Entity\OtherTypesExample;
use F0ska\AutoGridTestBundle\Entity\ShipmentExample;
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
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\TypedAssociationHolder;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\UnknownAdditionalField;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\UnknownSearchField;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Entity\UnknownSubfield;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

class DefinitionProviderTest extends KernelTestCase
{
    public function testGuessesFormAndFilterTogether(): void
    {
        $enum = $this->define(OtherTypesExample::class)->fields['enumType'];
        $this->assertSame(EnumType::class, $enum->formType);
        $this->assertSame(Color::class, $enum->formOptions['class']);

        $date = $this->define(DateTimeTypesExample::class)->fields['datetimeType'];
        $this->assertSame(DateTimeType::class, $date->formType);
        $this->assertSame(RangeCondition::class, $date->filter?->condition);
        $this->assertSame(DateTimeType::class, $date->filter->formOptions['entry_type']);

        $text = $this->define(BlogArticle::class)->fields['content'];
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
        $article = $this->define(BlogArticle::class);
        $this->assertSame(['createdAt' => 'desc'], $article->defaultOrder);
        $this->assertSame('name', $article->fields['author']->target?->label);
        $this->assertSame('name', $article->fields['author']->formOptions['choice_label']);
        $this->assertSame('Author email', $article->fields['author:email']->label);
        $this->assertSame(FieldKind::AssociatedSubfield, $article->fields['author:email']->kind);
        $this->assertTrue($article->fields['tags']->filter?->formOptions['multiple']);
        $this->assertSame(FieldKind::Virtual, $article->fields['commentsCount']->kind);
        $this->assertTrue($article->fields['commentsCount']->sortable);
    }

    public function testVirtualFieldDoesNotReplaceMappedField(): void
    {
        $fields = $this->define(BlogAuthor::class)->fields;

        $this->assertArrayHasKey('id', $fields);
        $this->assertNotEmpty(array_filter($fields, static fn($field) => $field->kind === FieldKind::Virtual));
    }

    public function testAttributesAreReadByClassAndSubclassActsAsParent(): void
    {
        $definition = $this->define(CompositeKeyHolder::class);

        $this->assertSame('Ref', $definition->fields['reference']->label);
        $this->assertEquals(
            [new RowActionPermission('holder.open', ['edit'], RowActionPermission::Deny, withContext: true)],
            $definition->rowActionPermissions
        );
    }

    public function testAssociationWithCompositeKeyIsEditableButNotFilterable(): void
    {
        $region = $this->define(CompositeKeyHolder::class)->fields['region'];

        $this->assertTrue($region->editable);
        $this->assertNull($region->filter);
    }

    public function testRequiredAssociationIsCheckedInFormAndNotInFilter(): void
    {
        $holder = $this->define(CompositeKeyHolder::class)->fields;
        $this->assertTrue($holder['region']->formOptions['required']);
        $this->assertEquals([new NotBlank()], $holder['region']->formOptions['constraints']);
        $this->assertArrayNotHasKey('constraints', $holder['origin']->formOptions);
        $this->assertArrayNotHasKey('setter', $holder['origin']->formOptions);

        $article = $this->define(BlogArticle::class)->fields;
        $this->assertEquals([new NotBlank()], $article['author']->formOptions['constraints']);
        $this->assertArrayNotHasKey('constraints', $article['author']->filter->formOptions ?? []);
        $this->assertFilterHasNoSetter($article['author']);
    }

    public function testFilterDoesNotWriteWithSetterOfOwnField(): void
    {
        $this->assertFilterHasNoSetter($this->define(BlogArticle::class)->fields['title']);
        $this->assertFilterHasNoSetter($this->define(DateTimeTypesExample::class)->fields['datetimeType']);
    }

    public function testAssociationWithOwnFormTypeIsCheckedOnlyIfRequired(): void
    {
        $fields = $this->define(TypedAssociationHolder::class)->fields;
        foreach (['author', 'reviewer', 'editor'] as $name) {
            $this->assertTrue($fields[$name]->formOptions['required'] ?? null, $name);
            $this->assertEquals([new NotBlank()], $fields[$name]->formOptions['constraints'], $name);
        }
        $this->assertSame([TypedAssociationHolder::class, 'writeReviewer'], $fields['reviewer']->formOptions['setter']);
        $this->assertFilterHasNoSetter($fields['reviewer']);
        $this->assertFalse($fields['translator']->formOptions['required']);
        $this->assertArrayNotHasKey('required', $fields['sponsor']->formOptions);
        foreach (['translator', 'sponsor'] as $name) {
            $this->assertArrayNotHasKey('constraints', $fields[$name]->formOptions, $name);
            $this->assertArrayNotHasKey('setter', $fields[$name]->formOptions, $name);
        }

        $record = new TypedAssociationHolder();
        $authors = self::getContainer()->get('doctrine')->getRepository(BlogAuthor::class);
        $record->author = $author = $authors->findOneBy([]);
        $form = self::getContainer()->get(FormFactoryInterface::class)
            ->createBuilder(options: ['csrf_protection' => false], data: $record)
            ->add('author', $fields['author']->formType, $fields['author']->formOptions)
            ->getForm();
        $form->submit(['author' => '']);

        $this->assertSame('This value should not be blank.', $form->get('author')->getErrors()[0]?->getMessage());
        $this->assertSame($author, $record->author);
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
        yield 'search' => [static fn(EntityDefinition $d) => $d->with(search: new Searchable(['missing'])), 'missing'];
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

    private function assertFilterHasNoSetter(FieldDefinition $field): void
    {
        $this->assertArrayHasKey('setter', $field->formOptions);
        $this->assertNotNull($field->filter);
        $options = $field->filter->formOptions;
        $this->assertArrayNotHasKey('setter', $options['entry_options'] ?? $options);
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
