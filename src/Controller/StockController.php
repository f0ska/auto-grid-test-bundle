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

namespace F0ska\AutoGridTestBundle\Controller;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;
use F0ska\AutoGridBundle\Factory\AutoGridFactory;
use F0ska\AutoGridTestBundle\Entity\StockItem;
use F0ska\AutoGridTestBundle\Enum\StockPreset;
use F0ska\AutoGridTestBundle\Enum\Warehouse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StockController extends AbstractController
{
    #[Route('/stock/{warehouse}/{preset}', name: 'auto_grid_test_stock')]
    public function index(
        AutoGridFactory $factory,
        Warehouse $warehouse = Warehouse::Berlin,
        StockPreset $preset = StockPreset::Overview
    ): Response {
        $grid = $factory->create(
            StockItem::class,
            gridId: 'stock',
            queryExpression: 'stockItem.warehouse = :warehouse',
            queryParameters: new ArrayCollection([new Parameter('warehouse', $warehouse)]),
            customization: ['warehouse' => $warehouse, 'preset' => $preset]
        );

        return $grid->getResponse() ?? $this->render('@F0skaAutoGridTest/stock/index.html.twig', [
            'grid' => $grid,
            'warehouse' => $warehouse,
            'preset' => $preset,
        ]);
    }
}
