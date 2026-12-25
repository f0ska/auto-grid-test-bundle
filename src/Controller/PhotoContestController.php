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
use F0ska\AutoGridTestBundle\Entity\ContestPhoto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PhotoContestController extends AbstractController
{
    #[Route('/photo-contest', name: 'auto_grid_test_photo_contest')]
    public function moderation(AutoGridFactory $factory): Response
    {
        $grid = $factory->create(
            ContestPhoto::class,
            gridId: 'moderation',
            initialParameters: ['filter' => ['status' => ContestPhoto::PENDING]]
        );

        return $grid->getResponse()
            ?? $this->render('@F0skaAutoGridTest/photo_contest/moderation.html.twig', ['grid' => $grid]);
    }

    #[Route('/photo-contest/submission', name: 'auto_grid_test_photo_contest_submission')]
    public function submission(AutoGridFactory $factory): Response
    {
        $grid = $factory->create(ContestPhoto::class, gridId: 'submission', initialAction: 'create');

        return $grid->getResponse()
            ?? $this->render('@F0skaAutoGridTest/photo_contest/submission.html.twig', ['grid' => $grid]);
    }

    #[Route('/photo-contest/photos/{id:entry}.jpg', name: 'auto_grid_test_photo_contest_photo')]
    public function photo(ContestPhoto $entry): Response
    {
        return new Response($entry->getPhoto(), headers: ['Content-Type' => 'image/jpeg']);
    }
}
