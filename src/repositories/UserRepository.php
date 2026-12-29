<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\Account;
use App\Model\Identity;
use App\Model\LoginCredentials;
use App\Model\User;
use PDO;
use PDOException;

final class UserRepository
{
    private const SELECT_CLIENT = "SELECT id, name, email, phone FROM users WHERE role = 'client'";
    private const ACCOUNT_FIELDS = 'id, name, email, role, is_blocked, auth_version';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findCredentialsByEmail(string $email): ?LoginCredentials
    {
        try {
            $statement = $this->pdo->prepare('
                SELECT id, name, role, auth_version, password_hash FROM users
                WHERE LOWER(email) = LOWER(:email) AND password_hash IS NOT NULL AND NOT is_blocked
            ');
            $statement->execute(['email' => $email]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            return $row === false ? null : new LoginCredentials($this->mapRowToIdentity($row), $row['password_hash']);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się odczytać konta.', previous: $exception);
        }
    }

    public function findIdentityById(int $id): ?Identity
    {
        try {
            $statement = $this->pdo->prepare('
                SELECT id, name, role, auth_version FROM users
                WHERE id = :id AND password_hash IS NOT NULL AND NOT is_blocked
            ');
            $statement->execute(['id' => $id]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            return $row === false ? null : $this->mapRowToIdentity($row);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się odczytać tożsamości.', previous: $exception);
        }
    }

    public function createClient(string $name, string $email, string $phone, string $hash): ?int
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                INSERT INTO users (name, email, phone, password_hash, role)
                VALUES (:name, :email, :phone, :hash, 'client')
                ON CONFLICT (LOWER(email)) DO NOTHING RETURNING id
                SQL);
            $statement->execute(compact('name', 'email', 'phone', 'hash'));
            $id = $statement->fetchColumn();

            return $id === false ? null : (int) $id;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zapisać klienta.', previous: $exception);
        }
    }

    private function mapRowToIdentity(array $row): Identity
    {
        return new Identity((int) $row['id'], $row['name'], $row['role'], (int) $row['auth_version']);
    }

    /** @return list<Account> */
    public function findAccounts(): array
    {
        try {
            $statement = $this->pdo->prepare('SELECT ' . self::ACCOUNT_FIELDS . '
                FROM users WHERE password_hash IS NOT NULL ORDER BY name, id');
            $statement->execute();

            return array_map($this->mapRowToAccount(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać kont.', previous: $exception);
        }
    }

    /** @return array<int, Account> */
    public function lockAccounts(int $actor, int $target): array
    {
        try {
            // Obaj administratorzy muszą zajmować blokady w tej samej kolejności.
            $statement = $this->pdo->prepare('SELECT ' . self::ACCOUNT_FIELDS . '
                FROM users WHERE id IN (:actor, :target) AND password_hash IS NOT NULL
                ORDER BY id FOR UPDATE');
            $statement->execute(compact('actor', 'target'));
            $accounts = [];
            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                $account = $this->mapRowToAccount($row);
                $accounts[$account->getId()] = $account;
            }

            return $accounts;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zablokować wierszy kont.', previous: $exception);
        }
    }

    public function setBlocked(int $id, bool $blocked): Account
    {
        try {
            $statement = $this->pdo->prepare('
                UPDATE users SET is_blocked = :blocked, auth_version = auth_version + 1
                WHERE id = :id RETURNING ' . self::ACCOUNT_FIELDS);
            $statement->bindValue(':blocked', $blocked, PDO::PARAM_BOOL);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();

            return $this->mapRowToAccount($statement->fetch(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zmienić stanu konta.', previous: $exception);
        }
    }

    public function deleteUnlinkedAccount(int $id): bool
    {
        try {
            // SET NULL na zleceniu lub zdjęciu usunęłoby informację o pracowniku.
            $statement = $this->pdo->prepare('
                DELETE FROM users WHERE id = :id AND password_hash IS NOT NULL
                    AND NOT EXISTS (SELECT 1 FROM cars WHERE owner_id = users.id)
                    AND NOT EXISTS (SELECT 1 FROM orders WHERE mechanic_id = users.id)
                    AND NOT EXISTS (SELECT 1 FROM order_photos WHERE uploaded_by = users.id)
                RETURNING id');
            $statement->execute(['id' => $id]);

            return $statement->fetchColumn() !== false;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się usunąć konta.', previous: $exception);
        }
    }

    private function mapRowToAccount(array $row): Account
    {
        return new Account(
            (int) $row['id'], $row['name'], $row['email'], $row['role'],
            $row['is_blocked'], (int) $row['auth_version'],
        );
    }

    /** @return list<User> */
    public function findClients(): array
    {
        try {
            // Imię i nazwisko są w jednej kolumnie. Sortujemy po ostatnim członie nazwy.
            $statement = $this->pdo->prepare(self::SELECT_CLIENT . <<<'SQL'

                ORDER BY split_part(trim(name), ' ', -1) COLLATE "pl-x-icu",
                         name COLLATE "pl-x-icu", id
                SQL);
            $statement->execute();

            return array_map($this->mapRowToUser(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać klientów.', previous: $exception);
        }
    }

    public function findClientById(int $id): ?User
    {
        try {
            $statement = $this->pdo->prepare(self::SELECT_CLIENT . ' AND id = :id');
            $statement->execute(['id' => $id]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            return $row === false ? null : $this->mapRowToUser($row);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać klienta.', previous: $exception);
        }
    }

    private function mapRowToUser(array $row): User
    {
        return new User(
            name: $row['name'],
            email: $row['email'],
            phone: $row['phone'],
            id: (int) $row['id'],
        );
    }
}
