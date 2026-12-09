<?php
declare(strict_types=1);
namespace App\Controller;

use App\Repository\ArticleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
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
     * Shows single article details, found by its article number.
     *
     * @throws NotFoundHttpException if no article has this article number
     */
    #[Route('/article/show/{articleNumber}', name: 'app_article_show')]
    public function show(string $articleNumber, ArticleRepository $articleRepository): Response
    {
        $article = $articleRepository->findOneByArticleNumber($articleNumber);
        if ($article === null) {
            throw $this->createNotFoundException('Article not found');
        }
        return $this->render('article/show.html.twig', [
            'controller_name' => 'Single Article',
            'article' => $article
        ]);
    }
}
