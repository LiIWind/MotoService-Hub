<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\User;
use PDO;
use PDOException;

final class UserRepository
{
    private const SELECT_CLIENT = "SELECT id, name, email, phone FROM users WHERE role = 'client'";

    public function __construct(private readonly PDO $pdo)
    {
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
