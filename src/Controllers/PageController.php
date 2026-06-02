<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Exception\HttpNotFoundException;
use App\Repositories\PageRepository;

class PageController
{
    private Twig $view;
    private PageRepository $pages;

    public function __construct(Twig $view, PageRepository $pages)
    {
        $this->view = $view;
        $this->pages = $pages;
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $slug = $args['slug'];
        $page = $this->pages->getBySlug($slug);

        if (!$page) {
            throw new HttpNotFoundException($request, "Aradığınız kurumsal sayfa bulunamadı.");
        }

        return $this->view->render($response, 'page.twig', [
            'page' => $page
        ]);
    }
}
