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
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;
use F0ska\AutoGridBundle\Attribute\Entity\MassAction;
use F0ska\AutoGridBundle\Attribute\Entity\RowActionPermission;
use F0ska\AutoGridBundle\Attribute\Entity\Searchable;
use F0ska\AutoGridBundle\Event\CustomizeEvent;
use F0ska\AutoGridBundle\Event\ExportEvent;
use F0ska\AutoGridBundle\Event\MassEvent;
use F0ska\AutoGridBundle\Query\Filter\ExactCondition;
use F0ska\AutoGridBundle\Query\Filter\StartsWithCondition;
use F0ska\AutoGridBundle\Query\GridQueryFactory;
use F0ska\AutoGridBundle\Query\RecordQueryBuilder;
use F0ska\AutoGridBundle\Query\Search\DefaultSearch;
use F0ska\AutoGridTestBundle\Doctrine\DeviceSerial;
use F0ska\AutoGridTestBundle\Entity\Announcement;
use F0ska\AutoGridTestBundle\Entity\ContainerExample;
use F0ska\AutoGridTestBundle\Entity\DeviceExample;
use F0ska\AutoGridTestBundle\Entity\OtherTypesExample;
use F0ska\AutoGridTestBundle\Entity\SealExample;
use F0ska\AutoGridTestBundle\Entity\ShipmentExample;
use F0ska\AutoGridTestBundle\Entity\ShipmentLabelExample;
use F0ska\AutoGridTestBundle\Entity\WarehouseExample;
use F0ska\AutoGridTestBundle\Enum\Color;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Doctrine\FieldFunction;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Form\LimitsType;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Query\CallbackCondition;
use F0ska\AutoGridTestBundle\Tests\Fixtures\Query\CallbackSearch;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Uid\Uuid;

/**
 * Records that a grid finds, counts, loads and hands over.
 */
class GridQueryTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    /** Text that all records of one test have in common. */
    private string $token;

    protected function setUp(): void
    {
        $this->token = bin2hex(random_bytes(6));
        $this->startRequest();
    }

    /**
     * @param Closure(self, list<DeviceExample>): array{array<string, mixed>, array<string, mixed>} $restrict Returns
     *     the state and the arguments of the grid.
     */
    #[DataProvider('toManyRestrictions')]
    public function testToManyRestrictionReturnsFullPagesAndExactCount(Closure $restrict): void
    {
        $devices = [$this->createDevice(), $this->createDevice(), $this->createDevice()];
        for ($i = 0; $i < 12; $i++) {
            $this->createShipment(sprintf('%s %02d', $this->token, $i), devices: $devices);
        }
        $this->createShipment($this->token . ' other');
        [$filter, $arguments] = $restrict($this, $devices);
        $state = array_replace_recursive(['filter' => ['reference' => $this->token]], $filter);

        [$rows, $count] = $this->readPage(ShipmentExample::class, $state, ...$arguments);
        $this->assertSame(12, $count);
        $this->assertSame(
            array_map(fn(int $i): string => sprintf('%s %02d', $this->token, $i), range(0, 9)),
            $this->getReferences($rows)
        );

        [$rows] = $this->readPage(ShipmentExample::class, $state + ['page' => 2], ...$arguments);
        $this->assertCount(2, $rows);
    }

    public static function toManyRestrictions(): iterable
    {
        $join = static fn(RecordQueryBuilder $builder): RecordQueryBuilder => $builder
            ->innerJoin($builder->getRootAliases()[0] . '.devices', 'own')
            ->setParameter('device', 'Device%');

        yield 'filter by several records' => [
            static fn(self $test, array $devices): array => [
                ['filter' => ['devices' => array_map(strval(...), array_column($devices, 'serial'))]],
                [],
            ],
        ];
        yield 'context' => [
            static fn(self $test): array => [[], ['context' => ['devices.name' => 'Device ' . $test->token]]],
        ];
        yield 'condition with a join of its own' => [static function (self $test) use ($join): array {
            self::getContainer()->set(ExactCondition::class, new CallbackCondition(
                static function (RecordQueryBuilder $builder) use ($join): string {
                    $join($builder);

                    return 'own.name LIKE :device';
                }
            ));
            $test->customizeFilter('note', condition: ExactCondition::class, additionalFields: []);

            return [['filter' => ['note' => 'x']], []];
        }];
        yield 'search service with a join of its own' => [static function () use ($join): array {
            self::getContainer()->set(DefaultSearch::class, new CallbackSearch(
                static fn(RecordQueryBuilder $builder) => $join($builder)->andWhere('own.name LIKE :device')
            ));

            return [['search' => ['term' => 'x']], []];
        }];
    }

    #[TestWith([CollectionType::class])]
    #[TestWith([LimitsType::class])]
    public function testCustomConditionWithCollectionFormReceivesSeveralValues(string $formType): void
    {
        $shipments = array_map(fn(string $suffix) => $this->createShipment($this->token . $suffix), ['a', 'b', 'c']);
        self::getContainer()->set(ExactCondition::class, new CallbackCondition(
            static fn(RecordQueryBuilder $builder, string $path, mixed $value): string => sprintf(
                '%s BETWEEN %s AND %s',
                $path,
                $builder->bind($value['min']),
                $builder->bind($value['max'])
            )
        ));
        $this->customizeFilter(
            'reference',
            condition: ExactCondition::class,
            formType: $formType,
            formOptions: ['entry_type' => TextType::class, 'data' => ['min' => null, 'max' => null]],
            additionalFields: []
        );
        $state = ['filter' => ['reference' => ['min' => $this->token . 'a', 'max' => $this->token . 'b']]];

        $this->assertPage([$shipments[0], $shipments[1]], $this->readPage(ShipmentExample::class, $state));
    }

    public function testContextEntriesOnOneToManyAssociationConcernTheSameRecord(): void
    {
        [$name, $model] = ['alpha ' . $this->token, 'beta ' . $this->token];
        $extra = $this->createDevice(name: 'other', model: 'other');
        $match = $this->createShipment('1', devices: [$this->createDevice(name: $name, model: $model), $extra]);
        $split = $this->createShipment('2', devices: [
            $this->createDevice(name: $name, model: 'other'),
            $this->createDevice(name: 'other', model: $model),
        ]);
        $unmarked = $this->createShipment('3', devices: [$this->createDevice(name: $name, model: $model)]);
        $match->setNote($this->token);
        $split->setNote($this->token);
        $this->flush();
        $arguments = ['context' => ['devices.name' => $name, 'note' => $this->token, 'devices.model' => $model]];

        $this->assertPage([$match], $this->readPage(ShipmentExample::class, [], ...$arguments));
        foreach ([[$match, 0], [$split, 1], [$unmarked, 1]] as [$shipment, $errors]) {
            $grid = $this->createGrid(
                ShipmentExample::class,
                'items',
                ...$arguments,
                initialAction: 'view',
                initialParameters: ['id' => $shipment]
            );
            $this->assertCount($errors, $this->renderGrid($grid)->filter('.alert-danger'));
        }
    }

    public function testSubqueryOfRecordWithAssociationAsIdentifier(): void
    {
        self::getContainer()->set(StartsWithCondition::class, new CallbackCondition(
            static function (RecordQueryBuilder $builder, string $path, mixed $value): string {
                $builder
                    ->innerJoin($builder->getRootAliases()[0] . '.shipment', 'own')
                    ->innerJoin('own.devices', 'device')
                    ->setParameter('name', $value);

                return 'device.name = :name';
            }
        ));
        $devices = [$this->createDevice(), $this->createDevice()];
        $match = $this->save(new ShipmentLabelExample($this->createShipment('1', devices: $devices), 'Label'));
        $this->save(new ShipmentLabelExample($this->createShipment('2'), 'Label'));

        $this->assertPage(
            [$match],
            $this->readPage(ShipmentLabelExample::class, ['filter' => ['name' => $devices[0]->name]])
        );
    }

    public function testDirectRestrictionsShareOneJoinAndAddNoSubquery(): void
    {
        self::getContainer()->set(StartsWithCondition::class, new CallbackCondition(
            static function (RecordQueryBuilder $builder, string $path, mixed $value): string {
                $parameter = 'value' . substr(sha1($path), 0, 8);
                $builder->distinct()->setParameter($parameter, $value);

                return $path . ' = :' . $parameter;
            }
        ));
        $warehouse = $this->createWarehouse();
        $shipment = $this->createShipment($this->token, $warehouse);
        $this->createShipment($this->token);
        $this->createShipment('other', $warehouse);
        $state = [
            'filter' => [
                'reference' => $this->token,
                'warehouse' => $warehouse->code,
                'warehouse:name' => $warehouse->name,
            ],
            'search' => ['term' => $this->token],
            'order' => ['warehouse:name' => 'asc'],
        ];

        $sql = $this->buildSql(ShipmentExample::class, $state, context: ['warehouse' => $warehouse]);
        $this->assertSame(1, substr_count($sql, 'SELECT'), $sql);
        $this->assertSame(1, substr_count($sql, 'JOIN'), $sql);
        $this->assertStringNotContainsString('DISTINCT', $sql);
        $this->assertSame($sql, $this->buildSql(ShipmentExample::class, $state, context: ['warehouse' => $warehouse]));
        $this->assertPage([$shipment], $this->readPage(ShipmentExample::class, $state));
    }

    public function testConditionWithOwnJoinDoesNotChangeOtherFilters(): void
    {
        self::getContainer()->set(StartsWithCondition::class, new CallbackCondition(
            static function (RecordQueryBuilder $builder, string $path, mixed $value): string {
                $root = $builder->getRootAliases()[0];
                $builder
                    ->innerJoin($root . '.devices', 'own')
                    ->innerJoin($root . '.warehouse', 'place')
                    ->orWhere($path . ' = :reference')
                    ->setParameter('reference', $value)
                    ->setParameter('unused', 1)
                    ->setMaxResults(1);

                return 'own.name LIKE \'Device%\' OR place.code = :reference';
            }
        ));
        $warehouse = $this->createWarehouse();
        $devices = [$this->createDevice(), $this->createDevice()];
        for ($i = 0; $i < 11; $i++) {
            $this->createShipment($this->token, $warehouse, $devices);
        }
        $this->createShipment($this->token, $warehouse);
        $this->createShipment($this->token, $this->createWarehouse(), $devices);

        [$rows, $count] = $this->readPage(ShipmentExample::class, [
            'filter' => ['reference' => $this->token, 'warehouse' => $warehouse->code],
        ]);

        $this->assertCount(10, $rows);
        $this->assertSame(11, $count);
    }

    public function testJoinForAdditionalFieldDoesNotDropMatchesOfTheField(): void
    {
        self::getContainer()->set(StartsWithCondition::class, new CallbackCondition(
            static function (RecordQueryBuilder $builder, string $path, mixed $value): string {
                $parameter = 'value' . substr(sha1($path), 0, 8);
                $builder->setParameter($parameter, $value);
                if (!str_ends_with($path, '.note')) {
                    $builder->innerJoin($builder->getRootAliases()[0] . '.devices', 'own');
                    $path = 'own.name';
                }

                return $path . ' = :' . $parameter;
            }
        ));
        $device = $this->createDevice();
        $byField = $this->createShipment('1')->setNote($device->name);
        $byDevice = $this->createShipment('2', devices: [$device, $this->createDevice()]);
        $this->flush();

        $this->assertPage(
            [$byField, $byDevice],
            $this->readPage(ShipmentExample::class, ['filter' => ['note' => $device->name]])
        );
    }

    public function testConditionThatReturnsNullRestrictsNothing(): void
    {
        self::getContainer()->set(StartsWithCondition::class, new CallbackCondition(
            static function (RecordQueryBuilder $builder): null {
                $builder->andWhere('1 = :none')->setParameter('none', 0)->groupBy($builder->getRootAliases()[0]);

                return null;
            }
        ));
        $warehouse = $this->createWarehouse();
        $shipment = $this->createShipment($this->token, $warehouse);

        $this->assertPage([$shipment], $this->readPage(
            ShipmentExample::class,
            ['filter' => ['reference' => 'other', 'warehouse' => $warehouse->code]]
        ));
    }

    #[DataProvider('ownJoins')]
    public function testOrderOfSearchServicePrecedesTheOrderOfTheGrid(bool $hasOwnJoin): void
    {
        $entityManager = self::getContainer()->get('doctrine')->getManager();
        $entityManager->getConfiguration()->addCustomNumericFunction('FIELD', FieldFunction::class);
        $containers = [];
        foreach (['a', 'b', 'c', 'd'] as $name) {
            $seal = $this->save(new SealExample(random_bytes(8), 'Seal'));
            $containers[$name] = $this->save(new ContainerExample($name, $seal));
        }
        $expected = [$containers['c'], $containers['a'], $containers['d']];
        self::getContainer()->set(DefaultSearch::class, new CallbackSearch(
            static function (RecordQueryBuilder $builder) use ($expected, $hasOwnJoin): void {
                $root = $builder->getRootAliases()[0];
                $builder
                    ->andWhere($root . '.id IN (:ids)')
                    ->setParameter('ids', array_column($expected, 'id'))
                    ->orderBy(sprintf('FIELD(%s.id, :ids)', $root));
                if ($hasOwnJoin) {
                    $builder->innerJoin($root . '.seal', 'own')->andWhere("own.name = 'Seal'");
                }
            }
        ));
        $this->customize(static fn($definition) => $definition->with(
            search: new Searchable(['name']),
            defaultOrder: ['name' => 'desc']
        ));

        $this->assertPage($expected, $this->readPage(ContainerExample::class, ['search' => ['term' => 'x']]));
    }

    public static function ownJoins(): iterable
    {
        yield 'direct condition' => [false];
        yield 'join of its own' => [true];
    }

    public function testOrderOfSearchServiceCanUseToOnePath(): void
    {
        self::getContainer()->set(DefaultSearch::class, new CallbackSearch(
            static fn(RecordQueryBuilder $builder, string $term) => $builder
                ->andWhere($builder->getRootAliases()[0] . '.note = :note')
                ->setParameter('note', $term)
                ->orderBy($builder->resolvePath('warehouse.name'), 'DESC')
        ));
        foreach (['1' => 'a', '3' => 'b', '2' => 'b'] as $reference => $warehouse) {
            $this->createShipment((string) $reference, $this->createWarehouse($warehouse))->setNote($this->token);
        }
        $this->flush();

        [$rows] = $this->readPage(ShipmentExample::class, ['search' => ['term' => $this->token]]);

        $this->assertSame(['2', '3', '1'], $this->getReferences($rows));
    }

    /**
     * @param Closure(RecordQueryBuilder): void $search
     */
    #[DataProvider('unusableSearches')]
    public function testUnusableChangeOfSearchServiceFails(Closure $search, string $message): void
    {
        self::getContainer()->set(DefaultSearch::class, new CallbackSearch($search));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($message);
        $this->readPage(ShipmentExample::class, ['search' => ['term' => $this->token]], ...[
            'queryExpression' => 'shipmentExample.reference <> :scope',
            'queryParameters' => new ArrayCollection([new Parameter('scope', '')]),
        ]);
    }

    public static function unusableSearches(): iterable
    {
        yield 'grouping without subquery' => [
            static fn(RecordQueryBuilder $builder) => $builder->groupBy($builder->getRootAliases()[0]),
            'groupBy() or having()',
        ];
        yield 'order on own join' => [
            static fn(RecordQueryBuilder $builder) => $builder
                ->innerJoin($builder->getRootAliases()[0] . '.devices', 'own')
                ->orderBy('own.name'),
            'alias "own"',
        ];
        yield 'order on a select' => [
            static fn(RecordQueryBuilder $builder) => $builder
                ->addSelect(sprintf('LENGTH(%s.reference) AS HIDDEN relevance', $builder->getRootAliases()[0]))
                ->orderBy('relevance'),
            'alias "relevance"',
        ];
        yield 'repeated parameter name' => [
            static fn(RecordQueryBuilder $builder) => $builder
                ->andWhere($builder->getRootAliases()[0] . '.reference = :scope')
                ->setParameter('scope', 'x'),
            'parameter "scope"',
        ];
    }

    #[DataProvider('wildcards')]
    public function testTextOfTheUserMatchesLiterally(string $parameter, string $text): void
    {
        $match = $this->createShipment($this->token . $text . 'z');
        $this->createShipment($this->token . 'abcz');
        $term = $this->token . $text;

        $this->assertPage([$match], $this->readPage(ShipmentExample::class, [
            $parameter => $parameter === 'search' ? ['term' => $term] : ['reference' => $term],
        ]));
    }

    public static function wildcards(): iterable
    {
        foreach (['filter', 'search'] as $parameter) {
            yield $parameter . ' %' => [$parameter, '%'];
            yield $parameter . ' _' => [$parameter, '_bc'];
            yield $parameter . ' escape character' => [$parameter, '!%'];
        }
    }

    public function testRecordOutsideTheScopeIsNotFound(): void
    {
        $other = $this->createBasicRecord('other');

        foreach ([$other->getId(), 999999999] as $id) {
            $grid = $this->createGrid(
                Announcement::class,
                'items',
                initialAction: 'view',
                initialParameters: ['id' => $id],
                context: ['description' => $this->token]
            );
            $this->assertSame('Not found', $this->renderGrid($grid)->filter('.alert-danger')->text(''));
        }
    }

    public function testSavedRecordIsShownWhenTheFilterNoLongerMatches(): void
    {
        $record = $this->createBasicRecord($this->token);
        $create = fn() => $this->createGrid(Announcement::class, 'items', context: ['description' => $this->token]);
        $query = ['agId' => 'items', 'agAction' => 'edit', 'agParams' => [
            'id' => (string) $record->getId(),
            'filter' => ['name' => 'Record'],
        ]];

        $this->startRequest($query);
        $form = $this->renderGrid($create())->filter('form[name="form-items"]');
        $values = $form->form(['form-items[name]' => 'Changed'], 'POST')->getPhpValues();
        $this->startRequest($query, $values);
        $location = (string) $create()->getResponse()?->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame(['name' => 'Record'], $query['agParams']['filter']);

        $this->startRequest($query);
        $page = $this->renderGrid($create());
        $this->assertCount(0, $page->filter('.alert-danger'));
        $this->assertStringContainsString('Changed', $page->text());
    }

    public function testMassActionReceivesOnlyAllowedRecordsOfTheScope(): void
    {
        $this->useVoter('record.mark', static fn(Announcement $record): bool => (bool) $record->isEnabled());
        $this->customize(static fn($definition) => $definition->with(
            rowActionPermissions: [new RowActionPermission('record.mark', ['mark'])],
            massActions: [new MassAction('Mark')]
        ));
        $events = [];
        $this->listen(MassEvent::EVENT_NAME, static function (MassEvent $event) use (&$events): void {
            $events[] = [$event->getCode(), $event->getIds()];
        });
        $allowed = $this->createBasicRecord($this->token)->getId();
        $denied = $this->createBasicRecord($this->token, false)->getId();
        $outside = $this->createBasicRecord('other')->getId();
        $create = fn() => $this->createGrid(Announcement::class, 'items', context: ['description' => $this->token]);
        $form = $this->renderGrid($create())->filter('form[name="mass-items"]');
        parse_str((string) parse_url((string) $form->attr('action'), PHP_URL_QUERY), $query);
        $submit = function (array $ids) use ($create, $form, $query) {
            $this->startRequest($query, ['mass-items' => [
                'code' => 'mark',
                'ids' => array_map(strval(...), $ids),
                '_token' => $form->filter('[name$="[_token]"]')->attr('value'),
            ]]);

            return $create();
        };

        $this->assertNotNull($submit([$outside, 999999999, $denied, $allowed, $allowed])->getResponse());
        $this->assertSame([['mark', [$allowed]]], $events);

        $refused = 'The action is not available for any of the selected records.';
        foreach ([[[$denied], $refused], [[999999999], $refused], [[], ''], [['not an id'], '']] as [$ids, $message]) {
            $grid = $submit($ids);
            $this->assertNull($grid->getResponse());
            $error = $this->renderGrid($grid)->filter('.alert-danger');
            $this->assertCount(1, $error);
            $this->assertStringContainsString($message, $error->text());
        }
        $this->assertCount(1, $events);
    }

    #[TestWith(['dayPointType', '2021-03-10', '2021-03-10', '2021-03-11'])]
    #[TestWith(['timePointType', '14:30:00', '14:30:00', '14:30:01'])]
    public function testDatePointsAreFilteredByRange(string $field, string $value, string $last, string $next): void
    {
        $guid = Uuid::v4()->toRfc4122();
        $record = $this->save((new OtherTypesExample())
            ->setEnumType(Color::cases()[0])
            ->setDecimalType('1.00')
            ->setGuidType($guid)
            ->setDatePointType(new DatePoint('2021-03-10 14:30:00'))
            ->setDayPointType(new DatePoint('2021-03-10'))
            ->setTimePointType(new DatePoint('1970-01-01 14:30:00')));

        foreach ([
            [['from' => $value, 'to' => $last], [$record]],
            [['from' => $next, 'to' => ''], []],
        ] as [$range, $expected]) {
            $this->startRequest();
            $this->assertPage($expected, $this->readPage(
                OtherTypesExample::class,
                ['filter' => ['guidType' => $guid, $field => $range]]
            ));
        }
    }

    #[DataProvider('exports')]
    public function testExportedRecordsAndTheirOrder(string $code, array $expected): void
    {
        $exported = $iterated = null;
        $this->listen(ExportEvent::EVENT_NAME, static function (ExportEvent $event) use (&$exported, &$iterated): void {
            $exported = $event->getQueryBuilder()->getQuery()->getResult();
            $iterated = iterator_to_array($event->getQueryBuilder()->getQuery()->toIterable(), false);
        });
        $warehouse = $this->createWarehouse();
        $other = $this->createWarehouse();
        $hidden = $this->createWarehouse('Hidden');
        $devices = [$this->createDevice(), $this->createDevice(warehouse: $warehouse)];
        for ($i = 10; $i < 22; $i++) {
            $this->createShipment('A' . $i, $i % 2 === 0 ? $warehouse : $other, $devices);
        }
        $this->createShipment('A30', $warehouse);
        $this->createShipment('A31', $hidden, $devices);
        $this->createShipment('B10', $warehouse, $devices);
        $create = fn() => $this->createGrid(
            ShipmentExample::class,
            'items',
            queryExpression: 'shipmentExample.warehouse IN (:places)',
            queryParameters: new ArrayCollection([new Parameter('places', [
                $warehouse->code,
                $other->code,
                $hidden->code,
            ])])
        );
        $state = [
            'filter' => ['reference' => 'A', 'devices' => array_map(strval(...), array_column($devices, 'serial'))],
            'search' => ['term' => 'Warehouse ' . $this->token],
            'order' => ['stock' => 'desc', 'reference' => 'desc'],
            'page' => 2,
        ];

        $this->startRequest(['agId' => 'items', 'agAction' => 'grid', 'agParams' => $state]);
        $form = $this->renderGrid($create())->filter('form[name="export-items"]');
        parse_str((string) parse_url((string) $form->attr('action'), PHP_URL_QUERY), $query);
        $this->startRequest($query, ['export-items' => [
            'code' => $code,
            '_token' => $form->filter('[name$="[_token]"]')->attr('value'),
        ]]);
        $grid = $create();

        $this->assertNotNull($grid->getResponse());
        $this->assertContainsOnlyInstancesOf(ShipmentExample::class, $exported);
        $this->assertSame($expected, $this->getReferences($exported));
        $this->assertSame($exported, $iterated);
    }

    public static function exports(): iterable
    {
        yield 'shown records' => [
            'shown',
            ['A20', 'A18', 'A16', 'A14', 'A12', 'A10', 'A21', 'A19', 'A17', 'A15', 'A13', 'A11'],
        ];
        yield 'all records' => [
            'all',
            [
                'A10', 'A11', 'A12', 'A13', 'A14', 'A15', 'A16', 'A17', 'A18', 'A19', 'A20', 'A21', 'A30', 'A31', 'B10',
            ],
        ];
    }

    private function createBasicRecord(string $description, bool $enabled = true): Announcement
    {
        return $this->save(
            (new Announcement())
                ->setName('Record')
                ->setDescription($description)
                ->setEnabled($enabled)
                ->setPublishAt(new DateTimeImmutable('2026-01-01'))
        );
    }

    /**
     * @param Closure(Announcement): bool $rule
     */
    private function useVoter(string $attribute, Closure $rule): void
    {
        $voter = new class ($attribute, $rule) extends Voter {
            public function __construct(private readonly string $supported, private readonly Closure $rule)
            {
            }

            protected function supports(string $attribute, mixed $subject): bool
            {
                return $attribute === $this->supported;
            }

            protected function voteOnAttribute(
                string $attribute,
                mixed $subject,
                TokenInterface $token,
                ?Vote $vote = null
            ): bool {
                return ($this->rule)($subject);
            }
        };
        self::getContainer()->set('security.authorization_checker', new AuthorizationChecker(
            self::getContainer()->get('security.token_storage'),
            new AccessDecisionManager([$voter])
        ));
    }

    /**
     * @param list<ShipmentExample> $shipments
     *
     * @return list<string>
     */
    private function getReferences(array $shipments): array
    {
        return array_map(static fn(ShipmentExample $shipment): string => $shipment->getReference(), $shipments);
    }

    private function createWarehouse(string $name = 'Warehouse'): WarehouseExample
    {
        return $this->save(new WarehouseExample(bin2hex(random_bytes(6)), $name . ' ' . $this->token));
    }

    private function createDevice(
        ?WarehouseExample $warehouse = null,
        ?string $name = null,
        ?string $model = null
    ): DeviceExample {
        $device = new DeviceExample(DeviceSerial::generate(), $name ?? 'Device ' . $this->token);
        $device->warehouse = $warehouse;
        $device->model = $model;

        return $this->save($device);
    }

    /**
     * @param list<DeviceExample> $devices
     */
    private function createShipment(
        string $reference,
        ?WarehouseExample $warehouse = null,
        array $devices = []
    ): ShipmentExample {
        $shipment = (new ShipmentExample())->setReference($reference)->setWarehouse($warehouse);
        array_map($shipment->addDevice(...), $devices);

        return $this->save($shipment);
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    private function save(object $entity): object
    {
        self::getContainer()->get('doctrine')->getManager()->persist($entity);
        $this->flush();

        return $entity;
    }

    private function flush(): void
    {
        self::getContainer()->get('doctrine')->getManager()->flush();
    }

    private function listen(string $event, Closure $listener): void
    {
        self::getContainer()->get('event_dispatcher')->addListener($event, $listener);
    }

    private function customize(Closure $change): void
    {
        $this->listen(CustomizeEvent::EVENT_NAME, static function (CustomizeEvent $event) use ($change): void {
            $event->setGrid($event->getGrid()->with(definition: $change($event->getGrid()->definition)));
        });
    }

    private function customizeFilter(string $name, mixed ...$changes): void
    {
        $this->customize(static fn($definition) => $definition->withField(
            $definition->fields[$name]->with(filter: $definition->fields[$name]->filter->with(...$changes))
        ));
    }

    /**
     * Returns the SQL of the records that a grid selects on all its pages.
     */
    private function buildSql(string $class, array $state, mixed ...$arguments): string
    {
        $grid = $this->createGrid($class, 'items', ...$arguments, initialParameters: $state);

        return self::getContainer()->get(GridQueryFactory::class)
            ->createBuilder($grid->getContext()['grid'])
            ->getQuery()
            ->getSQL();
    }
}
