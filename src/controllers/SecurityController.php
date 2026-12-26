<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Identity;
use App\Service\AuthService;
use App\Service\SessionService;

final class SecurityController extends AppController
{
    public function __construct(private readonly AuthService $auth, private readonly SessionService $session)
    {
    }

    public function login(): void
    {
        $this->requireGuest();
        $this->form('login');
    }

    public function register(): void
    {
        $this->requireGuest();
        $this->form('register');
    }

    public function storeRegistration(): void
    {
        $this->session->verifyCsrfToken($_POST['csrfToken'] ?? null);
        $this->requireGuest();
        $values = [
            'name' => $this->field('name'),
            'email' => $this->field('email'),
            'phone' => $this->field('phone'),
        ];
        $errors = $this->auth->register(
            $values['name'], $values['email'], $values['phone'],
            $this->field('password'), $this->field('password_repeat'),
        );
        if ($errors) {
            $this->form('register', $values, $errors, 422);
            return;
        }

        $this->session->markRegistration();
        $this->redirect('/login');
    }

    public function authenticate(): void
    {
        $this->session->verifyCsrfToken($_POST['csrfToken'] ?? null);
        $this->requireGuest();
        $email = $this->field('email');
        $password = $this->field('password');
        $user = $this->auth->login($email, $password);
        if ($user !== null) {
            $this->redirectToAccount($user);
        }

        $errors = $this->auth->loginErrors($email, $password);
        $this->form('login', compact('email'), $errors, $errors ? 422 : 401);
    }

    public function logout(): void
    {
        $this->session->verifyCsrfToken($_POST['csrfToken'] ?? null);
        $this->session->logout();
        $this->redirect('/login');
    }

    private function field(string $name): string
    {
        return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    }

    private function requireGuest(): void
    {
        $user = $this->auth->currentUser();
        if ($user !== null) {
            $this->redirectToAccount($user);
        }
    }

    private function form(string $view, array $values = [], array $errors = [], int $status = 200): void
    {
        http_response_code($status);
        $this->render($view, [
            'pageTitle' => $view === 'login' ? 'Logowanie' : 'Rejestracja',
            'activeNav' => $view,
            'csrfToken' => $this->session->csrfToken(),
            'registered' => $view === 'login' && $this->session->consumeRegistration(),
            'invalidLogin' => $status === 401,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    private function redirectToAccount(Identity $user): never
    {
        $this->redirect(match ($user->getRole()) {
            'client' => '/visits',
            'mechanic' => '/board',
            'admin' => '/revenue',
        });
    }

    private function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
