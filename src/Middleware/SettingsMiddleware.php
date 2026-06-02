<?php
namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Views\Twig;
use App\Repositories\SettingRepository;
use App\Repositories\ContactRepository;

class SettingsMiddleware implements MiddlewareInterface
{
    private Twig $twig;
    private SettingRepository $settings;
    private ContactRepository $contacts;

    public function __construct(Twig $twig, SettingRepository $settings, ContactRepository $contacts)
    {
        $this->twig = $twig;
        $this->settings = $settings;
        $this->contacts = $contacts;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // 1. Inject settings to Twig
        $allSettings = $this->settings->getAll();
        $this->twig->getEnvironment()->addGlobal('settings', $allSettings);

        // 1b. Parse nav_menu JSON and inject as structured global
        $navMenu = null;
        if (!empty($allSettings['nav_menu'])) {
            $decoded = json_decode($allSettings['nav_menu'], true);
            if (is_array($decoded)) {
                usort($decoded, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
                $navMenu = $decoded;
            }
        }
        $this->twig->getEnvironment()->addGlobal('nav_menu', $navMenu);

        // 2. Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // 3. Inject session details to Twig (snapshot including any flash from previous request)
        $this->twig->getEnvironment()->addGlobal('session', $_SESSION);

        // 4. Clear flash from session NOW (after injecting into Twig global) so it shows once then disappears
        if (isset($_SESSION['flash'])) {
            unset($_SESSION['flash']);
        }

        // 5. If admin logged in, inject admin details and unread messages count
        if (isset($_SESSION['admin_id'])) {
            $this->twig->getEnvironment()->addGlobal('admin_id', $_SESSION['admin_id']);
            $this->twig->getEnvironment()->addGlobal('admin_username', $_SESSION['admin_username']);
            $this->twig->getEnvironment()->addGlobal('admin_email', $_SESSION['admin_email']);

            // Get unread messages count
            try {
                $unread = $this->contacts->getUnreadCount();
                $this->twig->getEnvironment()->addGlobal('unread_messages_count', $unread);
            } catch (\Exception $e) {
                $this->twig->getEnvironment()->addGlobal('unread_messages_count', 0);
            }
        }

        $response = $handler->handle($request);

        return $response;
    }
}
