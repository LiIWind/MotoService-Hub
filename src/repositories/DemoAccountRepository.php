<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use PDO;
use PDOException;
use RuntimeException;

final class DemoAccountRepository
{
    public const DATABASE = 'motoservice_demo';

    private const ACCOUNTS = [
        1 => ['anna.kowalska@example.com', 'client'],
        14 => ['marek.nowak@example.com', 'mechanic'],
        15 => ['piotr.wisniewski@example.com', 'mechanic'],
        16 => ['eva.adamczyk@example.com', 'admin'],
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<int, string> Adresy kont bez hasła, według ID. */
    public function pending(): array
    {
        try {
            $database = $this->pdo->prepare('SELECT current_database()');
            $database->execute();
            if ($database->fetchColumn() !== self::DATABASE) {
                throw new RuntimeException('Połączenie nie prowadzi do bazy demonstracyjnej.');
            }

            $select = $this->pdo->prepare('
                SELECT password_hash IS NULL FROM users
                WHERE id = :id AND email = :email AND role = :role
            ');
            $pending = [];
            foreach (self::ACCOUNTS as $id => [$email, $role]) {
                $select->execute(compact('id', 'email', 'role'));
                $row = $select->fetch(PDO::FETCH_NUM);
                if ($row === false) {
                    throw new RuntimeException("Konto nr $id nie odpowiada danym demo.");
                }
                if ($row[0]) {
                    $pending[$id] = $email;
                }
            }

            return $pending;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się sprawdzić kont demo.', previous: $exception);
        }
    }

    /** @param array<int, string> $hashes */
    public function activate(array $hashes): void
    {
        try {
            $this->pdo->beginTransaction();
            // W czasie wpisywania haseł ktoś mógł już aktywować konto.
            if (array_keys($this->pending()) !== array_keys($hashes)) {
                throw new RuntimeException('Lista kont zmieniła się. Uruchom skrypt ponownie.');
            }
            $update = $this->pdo->prepare('
                UPDATE users SET password_hash = :hash
                WHERE id = :id AND email = :email AND role = :role AND password_hash IS NULL
            ');
            foreach ($hashes as $id => $hash) {
                [$email, $role] = self::ACCOUNTS[$id];
                $update->execute(compact('hash', 'id', 'email', 'role'));
                if ($update->rowCount() !== 1) {
                    throw new RuntimeException("Konto nr $id zmieniło się podczas zapisu.");
                }
            }
            $this->pdo->commit();
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się aktywować kont demo.', previous: $exception);
        } finally {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
        }
    }
}
