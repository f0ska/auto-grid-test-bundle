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

use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridTestBundle\Entity\BasicExample;
use F0ska\AutoGridTestBundle\Entity\BlogArticleTagExample;
use F0ska\AutoGridTestBundle\Entity\CategoryExample;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class GridIdTest extends KernelTestCase
{
    use GridFactoryTestTrait;

    public function testExplicitGridIdIsUsedVerbatim(): void
    {
        $this->startRequest();

        $this->assertSame('User_List', $this->createGrid(BasicExample::class, 'User_List')->getId());
    }

    #[DataProvider('invalidGridIdProvider')]
    public function testFactoryRejectsInvalidGridId(string $gridId): void
    {
        $this->startRequest();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('"%s"', $gridId));
        $this->createGrid(BasicExample::class, $gridId);
    }

    #[DataProvider('invalidGridIdProvider')]
    public function testPermissionRejectsInvalidGridId(string $gridId): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('"%s"', $gridId));
        new Permission('grid', gridId: $gridId);
    }

    public static function invalidGridIdProvider(): array
    {
        return [['My Grid'], ['user.list'], ['користувачі'], ["users\n"], ['']];
    }

    public function testGeneratedIdsAreEqualInEveryRequestOfOneKernel(): void
    {
        $this->startRequest();
        $first = $this->createAndDescribeGrids();
        $this->startRequest();
        $second = $this->createAndDescribeGrids();

        $this->assertSame($first, $second);
        $this->assertCount(3, array_unique(array_column($first, 'id')));
        $this->assertSame(['autogrid', 'autogrid2', 'autogrid3'], array_column($first, 'container'));
    }

    public function testGridOfSelfReferencingEntityKeepsItsContainer(): void
    {
        $this->startRequest();

        $crawler = $this->renderGrid($this->createGrid(CategoryExample::class));

        $this->assertCount(1, $crawler->filter('#autogrid'));
    }

    private function createAndDescribeGrids(): array
    {
        $grids = [];
        foreach ([BasicExample::class, BlogArticleTagExample::class, BasicExample::class] as $entityClass) {
            $grid = $this->createGrid($entityClass);
            $grids[] = [
                'id' => $grid->getId(),
                'container' => $this->renderGrid($grid)->filter('body > div')->attr('id'),
            ];
        }

        return $grids;
    }
}
