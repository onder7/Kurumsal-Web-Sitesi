<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Exception\HttpNotFoundException;
use App\Repositories\AdminRepository;
use App\Repositories\SettingRepository;
use App\Repositories\PageRepository;
use App\Repositories\ContactRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\ProductRepository;
use App\Repositories\BlogRepository;
use App\Repositories\TestimonialRepository;
use App\Repositories\NewsletterRepository;

class AdminController
{
    private Twig $view;
    private AdminRepository $admin;
    private SettingRepository $settings;
    private PageRepository $pages;
    private ContactRepository $contacts;
    private ServiceRepository $services;
    private ProductRepository $products;
    private BlogRepository $blogs;
    private TestimonialRepository $testimonials;
    private NewsletterRepository $newsletter;

    public function __construct(
        Twig $view,
        AdminRepository $admin,
        SettingRepository $settings,
        PageRepository $pages,
        ContactRepository $contacts,
        ServiceRepository $services,
        ProductRepository $products,
        BlogRepository $blogs,
        TestimonialRepository $testimonials,
        NewsletterRepository $newsletter
    ) {
        $this->view = $view;
        $this->admin = $admin;
        $this->settings = $settings;
        $this->pages = $pages;
        $this->contacts = $contacts;
        $this->services = $services;
        $this->products = $products;
        $this->blogs = $blogs;
        $this->testimonials = $testimonials;
        $this->newsletter = $newsletter;
    }

    // --- Authentication ---

    /** Maksimum başarısız giriş denemesi */
    private const MAX_LOGIN_ATTEMPTS = 5;
    /** Kilitleme süresi: 15 dakika */
    private const LOCKOUT_SECONDS = 900;

