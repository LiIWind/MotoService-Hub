<?php

declare(strict_types=1);

use App\Controller\SecurityController;
use App\DatabaseException;
use App\Model\Identity;
use App\Repository\DemoAccountRepository;
use App\Service\AccessDenied;
use App\Service\AuthService;
use App\Service\AuthorizationService;
use App\Service\SessionService;
use App\Repository\CarRepository;
use App\Repository\OrderRepository;
use App\Repository\UserRepository;

require __DIR__ . '/IntegrationTest.php';

final class AuthTest extends IntegrationTest
{
    private readonly UserRepository $users;

    public function __construct()
    {
        parent::__construct();
        $this->users = new UserRepository($this->pdo);
    }

    public function run(): void
    {
        $this->checkDemoGuard();
        $this->inTransaction($this->checkNewClient(...));
        $this->inTransaction($this->checkExistingCard(...));
        $this->inTransaction($this->checkStaff(...));
        $this->inTransaction($this->checkServices(...));
        echo "OK: konta, rejestracja, logowanie, sesja, CSRF i uprawnienia.\n";
    }

    private function checkDemoGuard(): void
    {
        try {
            (new DemoAccountRepository($this->pdo))->pending();
        } catch (RuntimeException $exception) {
            $this->check(!$exception instanceof DatabaseException, 'Błąd SQL przy sprawdzaniu bazy demo.');
            return;
        }

        throw new RuntimeException('Skrypt demo dopuszcza bazę testową.');
    }

    private function checkServices(): void
    {
        $session = new SessionService(true);
        $cookie = session_get_cookie_params();
        $this->check($cookie['secure'] && $cookie['httponly'] && $cookie['samesite'] === 'Lax'
            && $cookie['path'] === '/' && ini_get('session.use_strict_mode') === '1'
            && ini_get('session.use_only_cookies') === '1', 'Błędna konfiguracja sesji.');

        $offline = new AuthService(static fn () => throw new DatabaseException('Test awarii.'), $session);
        $this->check($offline->currentUser() === null, 'Gość wymaga połączenia z bazą.');
        $token = $session->csrfToken();
        $session->verifyCsrfToken($token);
        foreach ([null, [], '', bin2hex(random_bytes(32))] as $invalid) {
            $this->expectDenial(fn () => $session->verifyCsrfToken($invalid), 403);
        }

        $this->checkForms($session);
        $client = $this->checkSignIn($session);
        $this->checkRoles($client, $session);
        $this->checkRevocation($client, $session, $offline);
        $session->logout();
        $this->check(session_status() === PHP_SESSION_NONE, 'Sesja nadal aktywna.');
    }

    private function checkForms(SessionService $session): void
    {
        $auth = new AuthService(fn () => $this->users, $session);
        $controller = new SecurityController($auth, $session);
        $session->markRegistration();
        $this->check($session->consumeRegistration() && !$session->consumeRegistration(),
            'Informacja po rejestracji powinna pojawić się tylko raz.');

        $password = bin2hex(random_bytes(12));
        $original = $_POST;
        try {
            $_POST = [];
            foreach (['storeRegistration', 'authenticate', 'logout'] as $action) {
                $this->expectDenial(fn () => $controller->{$action}(), 403);
            }
            $_POST = [
                'csrfToken' => $session->csrfToken(),
                'name' => '<Jan>',
                'email' => ['test@example.com'],
                'phone' => '123',
                'password' => $password,
                'password_repeat' => $password,
            ];
            $html = $this->renderForm($controller->storeRegistration(...), 422);
            $this->check(str_contains($html, 'value="&lt;Jan&gt;"') && !str_contains($html, $password)
                && str_contains($html, 'aria-describedby="register-email-error"')
                && str_contains($html, 'aria-invalid="true"'), 'Błąd prezentacji danych rejestracji.');

            $this->renderForm($controller->authenticate(...), 422);
            foreach (['anna.kowalska@example.com', 'unknown@example.com'] as $email) {
                $_POST['email'] = $email;
                $html = $this->renderForm($controller->authenticate(...), 401);
                $this->check(str_contains($html, 'Nieprawidłowy e-mail lub hasło')
                    && !str_contains($html, $password) && $session->userId() === null, 'Błąd odmowy logowania.');
            }
        } finally {
            $_POST = $original;
            http_response_code(200);
        }
    }

