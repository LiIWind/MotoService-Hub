<?php

declare(strict_types=1);

namespace App\Controller;

// Strony logowania i rejestracji. Na razie tylko je wyświetla; obsługa formularzy (baza, sesja, CSRF) dojdzie osobno.
final class SecurityController extends AppController
{
    public function login(): void
    {
        $this->render('login', [
            'pageTitle' => 'Logowanie',
            'activeNav' => 'login',
        ]);
    }

    public function register(): void
    {
        $this->render('register', [
            'pageTitle' => 'Rejestracja',
            'activeNav' => 'register',
        ]);
    }
}
