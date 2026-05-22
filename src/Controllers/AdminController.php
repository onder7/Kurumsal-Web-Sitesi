<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Exception\HttpNotFoundException;
use App\Repositories\AdminRepository;
use App\Repositories\SettingRepository;
use App\Repositories\ContactRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\ProductRepository;
use App\Repositories\BlogRepository;

class AdminController
{
    private Twig $view;
    private AdminRepository $admin;
    private SettingRepository $settings;
    private ContactRepository $contacts;
    private ServiceRepository $services;
    private ProductRepository $products;
    private BlogRepository $blogs;

    public function __construct(
        Twig $view,
        AdminRepository $admin,
        SettingRepository $settings,
        ContactRepository $contacts,
        ServiceRepository $services,
        ProductRepository $products,
        BlogRepository $blogs
    ) {
        $this->view = $view;
        $this->admin = $admin;
        $this->settings = $settings;
        $this->contacts = $contacts;
        $this->services = $services;
        $this->products = $products;
        $this->blogs = $blogs;
    }

    // --- Authentication ---

    public function loginForm(Request $request, Response $response): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['admin_id'])) {
            return $response->withHeader('Location', '/admin')->withStatus(302);
        }
        return $this->view->render($response, 'admin/login.twig');
    }

    public function login(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');

        $user = $this->admin->findByUsername($username);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email'] = $user['email'];

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Hoş geldiniz! Başarıyla giriş yapıldı.'
            ];

            return $response->withHeader('Location', '/admin')->withStatus(302);
        }

        $_SESSION['flash'] = [
            'type' => 'danger',
            'message' => 'Kullanıcı adı veya şifre hatalı!'
        ];

        return $response->withHeader('Location', '/admin/login')->withStatus(302);
    }

    public function logout(Request $request, Response $response): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_destroy();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Başarıyla çıkış yapıldı.'
        ];

        return $response->withHeader('Location', '/admin/login')->withStatus(302);
    }

    // --- Dashboard ---

    public function dashboard(Request $request, Response $response): Response
    {
        $messages = $this->contacts->getAll();
        $unreadCount = $this->contacts->getUnreadCount();
        $blogCount = count($this->blogs->getAll());
        $serviceCount = count($this->services->getAll());
        $productCount = count($this->products->getAll());

        return $this->view->render($response, 'admin/dashboard.twig', [
            'messages' => array_slice($messages, 0, 5),
            'unread_count' => $unreadCount,
            'blog_count' => $blogCount,
            'service_count' => $serviceCount,
            'product_count' => $productCount
        ]);
    }

    // --- Settings Management ---

    public function settingsForm(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings.twig');
    }

    public function settingsSave(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        
        // Update general settings
        foreach ($data['settings'] ?? [] as $key => $value) {
            $this->settings->set($key, trim($value));
        }

        // Ensure content block flags are saved even if unchecked (checkboxes don't submit when unchecked)
        $contentKeys = ['show_hero','hero_title','hero_subtitle','show_features','show_about','show_gallery','show_choose','show_counter'];
        foreach ($contentKeys as $ck) {
            if (!array_key_exists($ck, $data['settings'] ?? [])) {
                // For flag keys, save '0'; for text keys, leave as null
                if (strpos($ck, 'show_') === 0) {
                    $this->settings->set($ck, '0');
                }
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Update admin credentials if requested
        $adminEmail = trim($data['admin_email'] ?? '');
        $adminPassword = trim($data['admin_password'] ?? '');
        $adminId = $_SESSION['admin_id'];

        if (!empty($adminEmail)) {
            $this->admin->updateEmail($adminId, $adminEmail);
            $_SESSION['admin_email'] = $adminEmail;
        }

        if (!empty($adminPassword)) {
            if (strlen($adminPassword) >= 6) {
                $this->admin->updatePassword($adminId, $adminPassword);
            } else {
                $_SESSION['flash'] = [
                    'type' => 'warning',
                    'message' => 'Ayarlar güncellendi ancak yeni şifre en az 6 karakter olmalıdır.'
                ];
                return $response->withHeader('Location', '/admin/settings')->withStatus(302);
            }
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Tüm ayarlar başarıyla kaydedildi.'
        ];

        return $response->withHeader('Location', '/admin/settings')->withStatus(302);
    }

    // --- Messages Management ---

    public function messagesList(Request $request, Response $response): Response
    {
        $messages = $this->contacts->getAll();
        return $this->view->render($response, 'admin/messages.twig', [
            'messages' => $messages
        ]);
    }

    public function messageMarkRead(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $this->contacts->markAsRead($id);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Mesaj okundu olarak işaretlendi.'
        ];

        return $response->withHeader('Location', '/admin/messages')->withStatus(302);
    }

    public function messageDelete(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $this->contacts->delete($id);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Mesaj başarıyla silindi.'
        ];

        return $response->withHeader('Location', '/admin/messages')->withStatus(302);
    }

    // --- Services Management ---

    public function servicesList(Request $request, Response $response): Response
    {
        $services = $this->services->getAll();
        return $this->view->render($response, 'admin/services.twig', [
            'services' => $services
        ]);
    }

    public function serviceCreateForm(Request $request, Response $response): Response
    {
        $categories = $this->services->getCategories();
        return $this->view->render($response, 'admin/service_form.twig', [
            'categories' => $categories,
            'action_title' => 'Yeni Hizmet Ekle'
        ]);
    }

    public function serviceSave(Request $request, Response $response, array $args): Response
    {
        $id = isset($args['id']) ? (int)$args['id'] : null;
        $data = $request->getParsedBody();

        $title = trim($data['title'] ?? '');
        $slug = trim($data['slug'] ?? '');
        if (empty($slug)) {
            $slug = $this->slugify($title);
        }
        
        $data['slug'] = $slug;
        $data['title'] = $title;
        $data['category_id'] = (int)$data['category_id'] ?: null;
        $data['is_featured'] = isset($data['is_featured']);
        $data['is_active'] = isset($data['is_active']);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($id) {
            $this->services->update($id, $data);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Hizmet başarıyla güncellendi.'];
        } else {
            $this->services->create($data);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Hizmet başarıyla eklendi.'];
        }

        return $response->withHeader('Location', '/admin/services')->withStatus(302);
    }

    public function serviceEditForm(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $service = $this->services->getById($id);

        if (!$service) {
            throw new HttpNotFoundException($request, "Hizmet bulunamadı.");
        }

        $categories = $this->services->getCategories();

        return $this->view->render($response, 'admin/service_form.twig', [
            'service' => $service,
            'categories' => $categories,
            'action_title' => 'Hizmeti Düzenle'
        ]);
    }

    public function serviceDelete(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $this->services->delete($id);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Hizmet başarıyla silindi.'];

        return $response->withHeader('Location', '/admin/services')->withStatus(302);
    }

    // --- Products Management ---

    public function productsList(Request $request, Response $response): Response
    {
        $products = $this->products->getAll();
        return $this->view->render($response, 'admin/products.twig', [
            'products' => $products
        ]);
    }

    public function productCreateForm(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/product_form.twig', [
            'action_title' => 'Yeni Ürün/Çözüm Ekle'
        ]);
    }

    public function productSave(Request $request, Response $response, array $args): Response
    {
        $id = isset($args['id']) ? (int)$args['id'] : null;
        $data = $request->getParsedBody();

        $name = trim($data['name'] ?? '');
        $slug = trim($data['slug'] ?? '');
        if (empty($slug)) {
            $slug = $this->slugify($name);
        }

        $data['slug'] = $slug;
        $data['name'] = $name;
        $data['is_active'] = isset($data['is_active']);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($id) {
            $this->products->update($id, $data);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ürün/Çözüm başarıyla güncellendi.'];
        } else {
            $this->products->create($data);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ürün/Çözüm başarıyla eklendi.'];
        }

        return $response->withHeader('Location', '/admin/products')->withStatus(302);
    }

    public function productEditForm(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $product = $this->products->getById($id);

        if (!$product) {
            throw new HttpNotFoundException($request, "Ürün/Çözüm bulunamadı.");
        }

        return $this->view->render($response, 'admin/product_form.twig', [
            'product' => $product,
            'action_title' => 'Ürünü/Çözümü Düzenle'
        ]);
    }

    public function productDelete(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $this->products->delete($id);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ürün/Çözüm başarıyla silindi.'];

        return $response->withHeader('Location', '/admin/products')->withStatus(302);
    }

    // --- Blogs Management ---

    public function blogsList(Request $request, Response $response): Response
    {
        $blogs = $this->blogs->getAll();
        return $this->view->render($response, 'admin/blogs.twig', [
            'blogs' => $blogs
        ]);
    }

    public function blogCreateForm(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/blog_form.twig', [
            'action_title' => 'Yeni Blog Yazısı Ekle'
        ]);
    }

    public function blogSave(Request $request, Response $response, array $args): Response
    {
        $id = isset($args['id']) ? (int)$args['id'] : null;
        $data = $request->getParsedBody();

        $title = trim($data['title'] ?? '');
        $slug = trim($data['slug'] ?? '');
        if (empty($slug)) {
            $slug = $this->slugify($title);
        }

        $data['slug'] = $slug;
        $data['title'] = $title;
        $data['is_active'] = isset($data['is_active']);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($id) {
            $this->blogs->update($id, $data);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Blog yazısı başarıyla güncellendi.'];
        } else {
            $this->blogs->create($data);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Blog yazısı başarıyla eklendi.'];
        }

        return $response->withHeader('Location', '/admin/blogs')->withStatus(302);
    }

    public function blogEditForm(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $blog = $this->blogs->getById($id);

        if (!$blog) {
            throw new HttpNotFoundException($request, "Blog yazısı bulunamadı.");
        }

        return $this->view->render($response, 'admin/blog_form.twig', [
            'blog' => $blog,
            'action_title' => 'Blog Yazısını Düzenle'
        ]);
    }

    public function blogDelete(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $this->blogs->delete($id);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Blog yazısı başarıyla silindi.'];

        return $response->withHeader('Location', '/admin/blogs')->withStatus(302);
    }

    // --- Helpers ---

    private function slugify(string $text): string
    {
        $find = ['Ç', 'Ş', 'Ğ', 'Ü', 'İ', 'Ö', 'ç', 'ş', 'ğ', 'ü', 'ı', 'ö'];
        $replace = ['c', 's', 'g', 'u', 'i', 'o', 'c', 's', 'g', 'u', 'i', 'o'];
        $text = str_replace($find, $replace, $text);
        
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        
        if (empty($text)) {
            return 'n-a';
        }
        return $text;
    }
}
