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
use Doctrine\DBAL\Connection;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Event\MassEvent;
use F0ska\AutoGridBundle\Exception\InvalidDefinitionException;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use F0ska\AutoGridTestBundle\Doctrine\DeviceSerial;
use F0ska\AutoGridTestBundle\Entity\ContainerExample;
use F0ska\AutoGridTestBundle\Entity\DeviceExample;
use F0ska\AutoGridTestBundle\Entity\RegionExample;
use F0ska\AutoGridTestBundle\Entity\SealExample;
use F0ska\AutoGridTestBundle\Entity\ShipmentExample;
use F0ska\AutoGridTestBundle\Entity\ShipmentLabelExample;
use F0ska\AutoGridTestBundle\Entity\WarehouseExample;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Grids of entities with every kind of identifier.
 */
class IdentifierTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    /**
     * @param Closure(): array{object, mixed} $create Creates a record, returns it with the value of its identifier.
     */
    #[DataProvider('records')]
    public function testRecordIsListedShownEditedSelectedAndDeleted(
        Closure $create,
        string $nameField,
        string $identifierField,
        ?string $malformed
    ): void {
        [$record, $identifier] = $create();
        $class = $record::class;
        $other = $create()[0];
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        array_map($entityManager->persist(...), [$record, $other]);
        $entityManager->flush();
        $id = (string) $identifier;
        self::getContainer()->get('event_dispatcher')->addListener(
            CustomizeEvent::EVENT_NAME,
            static function (CustomizeEvent $event): void {
                $event->setGrid($event->getGrid()->withDefinition(massActions: [new MassAction('Mark')]));
            }
        );
        $query = static fn(string $action, array $parameters): array => [
            'agId' => 'items',
            'agAction' => $action,
            'agParams' => $parameters,
        ];

        $this->startRequest($query('grid', ['filter' => [$identifierField => $id]]));
        $page = $this->renderGrid($this->createGrid($class, 'items'));
        $this->assertCount(1, $page->filter('tbody tr'));
        $link = (string) $page->filter('tbody a[href*="agAction=view"]')->attr('href');
        parse_str((string) parse_url($link, PHP_URL_QUERY), $link);
        $this->assertSame($id, $link['agParams']['id']);
        $this->assertSame($id, $page->filter('input[name="mass-items[ids][]"]')->attr('value'));
        // The token belongs to the session of the page that is opened before the submission.
        $token = function (string $form) use ($query, $class): ?string {
            $this->startRequest($query('grid', []));

            return $this->renderGrid($this->createGrid($class, 'items'))
                ->filter(sprintf('form[name="%s"] [name$="[_token]"]', $form))
                ->attr('value');
        };

        $this->startRequest($query('view', ['id' => $id]));
        $view = $this->renderGrid($this->createGrid($class, 'items'));
        $this->assertCount(0, $view->filter('.alert-danger'));
        $this->assertStringContainsString($id, $view->text());

        $this->startRequest($query('edit', ['id' => $id]));
        $form = $this->renderGrid($this->createGrid($class, 'items'))->filter('form[name="form-items"]');
        $this->assertCount(0, $form->filter(sprintf('[name^="form-items[%s]"]', $identifierField)));
        $values = $form->form([sprintf('form-items[%s]', $nameField) => 'Saved'], 'POST')->getPhpValues();
        $this->startRequest($query('edit', ['id' => $id]), $values);
        $location = (string) $this->createGrid($class, 'items')->getResponse()?->headers->get('Location');
        $this->assertStringContainsString(rawurlencode('agParams[id]') . '=' . $id, $location);

        $selected = [];
        self::getContainer()->get('event_dispatcher')->addListener(
            MassEvent::EVENT_NAME,
            static function (MassEvent $event) use (&$selected): void {
                $selected = $event->getIds();
            }
        );
        $this->startRequest($query('mass', []), [
            'mass-items' => ['code' => 'mark', 'ids' => [$id], '_token' => $token('mass-items')],
        ]);
        $this->createGrid($class, 'items');
        $this->assertEquals([$identifier], $selected);

        $requests = $malformed === null
            ? []
            : [['view', ['id' => $malformed]], ['grid', ['filter' => [$identifierField => $malformed]]]];
        foreach ($requests as $request) {
            $this->startRequest($query(...$request));
            $this->assertStringContainsString(
                'Invalid request parameter',
                $this->renderGrid($this->createGrid($class, 'items'))->filter('.alert-danger')->text('')
            );
        }

        $this->startRequest($query('delete', []), [
            'delete-items' => ['id' => $id, '_token' => $token('delete-items')],
        ]);
        $this->assertNotNull($this->createGrid($class, 'items')->getResponse());
        $this->startRequest($query('view', ['id' => $id]));
        $this->assertSame(
            'Not found',
            $this->renderGrid($this->createGrid($class, 'items'))->filter('.alert-danger')->text('')
        );
    }

    public static function records(): iterable
    {
        yield 'text not named "id"' => [
            static function (): array {
                $code = 'w/' . bin2hex(random_bytes(6));

                return [new WarehouseExample($code, 'New'), $code];
            },
            'name',
            'code',
            null,
        ];
        yield 'type of the application' => [
            static function (): array {
                $serial = DeviceSerial::generate();

                return [new DeviceExample($serial, 'New'), $serial];
            },
            'name',
            'serial',
            'ABCDEFABCDEFABCD',
        ];
        yield 'UUID' => [
            static function (): array {
                $shipment = (new ShipmentExample())->setReference('New');

                return [$shipment, $shipment->getId()];
            },
            'reference',
            'id',
            '1',
        ];
        yield 'association' => [
            static function (): array {
                $shipment = (new ShipmentExample())->setReference('New');
                self::getContainer()->get('doctrine')->getManager()->persist($shipment);

                return [new ShipmentLabelExample($shipment, 'New'), $shipment->getId()];
            },
            'name',
            'shipment',
            'x',
        ];
    }

    #[DataProvider('associations')]
    public function testAssociationIsShownFilteredAndSaved(
        string $class,
        string $field,
        string $label,
        array $choiceOptions = [],
        bool $isSaved = true
    ): void {
        $names = array_map(static fn(): string => bin2hex(random_bytes(6)), [1, 2]);
        $records = array_map($this->createLinkedRecords(...), $names);
        self::getContainer()->get('event_dispatcher')->addListener(
            CustomizeEvent::EVENT_NAME,
            static function (CustomizeEvent $event) use ($field, $choiceOptions): void {
                $grid = $event->getGrid();
                $definition = $grid->fields[$field];
                $event->setGrid($grid->with(definition: $grid->definition->withField($definition->with(
                    formOptions: $choiceOptions + $definition->formOptions,
                    filter: $definition->filter->with(formOptions: $choiceOptions + $definition->filter->formOptions)
                ))));
            }
        );

        $this->startRequest();
        $form = $this->renderGrid($this->createGrid($class, 'items'))
            ->filter(sprintf('form[name="filter-%s-items"]', $field));
        parse_str((string) parse_url((string) $form->attr('action'), PHP_URL_QUERY), $query);
        $select = $form->filter('select');
        $option = $select->filter(sprintf('option:contains("%s")', $label . ' ' . $names[0]));
        $this->assertCount(1, $option);
        $value = (string) $option->attr('value');
        $value = str_ends_with((string) $select->attr('name'), '[]') ? [$value] : $value;
        $this->startRequest($query, [sprintf('filter-%s-items', $field) => [
            $field => $value,
            '_token' => $form->filter('[name$="[_token]"]')->attr('value'),
        ]]);
        $grid = $this->createGrid($class, 'items');
        $location = (string) $grid->getResponse()?->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->startRequest();
        $this->assertPage([$records[0][$class]], $this->readPage($class, $query['agParams']));

        $this->startRequest($query);
        $page = $this->renderGrid($this->createGrid($class, 'items'));
        $this->assertCount(1, $page->filter('tbody tr'));
        $selected = $page->filter(sprintf('form[name="filter-%s-items"] option[selected]', $field));
        $this->assertStringContainsString($names[0], $selected->text(''));
        $this->assertStringContainsString($label . ' ' . $names[0], $page->filter('tbody tr')->text());

        if (!$isSaved) {
            return;
        }
        $link = (string) $page->filter('tbody a[href*="agAction=edit"]')->attr('href');
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $this->startRequest($query);
        $form = $this->renderGrid($this->createGrid($class, 'items'))->filter('form[name="form-items"]');
        $selected = $form->filter(sprintf('[name^="form-items[%s]"] option[selected]', $field));
        $this->assertSame([$label . ' ' . $names[0]], $selected->each(static fn(Crawler $option) => $option->text()));
        $option = $form->filter(sprintf('option:contains("%s")', $label . ' ' . $names[1]))->attr('value');
        $values = $form->form(null, 'POST')->getPhpValues();
        $values['form-items'][$field] = is_array($value) ? [$option] : $option;
        $this->startRequest($query, $values);
        $this->assertNotNull($this->createGrid($class, 'items')->getResponse());
        $saved = self::getContainer()->get(PropertyAccessorInterface::class)->getValue($records[0][$class], $field);
        $this->assertSame(
            [$label . ' ' . $names[1]],
            array_values(array_map(
                static fn(object $record): string => $record instanceof ShipmentExample
                    ? $record->getReference()
                    : $record->name,
                is_iterable($saved) ? iterator_to_array($saved) : [$saved]
            ))
        );
    }

    public static function associations(): iterable
    {
        yield 'text' => [DeviceExample::class, 'warehouse', 'Warehouse'];
        yield 'type of the application, to-many' => [ShipmentExample::class, 'devices', 'Device'];
        yield 'binary' => [ContainerExample::class, 'seal', 'Seal'];
        yield 'UUID' => [ShipmentLabelExample::class, 'shipment', 'Shipment', ['choice_label' => 'reference'], false];
        yield 'association, inverse side' => [ShipmentExample::class, 'label', 'Label', [], false];
    }

    /**
     * @param Closure(Connection): object $create
     */
    #[DataProvider('recordsWithoutReadableIdentifier')]
    public function testIdentifierWithoutReadableTextWorksInEveryRequest(
        Closure $create,
        string $property,
        ?string $expected,
        bool $isSingleParameter
    ): void {
        if ($isSingleParameter) {
            $this->useSingleParameter();
        }
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $record = $create($entityManager->getConnection());
        $second = $record instanceof WarehouseExample
            ? new WarehouseExample(bin2hex(random_bytes(6)), 'New')
            : $create($entityManager->getConnection());
        $name = bin2hex(random_bytes(6));
        [$record->name, $second->name] = [$name . ' 1', $name . ' 2'];
        array_map($entityManager->persist(...), [$record, $second]);
        $entityManager->flush();
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $dispatcher->addListener(CustomizeEvent::EVENT_NAME, static function (CustomizeEvent $event): void {
            $event->setGrid($event->getGrid()->withDefinition(massActions: [new MassAction('Mark')]));
        });
        $selected = [];
        $dispatcher->addListener(MassEvent::EVENT_NAME, static function (MassEvent $event) use (&$selected): void {
            $selected = $event->getIds();
        });
        $create = fn() => $this->createGrid(
            $record::class,
            'items',
            initialParameters: ['filter' => ['name' => $name]]
        );
        $readQuery = static function (?string $url): array {
            parse_str((string) parse_url((string) $url, PHP_URL_QUERY), $query);

            return $query;
        };

        $this->startRequest();
        $page = $this->renderGrid($create());
        $ids = $page->filter('input[name="mass-items[ids][]"]')->extract(['value']);
        $this->assertCount(2, array_unique($ids));
        if ($expected !== null) {
            $this->assertContains($expected, $ids);
        }
        $form = $page->filter('form[name="mass-items"]');
        $this->startRequest($readQuery($form->attr('action')), ['mass-items' => [
            'code' => 'mark',
            'ids' => $ids,
            '_token' => $form->filter('[name$="[_token]"]')->attr('value'),
        ]]);
        $create();
        $this->assertEqualsCanonicalizing([$record->$property, $second->$property], $selected);

        $viewed = [];
        foreach ($page->filter('tbody a[title="View"]')->extract(['href']) as $link) {
            $this->startRequest($readQuery($link));
            preg_match('/' . $name . ' \d/', $this->renderGrid($create())->text(), $match);
            $viewed[] = $match[0] ?? null;
        }
        $this->assertEqualsCanonicalizing([$record->name, $second->name], $viewed);
    }

    public static function recordsWithoutReadableIdentifier(): iterable
    {
        $records = [
            'raw bytes' => [
                static fn(): SealExample => new SealExample("\xFF\x00" . random_bytes(6), 'New'),
                'chip',
                null,
            ],
            'empty string' => [static function (Connection $connection): WarehouseExample {
                // Doctrine ORM cannot delete the record of an earlier run.
                $connection->delete('device_example', ['warehouse_id' => '']);
                $connection->delete('warehouse_example', ['code' => '']);

                return new WarehouseExample('', 'New');
            }, 'code', '~'],
        ];
        foreach ($records as $name => $arguments) {
            yield $name => [...$arguments, false];
            yield $name . ', single parameter' => [...$arguments, true];
        }
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testRecordsOfAssociationWithBinaryIdentifierAreFiltered(bool $isSingleParameter): void
    {
        if ($isSingleParameter) {
            $this->useSingleParameter();
        }
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $chip = "\xFF\x00" . random_bytes(6);
        $seal = new SealExample($chip, 'Seal');
        $container = new ContainerExample('Container', $seal);
        array_map($entityManager->persist(...), [$seal, $container]);
        $entityManager->flush();

        $this->startRequest();
        $url = self::getContainer()->get(GridUrlGenerator::class)->generate(
            $this->createGrid(ContainerExample::class, 'items')->getContext()['grid'],
            'grid',
            ['filter' => ['seal' => '~' . bin2hex($chip)]]
        );
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->startRequest($query);
        $this->assertPage([$container], $this->readPage(ContainerExample::class, []));

        $this->startRequest();
        $this->assertPage([$container], $this->readPage(ContainerExample::class, [], context: ['seal' => $chip]));
    }

    public function testContextAcceptsIdentifiersAndRecords(): void
    {
        $records = $this->createLinkedRecords(bin2hex(random_bytes(6)));
        $this->createLinkedRecords(bin2hex(random_bytes(6)));
        $this->startRequest();
        $shipment = $records[ShipmentExample::class];

        foreach (
            [
                ['shipment' => $shipment],
                ['shipment' => $shipment->getId()],
                ['shipment.id' => $shipment->getId()],
            ] as $context
        ) {
            $this->assertPage(
                [$records[ShipmentLabelExample::class]],
                $this->readPage(ShipmentLabelExample::class, [], context: $context)
            );
        }
    }

    public function testCompositeKeyIsShownInAssociationAndFailsInGrid(): void
    {
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $region = new RegionExample('UA', bin2hex(random_bytes(4)), 'Region of a warehouse');
        $warehouse = new WarehouseExample(bin2hex(random_bytes(6)), 'Warehouse');
        $warehouse->region = $region;
        array_map($entityManager->persist(...), [$region, $warehouse]);
        $entityManager->flush();
        $this->startRequest();

        $page = $this->renderGrid($this->createGrid(
            WarehouseExample::class,
            'items',
            initialAction: 'view',
            initialParameters: ['id' => $warehouse->code]
        ));
        $this->assertStringContainsString('Region of a warehouse', $page->text());

        $this->expectException(InvalidDefinitionException::class);
        $this->expectExceptionMessage('composite key');
        $this->createGrid(RegionExample::class, 'items');
    }

    /**
     * @return array<class-string, object> By class.
     */
    private function createLinkedRecords(string $name): array
    {
        $warehouse = new WarehouseExample(bin2hex(random_bytes(6)), 'Warehouse ' . $name);
        $device = new DeviceExample(DeviceSerial::generate(), 'Device ' . $name);
        $device->warehouse = $warehouse;
        $shipment = (new ShipmentExample())->setReference('Shipment ' . $name)->addDevice($device);
        $label = new ShipmentLabelExample($shipment, 'Label ' . $name);
        $seal = new SealExample("\xFF\x00" . random_bytes(6), 'Seal ' . $name);
        $container = new ContainerExample('Container ' . $name, $seal);
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $records = [];
        foreach ([$warehouse, $device, $shipment, $label, $seal, $container] as $record) {
            $entityManager->persist($record);
            $records[$record::class] = $record;
        }
        $entityManager->flush();

        return $records;
    }
}
