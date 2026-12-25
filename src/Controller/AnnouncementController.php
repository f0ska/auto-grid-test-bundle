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
use F0ska\AutoGridTestBundle\Entity\Announcement;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AnnouncementController extends AbstractController
{
    #[Route('/', name: 'auto_grid_test_announcements')]
    public function index(AutoGridFactory $factory): Response
    {
        $grid = $factory->create(Announcement::class);

        return $grid->getResponse() ?? $this->render('@F0skaAutoGridTest/announcements/index.html.twig', ['grid' => $grid]);
    }
}
