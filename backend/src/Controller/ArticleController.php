<?php
declare(strict_types=1);
namespace App\Controller;

use App\Repository\ArticleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ArticleController extends AbstractController
{
    #[Route('/article', name: 'app_article')]
    public function index(ArticleRepository $articleRepository): Response
    {
        $articles = $articleRepository->findAll();
        return $this->render('article/index.html.twig', [
            'controller_name' => 'Article List',
            'articles' => $articles
        ]);
    }

    /**
     * Shows the name of one article, found by its article number.
     *
     * Returns "Article not found" as plain text instead of a 404 page.
     */
    #[Route('/article/show/{articleNumber}', name: 'app_article_show')]
    public function show(string $articleNumber, ArticleRepository $articleRepository): Response
    {
        $article = $articleRepository->findOneByArticleNumber($articleNumber);
        return new Response($article?->getName() ?? 'Article not found');
    }
}
