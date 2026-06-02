<?php
use DI\ContainerBuilder;
use Slim\Views\Twig;
use App\Repositories\SettingRepository;
use App\Repositories\PageRepository;
use App\Repositories\ServiceRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReferenceRepository;
use App\Repositories\BlogRepository;
use App\Repositories\ContactRepository;
use App\Repositories\AdminRepository;
use App\Repositories\TestimonialRepository;
use App\Repositories\NewsletterRepository;

$containerBuilder = new ContainerBuilder();

$containerBuilder->addDefinitions([
    PDO::class => function () {
        $dbPath = dirname(__DIR__) . '/mikrop_bilgisayar.db';
        $pdo = new PDO("sqlite:" . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // Migrations
        $cols = array_column($pdo->query("PRAGMA table_info(pages)")->fetchAll(), 'name');
        if (!in_array('image_1', $cols)) { $pdo->exec("ALTER TABLE pages ADD COLUMN image_1 TEXT"); }
        if (!in_array('image_2', $cols)) { $pdo->exec("ALTER TABLE pages ADD COLUMN image_2 TEXT"); }
        // Newsletter campaigns table
        $pdo->exec("CREATE TABLE IF NOT EXISTS newsletter_campaigns (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            subject TEXT NOT NULL,
            body TEXT NOT NULL,
            status TEXT DEFAULT 'draft',
            sent_count INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME
        )");
        // Newsletter subscribers table
        $pdo->exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            subscribed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            is_active INTEGER DEFAULT 1
        )");
        // Testimonials table
        $pdo->exec("CREATE TABLE IF NOT EXISTS testimonials (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            title TEXT NOT NULL,
            quote TEXT NOT NULL,
            avatar_url TEXT,
            sort_order INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1
        )");
        return $pdo;
    },

    Twig::class => function () {
        return Twig::create(dirname(__DIR__) . '/templates', [
            'cache' => false // Set to path like dirname(__DIR__) . '/tmp/cache' for production
        ]);
    },

    SettingRepository::class => DI\autowire(),
    PageRepository::class => DI\autowire(),
    ServiceRepository::class => DI\autowire(),
    ProductRepository::class => DI\autowire(),
    ReferenceRepository::class => DI\autowire(),
    BlogRepository::class => DI\autowire(),
    ContactRepository::class => DI\autowire(),
    AdminRepository::class => DI\autowire(),
    TestimonialRepository::class => DI\autowire(),
    NewsletterRepository::class => DI\autowire(),
]);

return $containerBuilder->build();
