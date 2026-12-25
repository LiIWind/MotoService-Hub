<?php

declare(strict_types=1);

use App\Database;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

abstract class IntegrationTest
{
    private const TEST_DATABASE = 'motoservice_test';

    protected readonly PDO $pdo;

    public function __construct()
    {
        if (PHP_SAPI !== 'cli' || getenv('POSTGRES_DB') !== self::TEST_DATABASE) {
            throw new RuntimeException('Test wymaga CLI i bazy motoservice_test.');
        }

        $this->pdo = (new Database())->connect();
        $database = $this->pdo->prepare('SELECT current_database()');
        $database->execute();
        $this->check($database->fetchColumn() === self::TEST_DATABASE, 'Niewłaściwa baza testowa.');
    }

    protected function inTransaction(callable $test): void
    {
        $this->pdo->beginTransaction();
        try {
            $test();
        } finally {
            $this->pdo->rollBack();
        }
    }

    protected function check(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }
}
