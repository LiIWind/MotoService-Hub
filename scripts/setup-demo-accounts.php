<?php

declare(strict_types=1);

use App\Database;
use App\Repository\DemoAccountRepository;
use App\Service\AuthService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';

final class DemoAccountSetup
{
    public function run(): void
    {
        if (getenv('POSTGRES_DB') !== DemoAccountRepository::DATABASE) {
            throw new RuntimeException('Wybierz bazę motoservice_demo przez POSTGRES_DB.');
        }

        $accounts = new DemoAccountRepository((new Database())->connect());
        $pending = $accounts->pending();
        if (!$pending) {
            echo "Wszystkie konta demo mają już hasła.\n";
            return;
        }

        $hashes = [];
        foreach ($pending as $id => $email) {
            $hashes[$id] = $this->readHash($email);
        }
        $accounts->activate($hashes);
        echo 'Liczba aktywowanych kont demo: ' . count($hashes) . PHP_EOL;
    }

    private function readHash(string $email): string
    {
        $terminal = stream_isatty(STDIN);
        if ($terminal) {
            fwrite(STDERR, "Hasło dla $email (min. 8 znaków, maks. 72 bajty): ");
            exec('stty -echo', $output, $status);
            if ($status !== 0) {
                throw new RuntimeException('Nie można ukryć wpisywanego hasła.');
            }
        }
        try {
            $password = rtrim(fgets(STDIN) ?: '', "\r\n");
        } finally {
            if ($terminal) {
                exec('stty echo');
                fwrite(STDERR, PHP_EOL);
            }
        }
        if (!AuthService::validNewPassword($password)) {
            throw new RuntimeException('Nieprawidłowe hasło. Wymagane 8 znaków do 72 bajtów bez NUL.');
        }

        return password_hash($password, PASSWORD_DEFAULT);
    }
}

try {
    (new DemoAccountSetup())->run();
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
