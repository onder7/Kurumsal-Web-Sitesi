<?php
namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

class AuthMiddleware implements MiddlewareInterface
{
    /** Oturum zaman aşımı: 2 saat (saniye) */
    private const SESSION_TIMEOUT = 7200;

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['admin_id'])) {
            return $this->redirectToLogin('Bu sayfaya erişmek için önce giriş yapmalısınız.');
        }

        // Session timeout kontrolü
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > self::SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            session_start();
            return $this->redirectToLogin('Oturumunuz zaman aşımına uğradı. Lütfen tekrar giriş yapın.');
        }

        // IP değişimi kontrolü (session hijacking önlemi)
        $currentIp = $_SERVER['REMOTE_ADDR'] ?? '';
        if (isset($_SESSION['admin_ip']) && $_SESSION['admin_ip'] !== $currentIp) {
            session_unset();
            session_destroy();
            session_start();
            return $this->redirectToLogin('Güvenlik nedeniyle oturumunuz sonlandırıldı.');
        }

        // Son aktiviteyi güncelle
        $_SESSION['last_activity'] = time();

        return $handler->handle($request);
    }

    private function redirectToLogin(string $message): ResponseInterface
    {
        $_SESSION['flash'] = ['type' => 'danger', 'message' => $message];
        $response = new Response();
        return $response->withHeader('Location', '/admin/login')->withStatus(302);
    }
}
