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
use F0ska\AutoGridBundle\Grid\AutoGrid;
use F0ska\AutoGridBundle\Grid\GridMode;
use F0ska\AutoGridTestBundle\Entity\BlogArticle;
use F0ska\AutoGridTestBundle\Entity\BlogAuthor;
use F0ska\AutoGridTestBundle\Entity\BlogComment;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class BlogController extends AbstractController
{
    #[Route('/blog', name: 'auto_grid_test_blog')]
    public function index(AutoGridFactory $factory): Response
    {
        $articles = $factory->create(BlogArticle::class, gridId: 'articles');
        $authors = $factory->create(BlogAuthor::class, gridId: 'authors');

        return $articles->getResponse()
            ?? $authors->getResponse()
            ?? $this->render('@F0skaAutoGridTest/blog/index.html.twig', [
                'articles' => $articles,
                'authors' => $authors,
            ]);
    }

    #[Route('/blog/authors/{id:author}', name: 'auto_grid_test_blog_author')]
    public function author(BlogAuthor $author, AutoGridFactory $factory): Response
    {
        $grid = $factory->create(
            BlogAuthor::class,
            gridId: 'author-profile',
            initialAction: 'view',
            initialParameters: ['id' => $author->getId()],
            mode: GridMode::Embedded
        );

        return $this->showProfile($author, 'profile', $grid);
    }

    #[Route('/blog/authors/{id:author}/articles', name: 'auto_grid_test_blog_author_articles')]
    public function authorArticles(BlogAuthor $author, AutoGridFactory $factory): Response
    {
        $grid = $factory->create(
            BlogArticle::class,
            gridId: 'author-articles',
            mode: GridMode::Embedded,
            context: ['author' => $author]
        );

        return $this->showProfile($author, 'articles', $grid);
    }

    #[Route('/blog/authors/{id:author}/comments', name: 'auto_grid_test_blog_author_comments')]
    public function authorComments(BlogAuthor $author, AutoGridFactory $factory): Response
    {
        $grid = $factory->create(
            BlogComment::class,
            gridId: 'author-comments',
            mode: GridMode::Embedded,
            context: ['author' => $author]
        );

        return $this->showProfile($author, 'comments', $grid);
    }

    private function showProfile(BlogAuthor $author, string $tab, AutoGrid $grid): Response
    {
        return $grid->getResponse() ?? $this->render('@F0skaAutoGridTest/blog/author.html.twig', [
            'author' => $author,
            'tab' => $tab,
            'grid' => $grid,
        ]);
    }
}
