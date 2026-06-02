<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use App\Repositories\ServiceRepository;
use App\Repositories\ReferenceRepository;
use App\Repositories\BlogRepository;
use App\Repositories\TestimonialRepository;

class HomeController
{
    private Twig $view;
    private ServiceRepository $services;
    private ReferenceRepository $references;
    private BlogRepository $blogs;
    private TestimonialRepository $testimonials;

    public function __construct(
        Twig $view,
        ServiceRepository $services,
        ReferenceRepository $references,
        BlogRepository $blogs,
        TestimonialRepository $testimonials
    ) {
        $this->view = $view;
        $this->services = $services;
        $this->references = $references;
        $this->blogs = $blogs;
        $this->testimonials = $testimonials;
    }

    public function index(Request $request, Response $response): Response
    {
        $featuredServices = $this->services->getFeatured();
        $partners = $this->references->getActiveByType('partner');
        $references = $this->references->getActiveByType('reference');
        $recentBlogs = $this->blogs->getRecent(3);
        $testimonials = $this->testimonials->getActive();

        return $this->view->render($response, 'home.twig', [
            'featured_services' => $featuredServices,
            'partners' => $partners,
            'references' => $references,
            'recent_blogs' => $recentBlogs,
            'testimonials' => $testimonials,
        ]);
    }
}
