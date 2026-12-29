<?php

declare(strict_types=1);

use App\Model\Account;
use App\Model\Identity;
use App\Repository\UserRepository;
use App\Service\AccessDenied;
use App\Service\AccountService;
use App\Service\AuthService;
use App\Service\ClientRequestException;
use App\Service\SessionService;
use App\Transaction;

require __DIR__ . '/IntegrationTest.php';

final class AccountTest extends IntegrationTest
{
    private readonly UserRepository $users;
    private readonly AccountService $service;
    private readonly Identity $admin;
    private readonly string $hash;

    public function __construct()
    {
        parent::__construct();
        $this->users = new UserRepository($this->pdo);
        $this->service = new AccountService($this->users, new Transaction($this->pdo));
        $this->hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    }

    public function run(): void
    {
        $this->inTransaction(function (): void {
            $this->admin = $this->createUser('Administrator', 'admin');
            $client = $this->createUser('Klient');
            $this->checkAccess($client);
            $this->checkRollback($client->getId());
            $this->checkBlocking($client->getId());
            $this->checkRelations();
            $this->checkDeletion($client->getId());
        });
        $this->check($this->users->findIdentityById($this->admin->getId()) === null, 'Nie wycofano danych testowych.');
        echo "OK: dostęp administratora, blokady, wersje sesji i usuwanie kont.\n";
    }

    private function checkAccess(Identity $client): void
    {
        $id = $client->getId();
        $this->expectRefusal($this->admin, $this->admin->getId(), 422);
        $this->expectRefusal($client, $this->admin->getId(), 403);
        $card = $this->createUser('Kartoteka', activated: false);
        $this->check($this->listed($card->getId()) === null, 'Kartoteka bez hasła na liście kont.');
        $this->expectRefusal($this->admin, $card->getId(), 404);

        $actor = $this->createUser('Drugi', 'admin');
        $params = ['id' => $actor->getId()];
        $this->pdo->prepare('UPDATE users SET auth_version = auth_version + 1 WHERE id = :id')->execute($params);
        $this->expectRefusal($actor, $id, 401);
        $blocked = $this->service->setBlocked($this->admin, $actor->getId(), true);
        $this->expectRefusal(new Identity($actor->getId(), 'Drugi', 'admin', $blocked->getAuthVersion()), $id, 401);
        $this->service->delete($this->admin, $actor->getId());
        $this->expectRefusal($actor, $id, 401);

        $demoted = $this->createUser('Były', 'admin');
        $this->pdo->prepare("UPDATE users SET role = 'mechanic' WHERE id = :id")->execute(['id' => $demoted->getId()]);
        $this->expectRefusal($demoted, $id, 403);
    }

    private function checkRollback(int $id): void
    {
        $failure = new RuntimeException('Próba wycofania zmian konta.');
        try {
            (new Transaction($this->pdo))->run(function () use ($id, $failure): void {
                $this->service->setBlocked($this->admin, $id, true);
                $this->service->delete($this->admin, $id);
                $this->check($this->users->findClientById($id) === null, 'Pozostało zablokowane konto.');
                throw $failure;
            });
        } catch (RuntimeException $error) {
            $this->check($error === $failure, 'Nie przekazano wyjątku operacji.');
        }
        $restored = $this->listed($id);
        $this->check($restored?->getAuthVersion() === 0 && !$restored->isBlocked(), 'Nie wycofano zmian konta.');
    }

    private function checkBlocking(int $id): void
    {
        $client = $this->listed($id);
        $this->check($client !== null && $client->getName() === 'Klient' && $client->getRole() === 'client'
            && $client->getEmail() === $this->users->findClientById($id)?->getEmail()
            && !$client->isBlocked() && $client->getAuthVersion() === 0, 'Niepoprawne dane aktywnego konta.');

        foreach ([[true, 1], [true, 1], [false, 2], [false, 2]] as [$blocked, $version]) {
            $updated = $this->service->setBlocked($this->admin, $id, $blocked);
            foreach ([$updated, $this->listed($id)] as $account) {
                $this->check($account?->getId() === $id && $account->isBlocked() === $blocked
                    && $account->getAuthVersion() === $version, 'Błędny stan lub wersja konta po zmianie blokady.');
            }
        }
    }