    private function renderForm(callable $action, int $status): string
    {
        ob_start();
        try {
            $action();
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $this->check(http_response_code() === $status && str_contains($html, 'role="alert"'),
            'Brak komunikatu lub niewłaściwy status formularza.');

        return $html;
    }

    private function checkSignIn(SessionService $session): Identity
    {
        $token = $session->csrfToken();
        $auth = new AuthService(fn () => $this->users, $session);
        $email = 'session@example.com';
        $password = ' ' . bin2hex(random_bytes(12)) . ' ';
        $errors = $auth->register('', 'invalid', '---', 'short', '');
        $this->check(count($errors) === 5, 'Niepełna walidacja rejestracji.');
        foreach ([$password . "\0", str_repeat('ą', 37)] as $invalid) {
            $errors = $auth->register('Jan', $email, '123', $invalid, $invalid);
            $this->check(isset($errors['password']) && $auth->login($email, $invalid) === null, 'Błędne hasło.');
        }
        $this->check($auth->register(' Jan ', $email, '+48 600 000 000', $password, $password) === [],
            'Poprawna rejestracja odrzucona.');
        $this->check($auth->register('Inna osoba', strtoupper($email), '123', $password, $password) === []
            && $session->userId() === null, 'Duplikat ujawnił konto lub zalogował użytkownika.');
        $this->check($auth->login($email, trim($password)) === null && $session->userId() === null,
            'Błędne hasło utworzyło sesję użytkownika.');

        $before = session_id();
        $client = $auth->login($email, $password);
        $this->check($client?->getName() === 'Jan' && $client->getRole() === 'client'
            && $session->userId() === $client->getId(), 'Niepoprawne logowanie.');
        $this->check(session_id() !== $before && $session->csrfToken() !== $token, 'Brak rotacji po logowaniu.');
        $this->expectDenial(fn () => $session->verifyCsrfToken($token), 403);

        return $client;
    }

    private function checkRoles(Identity $client, SessionService $session): void
    {
        $policy = new AuthorizationService();
        $this->expectDenial(fn () => $policy->requireAccess(null, 'panel'), 401);
        $update = $this->pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
        foreach (['client' => ['client'], 'mechanic' => ['panel'], 'admin' => ['panel', 'revenue']] as $role => $areas) {
            $update->execute(['role' => $role, 'id' => $client->getId()]);
            // Każde żądanie tworzy własny AuthService dla tej samej sesji.
            $request = new AuthService(fn () => $this->users, $session);
            $user = $request->currentUser();
            $this->check($user?->getRole() === $role && $user === $request->currentUser(), 'Nieaktualna rola.');
            foreach (['client', 'panel', 'revenue'] as $area) {
                if (in_array($area, $areas, true)) {
                    $this->check($policy->requireAccess($user, $area) === $user, 'Brak dostępu dla roli.');
                } else {
                    $this->expectDenial(fn () => $policy->requireAccess($user, $area), 403);
                }
            }
        }
    }

    private function checkRevocation(Identity $client, SessionService $session, AuthService $offline): void
    {
        try {
            $offline->currentUser();
            throw new RuntimeException('Awaria bazy została pominięta.');
        } catch (DatabaseException) {
            $this->check($session->userId() === $client->getId(), 'Awaria bazy wylogowała użytkownika.');
        }

        $before = session_id();
        $disable = $this->pdo->prepare('UPDATE users SET password_hash = NULL WHERE id = :id');
        $disable->execute(['id' => $client->getId()]);
        $this->check((new AuthService(fn () => $this->users, $session))->currentUser() === null && $session->userId() === null
            && session_id() !== $before, 'Usunięcie hasha nie unieważniło sesji.');

        $session->signIn($client->getId());
        $delete = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
        $delete->execute(['id' => $client->getId()]);
        $request = new AuthService(fn () => $this->users, $session);
        $this->check($request->currentUser() === null && $session->userId() === null,
            'Usunięcie konta nie unieważniło sesji.');
    }

    private function expectDenial(callable $action, int $status): void
    {
        try {
            $action();
        } catch (AccessDenied $exception) {
            $this->check($exception->getCode() === $status, 'Błędny status odmowy.');
            return;
        }

        throw new RuntimeException('Brak oczekiwanej odmowy dostępu.');
    }

    private function checkNewClient(): void
    {
        $email = 'test.account@example.com';
        $password = bin2hex(random_bytes(16));
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->check($this->users->findCredentialsByEmail($email) === null, 'Nieoczekiwane konto testowe.');
        $id = $this->users->createClient('Jan Testowy', $email, '600 123 456', $hash);
        $this->check($id !== null && $id > 0, 'Nie zapisano klienta.');

        $duplicate = $this->users->createClient('Inna osoba', strtoupper($email), '123', password_hash(
            bin2hex(random_bytes(16)), PASSWORD_DEFAULT,
        ));
        $this->check($duplicate === null && count($this->users->findClients()) === 14, 'Duplikat adresu.');
        $credentials = $this->users->findCredentialsByEmail(strtoupper($email));
        $this->check($credentials !== null && password_verify($password, $credentials->getHash()), 'Błędny hash.');
        $identity = $this->users->findIdentityById($id);
        $this->check($identity !== null && $identity == $credentials->getIdentity()
            && $identity->getId() === $id && $identity->getName() === 'Jan Testowy'
            && $identity->getRole() === 'client', 'Błędna tożsamość klienta.');
        $this->check($this->users->findClientById($id)?->getPhone() === '600 123 456', 'Zmieniono telefon.');
    }

    private function checkExistingCard(): void
    {
        $card = $this->users->findClientById(1);
        $cars = new CarRepository($this->pdo);
        $orders = new OrderRepository($this->pdo);
        $vehicles = $cars->findGroupedByClient()[1];
        $history = $orders->findByClient(1);
        $this->check($card !== null && $vehicles !== [] && $history !== [], 'Brak danych karty demo.');

        $id = $this->users->createClient(
            'Inna osoba', strtoupper($card->getEmail()), '123', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        );
        $this->check($id === null && $this->users->findClientById(1) == $card, 'Zmieniono istniejącą kartę.');
        $this->check($this->users->findIdentityById(1) === null
            && $this->users->findCredentialsByEmail($card->getEmail()) === null, 'Karta bez hasła daje dostęp.');
        $this->check($cars->findGroupedByClient()[1] == $vehicles && $orders->findByClient(1) == $history,
            'Zmieniono auta lub historię klienta.');
    }

    private function checkStaff(): void
    {
        $activate = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id RETURNING email');
        $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        foreach ([14 => 'mechanic', 16 => 'admin'] as $id => $role) {
            $activate->execute(['id' => $id, 'hash' => $hash]);
            $email = $activate->fetchColumn();
            $this->check($this->users->createClient('Test', $email, '123', $hash) === null, 'Duplikat pracownika.');
            $account = $this->users->findCredentialsByEmail($email);
            $this->check($account?->getIdentity()->getId() === $id
                && $account->getIdentity()->getRole() === $role
                && $this->users->findIdentityById($id) == $account->getIdentity()
                && $this->users->findClientById($id) === null, 'Błędna rola pracownika.');
        }
    }
}

(new AuthTest())->run();
