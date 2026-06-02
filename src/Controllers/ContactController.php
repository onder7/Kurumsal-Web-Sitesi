<?php
namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use App\Repositories\ContactRepository;
use App\Repositories\NewsletterRepository;

class ContactController
{
    private Twig $view;
    private ContactRepository $contacts;
    private NewsletterRepository $newsletter;

    public function __construct(Twig $view, ContactRepository $contacts, NewsletterRepository $newsletter)
    {
        $this->view = $view;
        $this->contacts = $contacts;
        $this->newsletter = $newsletter;
    }

    public function index(Request $request, Response $response): Response
    {
        $queryParams = $request->getQueryParams();
        $subject = $queryParams['konu'] ?? '';
        return $this->view->render($response, 'contact.twig', [
            'subject' => $subject
        ]);
    }

    public function submit(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();

        $fullName = trim($data['full_name'] ?? '');
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $subject = trim($data['subject'] ?? '');
        $message = trim($data['message'] ?? '');

        $errors = [];

        if (empty($fullName)) {
            $errors[] = 'Ad soyad alanı zorunludur.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Geçerli bir e-posta adresi giriniz.';
        }
        if (empty($subject)) {
            $errors[] = 'Konu alanı zorunludur.';
        }
        if (empty($message)) {
            $errors[] = 'Mesaj alanı zorunludur.';
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($errors)) {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => implode('<br>', $errors),
                'old' => $data
            ];

            return $response
                ->withHeader('Location', '/iletisim')
                ->withStatus(302);
        }

        $saved = $this->contacts->save([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'subject' => $subject,
            'message' => $message
        ]);

        if ($saved) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Mesajınız başarıyla iletildi. En kısa sürede sizinle iletişime geçeceğiz.'
            ];
        } else {
            $_SESSION['flash'] = [
                'type' => 'danger',
                'message' => 'Mesajınız kaydedilirken sistemsel bir hata oluştu. Lütfen tekrar deneyin.'
            ];
        }

        return $response
            ->withHeader('Location', '/iletisim')
            ->withStatus(302);
    }

    public function subscribe(Request $request, Response $response): Response
    {
        $data  = $request->getParsedBody();
        $email = trim($data['email'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $payload = ['success' => false, 'message' => 'Geçerli bir e-posta adresi giriniz.'];
        } else {
            $result = $this->newsletter->subscribe($email);
            $messages = [
                'subscribed'   => 'Bültenimize başarıyla abone oldunuz!',
                'reactivated'  => 'Aboneliğiniz yeniden etkinleştirildi.',
                'already'      => 'Bu e-posta adresi zaten kayıtlı.',
            ];
            $payload = [
                'success' => in_array($result, ['subscribed', 'reactivated']),
                'message' => $messages[$result],
            ];
        }

        $response->getBody()->write(json_encode($payload));
        return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
    }
}
