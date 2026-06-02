<?php
use Slim\Factory\AppFactory;
use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;
use App\Middleware\SettingsMiddleware;
use App\Middleware\AuthMiddleware;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\ServiceController;
use App\Controllers\ProductController;
use App\Controllers\BlogController;
use App\Controllers\ContactController;
use App\Controllers\AdminController;

require_once __DIR__ . '/../vendor/autoload.php';

// 1. Resolve PHP-DI Container
$container = require __DIR__ . '/container.php';
AppFactory::setContainer($container);

// 2. Create the Slim App instance
$app = AppFactory::create();

// If the app is served from a subdirectory, set the base path so routes match.
if (isset($_SERVER['SCRIPT_NAME'])) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $scriptDir = rtrim(str_replace('\\', '', dirname($scriptName)), '/');
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';

    // If index.php lives under /public but requests do not include /public in the URL,
    // do not set the base path (we're serving public/ via DocumentRoot or rewrite).
    if ($scriptDir !== '' && strpos($scriptDir, '/public') !== false && strpos($requestUri, '/public') === false) {
        // skip setting base path
    } else {
        if ($scriptDir !== '') {
            $app->setBasePath($scriptDir);
        }
    }
}

// 3. Add Routing Middleware
$app->addRoutingMiddleware();

// 4. Register Twig Middleware from DI container
$app->add(TwigMiddleware::createFromContainer($app, Twig::class));

// 5. Register SettingsMiddleware globally
$app->add(SettingsMiddleware::class);

// 6. Register Error Middleware (Set true, true, true for development debugging)
$app->addErrorMiddleware(true, true, true);

// 7. Start Session globally
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Front-end Routes ---
$app->get('/', [HomeController::class, 'index']);
$app->get('/kurumsal/{slug}', [PageController::class, 'show']);
$app->get('/hizmetler', [ServiceController::class, 'index']);
$app->get('/hizmetler/{slug}', [ServiceController::class, 'show']);
$app->get('/urunler', [ProductController::class, 'index']);
$app->get('/urunler/{slug}', [ProductController::class, 'show']);
$app->get('/blog', [BlogController::class, 'index']);
$app->get('/blog/{slug}', [BlogController::class, 'show']);
$app->get('/iletisim', [ContactController::class, 'index']);
$app->post('/iletisim', [ContactController::class, 'submit']);
$app->post('/bulten/abone', [ContactController::class, 'subscribe']);

// --- Admin Authentication Routes ---
$app->get('/admin/login', [AdminController::class, 'loginForm']);
$app->post('/admin/login', [AdminController::class, 'login']);
$app->get('/admin/logout', [AdminController::class, 'logout']);

// --- Admin Protected Route Group ---
$app->group('/admin', function ($group) {
    $group->get('', [AdminController::class, 'dashboard']);
    $group->get('/settings', [AdminController::class, 'settingsForm']);
    $group->post('/settings', [AdminController::class, 'settingsSave']);
    $group->get('/homepage', [AdminController::class, 'homepageForm']);
    $group->post('/homepage', [AdminController::class, 'homepageSave']);
    $group->get('/menu', [AdminController::class, 'menuForm']);
    $group->post('/menu', [AdminController::class, 'menuSave']);

    // Pages CRUD
    $group->get('/pages', [AdminController::class, 'pagesList']);
    $group->get('/pages/{id}/edit', [AdminController::class, 'pageEditForm']);
    $group->post('/pages/{id}/edit', [AdminController::class, 'pageSave']);
    
    // Messages management
    $group->get('/messages', [AdminController::class, 'messagesList']);
    $group->get('/messages/{id}/read', [AdminController::class, 'messageMarkRead']);
    $group->get('/messages/{id}/delete', [AdminController::class, 'messageDelete']);

    // Services CRUD
    $group->get('/services', [AdminController::class, 'servicesList']);
    $group->get('/services/create', [AdminController::class, 'serviceCreateForm']);
    $group->post('/services/create', [AdminController::class, 'serviceSave']);
    $group->get('/services/{id}/edit', [AdminController::class, 'serviceEditForm']);
    $group->post('/services/{id}/edit', [AdminController::class, 'serviceSave']);
    $group->get('/services/{id}/delete', [AdminController::class, 'serviceDelete']);

    // Service Categories CRUD
    $group->get('/service-categories', [AdminController::class, 'serviceCategoriesList']);
    $group->post('/service-categories/create', [AdminController::class, 'serviceCategoryCreate']);
    $group->get('/service-categories/{id}/edit', [AdminController::class, 'serviceCategoryEditForm']);
    $group->post('/service-categories/{id}/edit', [AdminController::class, 'serviceCategoryUpdate']);
    $group->get('/service-categories/{id}/delete', [AdminController::class, 'serviceCategoryDelete']);

    // Products CRUD
    $group->get('/products', [AdminController::class, 'productsList']);
    $group->get('/products/create', [AdminController::class, 'productCreateForm']);
    $group->post('/products/create', [AdminController::class, 'productSave']);
    $group->get('/products/{id}/edit', [AdminController::class, 'productEditForm']);
    $group->post('/products/{id}/edit', [AdminController::class, 'productSave']);
    $group->get('/products/{id}/delete', [AdminController::class, 'productDelete']);

    // Blog CRUD
    $group->get('/blogs', [AdminController::class, 'blogsList']);
    $group->get('/blogs/create', [AdminController::class, 'blogCreateForm']);
    $group->post('/blogs/create', [AdminController::class, 'blogSave']);
    $group->get('/blogs/{id}/edit', [AdminController::class, 'blogEditForm']);
    $group->post('/blogs/{id}/edit', [AdminController::class, 'blogSave']);
    $group->get('/blogs/{id}/delete', [AdminController::class, 'blogDelete']);

    // Newsletter
    $group->get('/newsletter', [AdminController::class, 'newsletterList']);
    $group->get('/newsletter/export', [AdminController::class, 'newsletterExport']);
    $group->get('/newsletter/compose', [AdminController::class, 'newsletterComposeForm']);
    $group->post('/newsletter/compose', [AdminController::class, 'newsletterSaveDraft']);
    $group->get('/newsletter/compose/{id}', [AdminController::class, 'newsletterComposeForm']);
    $group->post('/newsletter/compose/{id}', [AdminController::class, 'newsletterSaveDraft']);
    $group->get('/newsletter/{id}/send', [AdminController::class, 'newsletterSend']);
    $group->get('/newsletter/{id}/toggle', [AdminController::class, 'newsletterToggle']);
    $group->get('/newsletter/{id}/delete', [AdminController::class, 'newsletterDelete']);
    $group->get('/newsletter/{id}/delete-campaign', [AdminController::class, 'newsletterDeleteCampaign']);

    // Testimonials CRUD
    $group->get('/testimonials', [AdminController::class, 'testimonialsList']);
    $group->get('/testimonials/create', [AdminController::class, 'testimonialCreateForm']);
    $group->post('/testimonials/create', [AdminController::class, 'testimonialSave']);
    $group->get('/testimonials/{id}/edit', [AdminController::class, 'testimonialEditForm']);
    $group->post('/testimonials/{id}/edit', [AdminController::class, 'testimonialSave']);
    $group->get('/testimonials/{id}/delete', [AdminController::class, 'testimonialDelete']);
})->add(AuthMiddleware::class);

return $app;
