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
use F0ska\AutoGridBundle\Attribute\Entity\AdvancedFilter;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\BundleConfiguration;
use F0ska\AutoGridBundle\Definition\ButtonDisplay;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\View\TemplateArea;
use F0ska\AutoGridTestBundle\Entity\ArrayObjectTypesExample;
use F0ska\AutoGridTestBundle\Entity\Announcement;
use F0ska\AutoGridTestBundle\Entity\BlogArticle;
use F0ska\AutoGridTestBundle\Entity\CorporateClient;
use F0ska\AutoGridTestBundle\Entity\Employee;
use F0ska\AutoGridTestBundle\Entity\SalesOrder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Profiler\Profile;

/**
 * Templates, columns, buttons and values of the pages.
 */
class RenderingTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    /** Areas that only the entity sets, and the icons that every theme shares. */
    private const array AREAS_OUTSIDE_THEME = [TemplateArea::BEFORE, TemplateArea::AFTER, TemplateArea::ICONS];

    /**
     * @param bool $isMoved Whether the configuration names another path for every area.
     */
    #[TestWith([false, 'app', null])]
    #[TestWith([true, 'app', null])]
    #[TestWith([false, 'missing', 'app'])]
    #[TestWith([false, 'app', null, 'tailwind'])]
    public function testApplicationCanReplaceEveryTemplate(
        bool $isMoved,
        string $theme,
        ?string $routeTheme,
        string $source = 'bootstrap_5'
    ): void {
        $config = self::getContainer()->getParameter('f0ska_auto_grid.config');
        $directory = dirname((string) (new ReflectionClass(BundleConfiguration::class))->getFileName(), 2)
            . '/templates/' . $source;
        $templates = $expected = [];
        foreach (Finder::create()->files()->in($directory) as $file) {
            $templates['app/' . $file->getRelativePathname()] = $file->getContents();
        }
        foreach (array_diff((new ReflectionClass(TemplateArea::class))->getConstants(), self::AREAS_OUTSIDE_THEME) as $area) {
            $setting = &$config['template'];
            foreach (explode('.', $area) as $key) {
                $setting = &$setting[$key];
            }
            $path = $setting;
            if ($isMoved) {
                $setting = 'moved/' . $path;
                $templates['app/' . $setting] = $templates['app/' . $path];
                unset($templates['app/' . $path]);
            }
            $expected[] = 'app/' . $setting;
            unset($setting);
        }
        $config['template']['theme'] = $theme;
        self::getContainer()->set(BundleConfiguration::class, new BundleConfiguration($config));
        $this->addTemplates($templates);
        $this->customize(static fn(GridContext $grid): GridContext => $grid->withDefinition(
            templates: [],
            routes: []
        ));

        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $employee = $entityManager->getRepository(Employee::class)->findOneBy([]);
        $types = (new ArrayObjectTypesExample())
            ->setSimpleArray(['one'])
            ->setJsonType(['one'])
            ->setBinaryType('one')
            ->setBlobType('one');
        $entityManager->persist($types);
        $entityManager->flush();
        $pages = [
            [SalesOrder::class, 'grid', []],
            [CorporateClient::class, 'grid', []],
            [BlogArticle::class, 'grid', []],
            [ArrayObjectTypesExample::class, 'view', ['id' => $types->getId()]],
            [Employee::class, 'view', ['id' => $employee->getId()]],
            [Employee::class, 'edit', ['id' => $employee->getId()]],
            [Employee::class, 'view', ['id' => 0]],
        ];
        foreach ($pages as [$class, $action, $parameters]) {
            $this->startRequest();
            $attributes = $this->requestStack()->getCurrentRequest()?->attributes;
            $attributes?->set('_autogrid_theme', $routeTheme);
            $attributes?->set('viewer', 'hr');
            $this->renderGrid($this->createGrid(
                $class,
                'items',
                initialAction: $action,
                initialParameters: $parameters
            ));
        }

        $rendered = $this->readRenderedTemplates(self::getContainer()->get('twig.profile'));
        // No demo field has the type "ascii_string".
        $this->assertSame(
            [],
            array_diff($expected, $rendered, ['app/field/ascii.html.twig', 'app/moved/field/ascii.html.twig'])
        );
        $this->assertSame([], preg_grep('~^@F0skaAutoGrid/(bootstrap_5|tailwind)/~', $rendered));
    }

    public function testMostSpecificTemplateOfFieldIsUsed(): void
    {
        $record = $this->createRecord();
        $config = self::getContainer()->getParameter('f0ska_auto_grid.config');
        $config['template']['field']['text'] = '@App/configuration';
        $config['template']['field']['date'] = '@App/configuration';
        self::getContainer()->set(BundleConfiguration::class, new BundleConfiguration($config));
        $this->addTemplates([
            '@App/configuration' => 'from configuration',
            '@App/entity' => 'from entity',
            '@App/field' => 'from field',
        ]);
        /** @var list<string> $fieldTemplates */
        $fieldTemplates = [];
        $this->customize(static function (GridContext $grid) use (&$fieldTemplates): GridContext {
            $definition = $grid->definition->with(templates: [TemplateArea::FIELD_TEXT => '@App/entity']);
            foreach ($fieldTemplates as $name) {
                $definition = $definition->withField($definition->fields[$name]->with(viewTemplate: '@App/field'));
            }

            return $grid->with(definition: $definition);
        });

        $text = $this->renderPage('view', ['id' => $record->getId()])->text();
        $this->assertStringContainsString('Name from entity', $text);
        $this->assertStringContainsString('Publish at from configuration', $text);

        $fieldTemplates = ['name', 'publishAt'];
        $text = $this->renderPage('view', ['id' => $record->getId()])->text();
        $this->assertStringContainsString('Name from field', $text);
        $this->assertStringContainsString('Publish at from field', $text);
    }

    /**
     * @param string[] $denied Codes of actions.
     */
    #[DataProvider('actionColumns')]
    public function testActionColumnIsPresentWhenItHasButton(array $denied, bool $hasCustomAction, bool $isPresent): void
    {
        $this->createRecord();
        $this->customize(static fn(GridContext $grid): GridContext => $grid->withDefinition(
            permissions: array_map(static fn(string $action): Permission => new Permission($action, false), $denied),
            hasCustomAction: $hasCustomAction
        ));

        $page = $this->renderPage('grid');
        // Name, description, enabled, publish at, id.
        $columns = $isPresent ? 6 : 5;
        $this->assertCount($columns, $page->filter('col'));
        $this->assertCount($columns, $page->filter('thead tr')->last()->filter('th'));
        $this->assertCount($columns, $page->filter('tbody tr')->first()->filter('td'));
    }

    public static function actionColumns(): iterable
    {
        yield 'no button' => [['create', 'view', 'edit', 'delete'], false, false];
        yield 'button in the header' => [['view', 'edit', 'delete'], false, true];
        yield 'button of a record' => [['create', 'view', 'edit'], false, true];
        yield 'custom action' => [['create', 'view', 'edit', 'delete'], true, true];
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testDeleteButtonOfViewPageHasItsOwnSetting(bool $isShown): void
    {
        $record = $this->createRecord();
        $this->customize(static function (GridContext $grid) use ($isShown): GridContext {
            $buttons = $grid->definition->buttons;
            $buttons['delete'] = new ButtonDisplay(inGrid: !$isShown, inView: $isShown);

            return $grid->withDefinition(buttons: $buttons);
        });

        $page = $this->renderPage('view', ['id' => $record->getId()]);
        $this->assertCount($isShown ? 1 : 0, $page->filter('button[name="delete-items[id]"]'));
    }

    public function testRangeFilterHasTwoInputs(): void
    {
        $this->customize(static fn(GridContext $grid): GridContext => $grid->withDefinition(
            routes: [],
            advancedFilter: new AdvancedFilter()
        ));
        $this->startRequest();
        $page = $this->renderGrid($this->createGrid(SalesOrder::class, 'items'));

        foreach (['form[name="filter-total-items"]', 'form[name="filter-items"]'] as $form) {
            $this->assertCount(2, $page->filter($form)->filter('input[name*="[total]"]'), $form);
        }
    }

    public function testTextIsEscapedAndTruncatedOnlyInGrid(): void
    {
        $record = $this->createRecord()->setDescription('<b>5 < 6</b> ' . str_repeat('word ', 60) . 'end');
        self::getContainer()->get('doctrine')->getManager()->flush();
        $truncate = 20;
        $this->customize(static function (GridContext $grid) use (&$truncate): GridContext {
            $definition = $grid->definition;

            return $grid->with(definition: $definition->withField(
                $definition->fields['description']->with(truncate: $truncate)
            ));
        });

        $grid = fn(): string => $this->renderPage('grid', ['filter' => ['name' => $record->getName()]])->text();
        $this->assertStringContainsString('<b>5 < 6</b> word w…', $grid());
        $truncate = 0;
        $this->assertStringContainsString('word end', $grid());
        $truncate = 20;
        $this->assertStringContainsString('word end', $this->renderPage('view', ['id' => $record->getId()])->text());
    }

    public function testPagesRenderWithoutCsrfProtection(): void
    {
        self::getContainer()->set('form.type_extension.csrf', new class () extends AbstractTypeExtension {
            public static function getExtendedTypes(): iterable
            {
                return [FormType::class];
            }
        });
        $record = $this->createRecord();

        foreach (['grid', 'view', 'edit'] as $action) {
            $page = $this->renderPage($action, $action === 'grid' ? [] : ['id' => $record->getId()]);
            $this->assertCount(1, $page->filter('form[name="delete-items"]'), $page->text());
            $this->assertCount(0, $page->filter('[name$="[_token]"]'));
        }
    }

    public function testGridIsRenderedAsPartOfTemplate(): void
    {
        $this->startRequest();
        $this->expectOutputString('');
        $html = self::getContainer()->get('twig')
            ->createTemplate('[{{ ag_render(grid) }}]')
            ->render(['grid' => $this->createGrid(Announcement::class, 'items')]);

        $this->assertMatchesRegularExpression('~^\[<div id=".*</div>\s*]$~s', $html);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function renderPage(string $action, array $parameters = []): Crawler
    {
        $this->startRequest(['agId' => 'items', 'agAction' => $action, 'agParams' => $parameters]);

        return $this->renderGrid($this->createGrid(Announcement::class, 'items'));
    }

    /**
     * @param array<string, string> $templates
     */
    private function addTemplates(array $templates): void
    {
        $twig = self::getContainer()->get('twig');
        $twig->setLoader(new ChainLoader([new ArrayLoader($templates), $twig->getLoader()]));
    }

    /**
     * @return list<string> Names of the templates that were rendered.
     */
    private function readRenderedTemplates(Profile $profile): array
    {
        // Only the blocks of a form theme are rendered.
        $names = $profile->isTemplate() || $profile->isBlock() ? [$profile->getTemplate()] : [];
        foreach ($profile as $child) {
            array_push($names, ...$this->readRenderedTemplates($child));
        }

        return $names;
    }

    private function createRecord(): Announcement
    {
        $record = (new Announcement())
            ->setName('Record ' . bin2hex(random_bytes(6)))
            ->setEnabled(true)
            ->setPublishAt(new DateTimeImmutable('2026-01-01'));
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->persist($record);
        $entityManager->flush();

        return $record;
    }
}
