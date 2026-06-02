<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Exception\HttpNotFoundException;
use App\Repositories\ServiceRepository;

class ServiceController
{
    private Twig $view;
    private ServiceRepository $services;

    public function __construct(Twig $view, ServiceRepository $services)
    {
        $this->view = $view;
        $this->services = $services;
    }

    public function index(Request $request, Response $response): Response
    {
        $categories = $this->services->getCategories();
        $services = $this->services->getAllActive();

        // Group services by category_id
        $groupedServices = [];
        foreach ($services as $srv) {
            $groupedServices[$srv['category_id']][] = $srv;
        }

        return $this->view->render($response, 'services.twig', [
            'categories' => $categories,
            'grouped_services' => $groupedServices
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $slug = $args['slug'];
        $service = $this->services->getBySlug($slug);

        if (!$service) {
            throw new HttpNotFoundException($request, "Aradığınız hizmet bulunamadı.");
        }

        // Get other services for side menu
        $otherServices = $this->services->getAllActive();

        return $this->view->render($response, 'service_detail.twig', [
            'service' => $service,
            'other_services' => $otherServices
        ]);
    }
}
