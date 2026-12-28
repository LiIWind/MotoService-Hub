<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Identity;
use App\Repository\UserRepository;
use Closure;

final class AuthService
{
    private ?Identity $identity = null;

    /** @param Closure(): UserRepository $users */
    public function __construct(private readonly Closure $users, private readonly SessionService $session)
    {
    }

    public function currentUser(): ?Identity
    {
        $id = $this->session->userId();
        if ($id === null) {
            $this->identity = null;
            return null;
        }
        if ($this->identity?->getId() !== $id) {
            $this->identity = ($this->users)()->findIdentityById($id);
        }
        // Odblokowanie konta nie przywraca sesji sprzed blokady.
        if ($this->identity === null || $this->identity->getAuthVersion() !== $this->session->authVersion()) {
            $this->identity = null;
            $this->session->reset();
        }

        return $this->identity;
    }

    /** @return array<string, string> Błędy według nazw pól. */
    public function register(string $name, string $email, string $phone, string $password, string $repeat): array
    {
        $name = trim($name, " \t\r\n");
        $email = trim($email, " \t\r\n");
        $phone = trim($phone, " \t\r\n");
        $errors = [];
        if (!preg_match('/\A[^\p{C}]{1,120}\z/u', $name) || !preg_match('/\S/u', $name)) {
            $errors['name'] = 'Podaj imię i nazwisko (do 120 znaków).';
        }
        if (!$this->validEmail($email)) {
            $errors['email'] = 'Podaj poprawny adres e-mail do 255 znaków.';
        }
        if (strlen($phone) > 20 || !preg_match('/\A(?=.*[0-9])\+?[0-9() .-]+\z/', $phone)) {
            $errors['phone'] = 'Podaj numer telefonu do 20 znaków.';
        }
        if (!self::validNewPassword($password)) {
            $errors['password'] = 'Hasło musi mieć co najmniej 8 znaków i maksymalnie 72 bajty bez znaku NUL.';
        }
        if ($repeat === '' || $password !== $repeat) {
            $errors['password_repeat'] = 'Powtórz to samo hasło.';
        }

        if (!$errors) {
            // Także przy zajętym adresie odpowiedź nie ujawnia istnienia konta.
            ($this->users)()->createClient($name, $email, $phone, password_hash($password, PASSWORD_DEFAULT));
        }

        return $errors;
    }

    /** @return array<string, string> */
    public function loginErrors(string $email, string $password): array
    {
        $errors = [];
        if (!$this->validEmail(trim($email, " \t\r\n"))) {
            $errors['email'] = 'Podaj poprawny adres e-mail.';
        }
        if (!self::validPassword($password)) {
            $errors['password'] = 'Podaj hasło do 72 bajtów bez znaku NUL.';
        }

        return $errors;
    }

    public function login(string $email, string $password): ?Identity
    {
        if ($this->loginErrors($email, $password)) {
            return null;
        }

        $credentials = ($this->users)()->findCredentialsByEmail(trim($email, " \t\r\n"));
        if ($credentials === null) {
            // Brak konta również wymaga kosztownego obliczenia hasha.
            password_hash($password, PASSWORD_DEFAULT);
            return null;
        }
        if (!password_verify($password, $credentials->getHash())) {
            return null;
        }

        $this->identity = $credentials->getIdentity();
        $this->session->signIn($this->identity->getId(), $this->identity->getAuthVersion());

        return $this->identity;
    }

    private function validEmail(string $email): bool
    {
        return strlen($email) <= 255 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validNewPassword(string $password): bool
    {
        return self::validPassword($password) && mb_strlen($password) >= 8;
    }

    private static function validPassword(string $password): bool
    {
        return $password !== '' && strlen($password) <= 72 && !str_contains($password, "\0")
            && mb_check_encoding($password, 'UTF-8');
    }
}
