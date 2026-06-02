<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Exception\HttpNotFoundException;
use App\Repositories\BlogRepository;

class BlogController
{
    private Twig $view;
    private BlogRepository $blogs;

    public function __construct(Twig $view, BlogRepository $blogs)
    {
        $this->view = $view;
        $this->blogs = $blogs;
    }

    public function index(Request $request, Response $response): Response
    {
        $queryParams = $request->getQueryParams();
        $page = isset($queryParams['page']) ? (int)$queryParams['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }

        $pagination = $this->blogs->getPaginated($page, 6);
        $recentBlogs = $this->blogs->getRecent(3);

        return $this->view->render($response, 'blog.twig', [
            'blogs' => $pagination['items'],
            'total' => $pagination['total'],
            'current_page' => $pagination['current_page'],
            'per_page' => $pagination['per_page'],
            'last_page' => $pagination['last_page'],
            'recent_blogs' => $recentBlogs
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $slug = $args['slug'];
        $post = $this->blogs->getBySlug($slug);

        if (!$post) {
            throw new HttpNotFoundException($request, "Aradığınız blog yazısı bulunamadı.");
        }

        // Increment view count
        $this->blogs->incrementViews($post['id']);
        
        // Refresh post to show updated view count
        $post = $this->blogs->getBySlug($slug);

        $recentBlogs = $this->blogs->getRecent(3);

        return $this->view->render($response, 'blog_detail.twig', [
            'post' => $post,
            'recent_blogs' => $recentBlogs
        ]);
    }
}