    public function loginForm(Request $request, Response $response): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['admin_id'])) {
            return $response->withHeader('Location', '/admin')->withStatus(302);
        }

        // CSRF token üret
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        // Matematik CAPTCHA üret
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $_SESSION['captcha_answer'] = $a + $b;

        return $this->view->render($response, 'admin/login.twig', [
            'csrf_token'   => $_SESSION['csrf_token'],
            'captcha_a'    => $a,
            'captcha_b'    => $b,
            'locked_until' => $_SESSION['login_lockout_until'] ?? 0,
        ]);
    }

    public function login(Request $request, Response $response): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $data     = $request->getParsedBody();
        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');

        // ── 1. CSRF kontrolü ──────────────────────────────
        $csrfToken = $data['_csrf'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.'];
            return $response->withHeader('Location', '/admin/login')->withStatus(302);
        }
        unset($_SESSION['csrf_token']); // tek kullanımlık

        // ── 2. Brute-force kilidi kontrolü ────────────────
        $lockUntil = $_SESSION['login_lockout_until'] ?? 0;
        if ($lockUntil > time()) {
            $remaining = ceil(($lockUntil - time()) / 60);
            $_SESSION['flash'] = ['type' => 'danger', 'message' => "Çok fazla hatalı deneme. {$remaining} dakika sonra tekrar deneyin."];
            return $response->withHeader('Location', '/admin/login')->withStatus(302);
        }

        // ── 3. Matematik CAPTCHA kontrolü ─────────────────
        $captchaInput  = (int) ($data['captcha'] ?? -1);
        $captchaAnswer = (int) ($_SESSION['captcha_answer'] ?? -999);
        unset($_SESSION['captcha_answer']);
        if ($captchaInput !== $captchaAnswer) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Güvenlik sorusunu yanlış yanıtladınız.'];
            return $response->withHeader('Location', '/admin/login')->withStatus(302);
        }

        // ── 4. Kimlik doğrulama ────────────────────────────
        $user = $this->admin->findByUsername($username);

        if ($user && password_verify($password, $user['password_hash'])) {
            // Başarılı giriş — sayaçları sıfırla, session yenile
            unset($_SESSION['login_attempts'], $_SESSION['login_lockout_until']);
            session_regenerate_id(true);

            $_SESSION['admin_id']       = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_email']    = $user['email'];
            $_SESSION['last_activity']  = time();
            $_SESSION['admin_ip']       = $_SERVER['REMOTE_ADDR'] ?? '';

            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Hoş geldiniz! Başarıyla giriş yapıldı.'];
            return $response->withHeader('Location', '/admin')->withStatus(302);
        }

        // ── 5. Başarısız — deneme sayacını artır ──────────
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        $attempts = $_SESSION['login_attempts'];

        if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
            $_SESSION['login_lockout_until'] = time() + self::LOCKOUT_SECONDS;
            $_SESSION['login_attempts']      = 0;
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Çok fazla hatalı giriş denemesi. Hesap 15 dakika kilitlendi.'];
        } else {
            $remaining = self::MAX_LOGIN_ATTEMPTS - $attempts;
            $_SESSION['flash'] = ['type' => 'danger', 'message' => "Kullanıcı adı veya şifre hatalı! ({$remaining} deneme hakkınız kaldı.)"];
        }

        return $response->withHeader('Location', '/admin/login')->withStatus(302);
    }

    public function logout(Request $request, Response $response): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_unset();
        session_destroy();
        session_start();
        session_regenerate_id(true);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Başarıyla çıkış yapıldı.'];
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

    // --- Homepage Content Management ---

    public function homepageForm(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/homepage.twig', [
            'hp' => $this->settings->getAll(),
        ]);
    }

    public function homepageSave(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        foreach ($data['hp'] ?? [] as $key => $value) {
            $this->settings->set($key, trim($value));
        }

        $files = $request->getUploadedFiles();
        foreach (['hero1_bg', 'hero2_bg', 'choose_img1', 'choose_img2'] as $key) {
            $subfolder = str_starts_with($key, 'hero') ? 'hero' : 'choose';
            $uploaded = $this->handleImageUpload($files[$key] ?? null, $subfolder);
            if ($uploaded) {
                $this->settings->set($key, $uploaded);
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Ana sayfa içeriği başarıyla güncellendi.'];
        return $response->withHeader('Location', '/admin/homepage')->withStatus(302);
    }

    // --- Menu Management ---

    private const DEFAULT_MENU = [
        ['key' => 'home',      'label' => 'Anasayfa',           'url' => '/',          'visible' => 1, 'order' => 1],
        ['key' => 'corporate', 'label' => 'Kurumsal',            'url' => '#',          'visible' => 1, 'order' => 2, 'type' => 'dropdown'],
        ['key' => 'services',  'label' => 'Hizmetlerimiz',       'url' => '/hizmetler', 'visible' => 1, 'order' => 3],
        ['key' => 'products',  'label' => 'Ürünler & Çözümler',  'url' => '/urunler',   'visible' => 1, 'order' => 4],
        ['key' => 'blog',      'label' => 'Blog & Duyurular',    'url' => '/blog',      'visible' => 1, 'order' => 5],
        ['key' => 'contact',   'label' => 'İletişim',            'url' => '/iletisim',  'visible' => 1, 'order' => 6],
    ];

    public function menuForm(Request $request, Response $response): Response
    {
        $stored = $this->settings->get('nav_menu');
        if ($stored) {
            $menu = json_decode($stored, true);
            usort($menu, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
        } else {
            $menu = self::DEFAULT_MENU;
        }

        return $this->view->render($response, 'admin/menu.twig', ['menu' => $menu]);
    }

    public function menuSave(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $items = $data['items'] ?? [];

        $menu = [];
        foreach ($items as $i => $item) {
            $entry = [
                'key'     => $item['key'] ?? '',
                'label'   => trim($item['label'] ?? ''),
                'url'     => $item['url'] ?? '',
                'visible' => (int)($item['visible'] ?? 0),
                'order'   => $i + 1,
            ];
            if (!empty($item['type'])) {
                $entry['type'] = $item['type'];
            }
            if ($entry['key']) {
                $menu[] = $entry;
            }
        }

        $this->settings->set('nav_menu', json_encode($menu, JSON_UNESCAPED_UNICODE));

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Menü başarıyla güncellendi.'];
        return $response->withHeader('Location', '/admin/menu')->withStatus(302);
    }

    // --- Pages Management ---

    public function pagesList(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/pages.twig', [
            'pages' => $this->pages->getAll(),
        ]);
    }

    public function pageEditForm(Request $request, Response $response, array $args): Response
    {
        $page = $this->pages->getById((int) $args['id']);
        if (!$page) {
            throw new HttpNotFoundException($request, 'Sayfa bulunamadı.');
        }
        return $this->view->render($response, 'admin/page_form.twig', ['page' => $page]);
    }

    public function pageSave(Request $request, Response $response, array $args): Response
    {
        $page = $this->pages->getById((int) $args['id']);
        if (!$page) {
            throw new HttpNotFoundException($request, 'Sayfa bulunamadı.');
        }

        $data = $request->getParsedBody();
        $title    = trim($data['title'] ?? '');
        $content  = $data['content'] ?? '';
        $isActive = isset($data['is_active']) ? 1 : 0;

        $files    = $request->getUploadedFiles();
        $image1   = $this->handleImageUpload($files['image_1'] ?? null, 'pages');
        $image2   = $this->handleImageUpload($files['image_2'] ?? null, 'pages');

        $this->pages->update($page['id'], $title, $content, $isActive, $image1, $image2);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => '"' . htmlspecialchars($title) . '" sayfası güncellendi.'];
        return $response->withHeader('Location', '/admin/pages')->withStatus(302);
    }

    // --- Settings Management ---

    public function settingsForm(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/settings.twig', [
            'settings'    => $this->settings->getAll(),
            'admin_email' => $_SESSION['admin_email'] ?? '',
        ]);
    }

    public function settingsSave(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();

        // Update general settings
        foreach ($data['settings'] ?? [] as $key => $value) {
            $this->settings->set($key, trim($value));
        }

        // Logo uploads
        $files = $request->getUploadedFiles();
        foreach (['logo', 'logo_light'] as $key) {
            $uploaded = $this->handleImageUpload($files[$key] ?? null, 'logos');
            if ($uploaded) {
                $this->settings->set($key, $uploaded);
            }
        }

        // Ensure content block flags are saved even if unchecked (checkboxes don't submit when unchecked)
        $contentKeys = ['show_hero','hero_title','hero_subtitle','show_features','show_about','show_gallery','show_choose','show_counter','show_photo_gallery','show_faq','show_testimonials','show_blog'];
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

        $uploaded = $this->handleImageUpload(
            ($request->getUploadedFiles()['image_file'] ?? null),
            'services'
        );
        if ($uploaded) {
            $data['image_url'] = $uploaded;
        }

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

    // --- Service Categories Management ---

    public function serviceCategoriesList(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/service_categories.twig', [
            'categories' => $this->services->getCategories(),
        ]);
    }

    public function serviceCategoryCreate(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $name  = trim($data['name'] ?? '');
        $slug  = trim($data['slug'] ?? '');
        $desc  = trim($data['description'] ?? '');

        if (!$name || !$slug) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Ad ve slug zorunludur.'];
            return $response->withHeader('Location', '/admin/service-categories')->withStatus(302);
        }

        $this->services->createCategory($name, $slug, $desc);

        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = ['type' => 'success', 'message' => '"' . htmlspecialchars($name) . '" kategorisi oluşturuldu.'];
        return $response->withHeader('Location', '/admin/service-categories')->withStatus(302);
    }

    public function serviceCategoryEditForm(Request $request, Response $response, array $args): Response
    {
        $category = $this->services->getCategoryById((int) $args['id']);
        if (!$category) {
            throw new HttpNotFoundException($request, 'Kategori bulunamadı.');
        }
        return $this->view->render($response, 'admin/service_categories.twig', [
            'categories'     => $this->services->getCategories(),
            'edit_category'  => $category,
        ]);
    }

    public function serviceCategoryUpdate(Request $request, Response $response, array $args): Response
    {
        $category = $this->services->getCategoryById((int) $args['id']);
        if (!$category) {
            throw new HttpNotFoundException($request, 'Kategori bulunamadı.');
        }

        $data = $request->getParsedBody();
        $name = trim($data['name'] ?? '');
        $slug = trim($data['slug'] ?? '');
        $desc = trim($data['description'] ?? '');

        if (!$name || !$slug) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Ad ve slug zorunludur.'];
            return $response->withHeader('Location', '/admin/service-categories/' . $args['id'] . '/edit')->withStatus(302);
        }

        $this->services->updateCategory($category['id'], $name, $slug, $desc);

        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = ['type' => 'success', 'message' => '"' . htmlspecialchars($name) . '" kategorisi güncellendi.'];
        return $response->withHeader('Location', '/admin/service-categories')->withStatus(302);
    }

    public function serviceCategoryDelete(Request $request, Response $response, array $args): Response
    {
        $category = $this->services->getCategoryById((int) $args['id']);
        if (!$category) {
            throw new HttpNotFoundException($request, 'Kategori bulunamadı.');
        }

        $this->services->deleteCategory($category['id']);

        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Kategori silindi. Bu kategorideki hizmetlerin kategorisi boşaltıldı.'];
        return $response->withHeader('Location', '/admin/service-categories')->withStatus(302);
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

        $uploaded = $this->handleImageUpload(
            ($request->getUploadedFiles()['image_file'] ?? null),
            'products'
        );
        if ($uploaded) {
            $data['image_url'] = $uploaded;
        }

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

        $uploaded = $this->handleImageUpload(
            ($request->getUploadedFiles()['image_file'] ?? null),
            'blogs'
        );
        if ($uploaded) {
            $data['image_url'] = $uploaded;
        }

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

    // --- Newsletter Management ---

    public function newsletterList(Request $request, Response $response): Response
    {
        $tab = $request->getQueryParams()['tab'] ?? 'subscribers';
        return $this->view->render($response, 'admin/newsletter.twig', [
            'subscribers'  => $this->newsletter->getAll(),
            'active_count' => $this->newsletter->countActive(),
            'campaigns'    => $this->newsletter->getCampaigns(),
            'active_tab'   => $tab,
        ]);
    }

    public function newsletterToggle(Request $request, Response $response, array $args): Response
    {
        $this->newsletter->toggle((int) $args['id']);
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Abone durumu güncellendi.'];
        return $response->withHeader('Location', '/admin/newsletter?tab=subscribers')->withStatus(302);
    }

    public function newsletterDelete(Request $request, Response $response, array $args): Response
    {
        $this->newsletter->delete((int) $args['id']);
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Abone silindi.'];
        return $response->withHeader('Location', '/admin/newsletter?tab=subscribers')->withStatus(302);
    }

    public function newsletterExport(Request $request, Response $response): Response
    {
        $subscribers = $this->newsletter->getAll();
        $csv = "\xEF\xBB\xBF" . "E-posta,Abone Tarihi,Durum\n";
        foreach ($subscribers as $s) {
            $status = $s['is_active'] ? 'Aktif' : 'Pasif';
            $csv .= '"' . $s['email'] . '","' . $s['subscribed_at'] . '","' . $status . '"' . "\n";
        }
        $response->getBody()->write($csv);
        return $response
            ->withHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->withHeader('Content-Disposition', 'attachment; filename="bulten-aboneleri.csv"');
    }

    public function newsletterComposeForm(Request $request, Response $response, array $args): Response
    {
        $campaign = isset($args['id']) ? $this->newsletter->getCampaignById((int) $args['id']) : null;
        return $this->view->render($response, 'admin/newsletter_compose.twig', [
            'campaign'     => $campaign,
            'active_count' => $this->newsletter->countActive(),
        ]);
    }

    public function newsletterSaveDraft(Request $request, Response $response, array $args): Response
    {
        $id   = isset($args['id']) ? (int) $args['id'] : null;
        $data = $request->getParsedBody();
        $subject = trim($data['subject'] ?? '');
        $body    = $data['body'] ?? '';

        if ($id) {
            $this->newsletter->updateCampaign($id, $subject, $body);
        } else {
            $id = $this->newsletter->createCampaign($subject, $body);
        }

        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Bülten taslağı kaydedildi.'];
        return $response->withHeader('Location', '/admin/newsletter/compose/' . $id)->withStatus(302);
    }

    public function newsletterSend(Request $request, Response $response, array $args): Response
    {
        $campaign = $this->newsletter->getCampaignById((int) $args['id']);
        if (!$campaign || $campaign['status'] === 'sent') {
            throw new HttpNotFoundException($request, 'Kampanya bulunamadı veya zaten gönderildi.');
        }

        $emails = $this->newsletter->getActiveEmails();
        $sent   = 0;
        $siteName = $this->settings->get('site_title', 'Mikrop Bilgisayar');
        $fromEmail = $this->settings->get('email', 'bulten@mikropbilgisayar.com');
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$siteName} <{$fromEmail}>\r\n";

        foreach ($emails as $email) {
            $result = @mail($email, '=?UTF-8?B?' . base64_encode($campaign['subject']) . '?=', $campaign['body'], $headers);
            if ($result) $sent++;
        }

        $this->newsletter->markSent($campaign['id'], $sent ?: count($emails));

        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = [
            'type'    => 'success',
            'message' => count($emails) . ' aboneye bülten gönderim işlemi başlatıldı.',
        ];
        return $response->withHeader('Location', '/admin/newsletter?tab=campaigns')->withStatus(302);
    }

    public function newsletterDeleteCampaign(Request $request, Response $response, array $args): Response
    {
        $this->newsletter->deleteCampaign((int) $args['id']);
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Taslak silindi.'];
        return $response->withHeader('Location', '/admin/newsletter?tab=campaigns')->withStatus(302);
    }

    // --- Testimonials Management ---

    public function testimonialsList(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/testimonials.twig', [
            'testimonials' => $this->testimonials->getAll(),
        ]);
    }

    public function testimonialCreateForm(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'admin/testimonial_form.twig', [
            'action_title' => 'Yeni Referans Yorumu Ekle',
            'testimonial'  => null,
        ]);
    }

    public function testimonialEditForm(Request $request, Response $response, array $args): Response
    {
        $item = $this->testimonials->getById((int) $args['id']);
        if (!$item) {
            throw new HttpNotFoundException($request, 'Referans yorumu bulunamadı.');
        }
        return $this->view->render($response, 'admin/testimonial_form.twig', [
            'action_title' => 'Referans Yorumunu Düzenle',
            'testimonial'  => $item,
        ]);
    }

    public function testimonialSave(Request $request, Response $response, array $args): Response
    {
        $id   = isset($args['id']) ? (int) $args['id'] : null;
        $data = $request->getParsedBody();

        $name      = trim($data['name'] ?? '');
        $title     = trim($data['title'] ?? '');
        $quote     = trim($data['quote'] ?? '');
        $sortOrder = (int) ($data['sort_order'] ?? 0);
        $isActive  = isset($data['is_active']) ? 1 : 0;

        $uploaded = $this->handleImageUpload(
            ($request->getUploadedFiles()['avatar'] ?? null),
            'testimonials'
        );

        if ($id) {
            $item = $this->testimonials->getById($id);
            if (!$item) {
                throw new HttpNotFoundException($request, 'Referans yorumu bulunamadı.');
            }
            $this->testimonials->update($id, $name, $title, $quote, $uploaded, $sortOrder, $isActive);
            $flash = '"' . htmlspecialchars($name) . '" yorumu güncellendi.';
        } else {
            $this->testimonials->create($name, $title, $quote, $uploaded, $sortOrder, $isActive);
            $flash = '"' . htmlspecialchars($name) . '" yorumu eklendi.';
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => $flash];
        return $response->withHeader('Location', '/admin/testimonials')->withStatus(302);
    }

    public function testimonialDelete(Request $request, Response $response, array $args): Response
    {
        $item = $this->testimonials->getById((int) $args['id']);
        if ($item) {
            $this->testimonials->delete($item['id']);
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Referans yorumu silindi.'];
        return $response->withHeader('Location', '/admin/testimonials')->withStatus(302);
    }

    // --- Helpers ---

    private function handleImageUpload($uploadedFile, string $subfolder = ''): ?string
    {
        if (!$uploadedFile || $uploadedFile->getError() !== UPLOAD_ERR_OK) {
            return null;
        }

        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($uploadedFile->getClientMediaType(), $allowed)) {
            return null;
        }

        $ext      = strtolower(pathinfo($uploadedFile->getClientFilename(), PATHINFO_EXTENSION));
        $filename = uniqid('img_') . '.' . $ext;
        $dir      = dirname(__DIR__, 2) . '/public/uploads/' . ($subfolder ? $subfolder . '/' : '');

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $uploadedFile->moveTo($dir . $filename);
        return 'uploads/' . ($subfolder ? $subfolder . '/' : '') . $filename;
    }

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
