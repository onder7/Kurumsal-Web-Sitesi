<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Exception\HttpNotFoundException;
use App\Repositories\ProductRepository;

class ProductController
{
    private Twig $view;
    private ProductRepository $products;

    public function __construct(Twig $view, ProductRepository $products)
    {
        $this->view = $view;
        $this->products = $products;
    }

    public function index(Request $request, Response $response): Response
    {
        $queryParams = $request->getQueryParams();
        $selectedBrand = $queryParams['marka'] ?? null;

        $allProducts = $this->products->getAllActive();
        $brands = $this->products->getBrands();

        $filteredProducts = [];
        if ($selectedBrand) {
            foreach ($allProducts as $prd) {
                if (strcasecmp($prd['brand'], $selectedBrand) === 0) {
                    $filteredProducts[] = $prd;
                }
            }
        } else {
            $filteredProducts = $allProducts;
        }

        return $this->view->render($response, 'products.twig', [
            'products' => $filteredProducts,
            'brands' => $brands,
            'selected_brand' => $selectedBrand
        ]);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $product = $this->products->getBySlug($args['slug']);
        if (!$product) {
            throw new HttpNotFoundException($request, 'Ürün bulunamadı.');
        }

        $related = $this->products->getRelated($product['id'], $product['brand'] ?: null);

        return $this->view->render($response, 'product_detail.twig', [
            'product' => $product,
            'related' => $related,
        ]);
    }
}
