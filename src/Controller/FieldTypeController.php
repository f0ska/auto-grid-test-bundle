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

use F0ska\AutoGridBundle\Factory\AutoGridFactory;
use F0ska\AutoGridTestBundle\Entity\ArrayObjectTypesExample;
use F0ska\AutoGridTestBundle\Entity\DateTimeTypesExample;
use F0ska\AutoGridTestBundle\Entity\MainTypesExample;
use F0ska\AutoGridTestBundle\Entity\OtherTypesExample;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class FieldTypeController extends AbstractController
{
    #[Route('/field-types', name: 'auto_grid_test_field_types')]
    public function index(AutoGridFactory $factory): Response
    {
        $main = $factory->create(MainTypesExample::class);
        $dates = $factory->create(DateTimeTypesExample::class);
        $other = $factory->create(OtherTypesExample::class);
        $arrays = $factory->create(ArrayObjectTypesExample::class);

        return $main->getResponse()
            ?? $dates->getResponse()
            ?? $other->getResponse()
            ?? $arrays->getResponse()
            ?? $this->render('@F0skaAutoGridTest/field_types/index.html.twig', [
                'grids' => [$main, $dates, $other, $arrays],
            ]);
    }
}
