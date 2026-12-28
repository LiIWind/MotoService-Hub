<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\Identity;
use App\Model\LoginCredentials;
use App\Model\User;
use PDO;
use PDOException;

final class UserRepository
{
    private const SELECT_CLIENT = "SELECT id, name, email, phone FROM users WHERE role = 'client'";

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
