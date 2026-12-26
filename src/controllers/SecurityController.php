<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\SessionService;

final class SecurityController extends AppController
{
    public function __construct(private readonly SessionService $session)
    {
    }

    public function login(): void
    {
        $this->render('login', [
            'pageTitle' => 'Logowanie',
            'csrfToken' => $this->session->csrfToken(),
            'activeNav' => 'login',
        ]);
    }

    public function register(): void
    {
        $this->render('register', [
            'pageTitle' => 'Rejestracja',
            'csrfToken' => $this->session->csrfToken(),
            'activeNav' => 'register',
        ]);
    }
}
