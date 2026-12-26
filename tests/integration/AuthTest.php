<?php

declare(strict_types=1);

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
        $this->inTransaction($this->checkNewClient(...));
        $this->inTransaction($this->checkExistingCard(...));
        $this->inTransaction($this->checkStaff(...));
        echo "OK: zapis klienta, duplikaty, karty bez hasła i odczyt kont wszystkich ról.\n";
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
