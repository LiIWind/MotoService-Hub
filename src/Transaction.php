<?php

declare(strict_types=1);

namespace App;

use Closure;
use PDO;
use PDOException;
use Throwable;

final class Transaction
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function run(Closure $operation): mixed
    {
        try {
            $nested = $this->pdo->inTransaction();
            if ($nested) {
                // PostgreSQL po RELEASE przywraca wcześniejszy punkt o tej samej nazwie.
                $this->pdo->exec('SAVEPOINT app_operation');
            } else {
                $this->pdo->beginTransaction();
            }

            try {
                $result = $operation();
                if ($nested) {
                    $this->pdo->exec('RELEASE SAVEPOINT app_operation');
                } else {
                    $this->pdo->commit();
                }

                return $result;
            } catch (Throwable $error) {
                if ($nested) {
                    $this->pdo->exec('ROLLBACK TO SAVEPOINT app_operation');
                    $this->pdo->exec('RELEASE SAVEPOINT app_operation');
                } elseif ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $error;
            }
        } catch (PDOException $error) {
            throw new DatabaseException('Nie udało się wykonać transakcji.', previous: $error);
        }
    }
}
