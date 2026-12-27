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
use F0ska\AutoGridTestBundle\Entity\Employee;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EmployeeController extends AbstractController
{
    /**
     * EmployeeDirectoryVoter reads the parameter "viewer".
     */
    #[Route('/employees/{viewer<employee|hr>}', name: 'auto_grid_test_employees', defaults: ['viewer' => 'employee'])]
    public function index(AutoGridFactory $factory, string $viewer): Response
    {
        $grid = $factory->create(Employee::class);

        return $grid->getResponse() ?? $this->render('@F0skaAutoGridTest/employees/index.html.twig', [
            'grid' => $grid,
            'viewer' => $viewer,
        ]);
    }
}