    private function checkRelations(): void
    {
        $owner = $this->createUser('Właściciel')->getId();
        $mechanic = $this->createUser('Mechanik', 'mechanic')->getId();
        $author = $this->createUser('Autor', 'mechanic')->getId();
        $car = $this->pdo->prepare(<<<'SQL'
            INSERT INTO cars (owner_id, plate, make, model, production_year, mileage)
            VALUES (:owner, 'KRACC67', 'Test', 'Model', 2025, 0) RETURNING id
            SQL);
        $car->execute(['owner' => $owner]);
        $carId = (int) $car->fetchColumn();
        $order = $this->pdo->prepare('UPDATE orders SET mechanic_id = :mechanic
            WHERE id = (SELECT MIN(id) FROM orders) RETURNING id');
        $order->execute(['mechanic' => $mechanic]);
        $orderId = (int) $order->fetchColumn();
        $photo = $this->pdo->prepare(<<<'SQL'
            INSERT INTO order_photos (order_id, uploaded_by, path, alt)
            VALUES (:orderId, :author, 'account-test.jpg', 'Zdjęcie testowe') RETURNING id
            SQL);
        $photo->execute(compact('orderId', 'author'));
        $photoId = (int) $photo->fetchColumn();

        foreach ([$owner, $mechanic, $author] as $id) {
            $this->expectStatus(fn () => $this->service->delete($this->admin, $id), 409);
            $this->check($this->listed($id) !== null, 'Usunięto powiązane konto.');
        }
        $links = $this->pdo->prepare(<<<'SQL'
            SELECT (SELECT owner_id FROM cars WHERE id = :carId) AS owner,
                   (SELECT mechanic_id FROM orders WHERE id = :orderId) AS mechanic,
                   (SELECT uploaded_by FROM order_photos WHERE id = :photoId) AS author
            SQL);
        $links->execute(compact('carId', 'orderId', 'photoId'));
        $this->check($links->fetch(PDO::FETCH_ASSOC) === compact('owner', 'mechanic', 'author'),
            'Próba usunięcia konta naruszyła powiązania warsztatu.');
    }

    private function checkDeletion(int $id): void
    {
        $session = new SessionService(false);
        $session->signIn($id, $this->listed($id)->getAuthVersion());
        $auth = fn () => new AuthService(fn () => $this->users, $session);
        $this->check($auth()->currentUser()?->getId() === $id, 'Brak sesji przed usunięciem konta.');
        $this->service->delete($this->admin, $id);
        $this->check($this->users->findClientById($id) === null, 'Nie usunięto klienta.');
        $this->expectRefusal($this->admin, $id, 404);
        $this->check($auth()->currentUser() === null && $session->userId() === null, 'Pozostała sesja usuniętego konta.');
        $session->logout();
    }

    private function createUser(string $name, string $role = 'client', bool $activated = true): Identity
    {
        $email = bin2hex(random_bytes(8)) . '@example.test';
        $hash = $activated ? $this->hash : null;
        $insert = $this->pdo->prepare(<<<'SQL'
            INSERT INTO users (name, email, phone, password_hash, role)
            VALUES (:name, :email, '000000000', :hash, :role) RETURNING id
            SQL);
        $insert->execute(compact('name', 'email', 'hash', 'role'));
        $id = (int) $insert->fetchColumn();

        return new Identity($id, $name, $role);
    }

    private function listed(int $id): ?Account
    {
        foreach ($this->users->findAccounts() as $account) {
            if ($account->getId() === $id) {
                return $account;
            }
        }

        return null;
    }

    private function expectRefusal(Identity $actor, int $id, int $status): void
    {
        $this->expectStatus(fn () => $this->service->setBlocked($actor, $id, true), $status);
        $this->expectStatus(fn () => $this->service->delete($actor, $id), $status);
    }

    private function expectStatus(Closure $operation, int $status): void
    {
        try {
            $operation();
        } catch (AccessDenied|ClientRequestException $error) {
            $this->check($error->getCode() === $status, "Oczekiwano $status, otrzymano {$error->getCode()}.");
            return;
        }

        throw new RuntimeException("Brak oczekiwanej odmowy $status.");
    }
}

(new AccountTest())->run();
