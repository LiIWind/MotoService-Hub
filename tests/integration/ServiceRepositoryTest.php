<?php

declare(strict_types=1);

use App\DatabaseException;
use App\Model\Service;
use App\Repository\ServiceRepository;

require __DIR__ . '/IntegrationTest.php';

final class ServiceRepositoryTest extends IntegrationTest
{
    private readonly ServiceRepository $services;

    public function __construct()
    {
        parent::__construct();
        $this->services = new ServiceRepository($this->pdo);
    }

    public function run(): void
    {
        $this->inTransaction($this->testServiceCrud(...));
        $this->inTransaction($this->testOrderRules(...));
        echo "OK: CRUD usług, ograniczenia, historia statusów i kolizje terminów.\n";
    }

    private function testServiceCrud(): void
    {
        $before = $this->services->countAll();
        $id = $this->services->create($this->service());
        $this->check($id > 0 && $this->services->countAll() === $before + 1, 'Nie dodano usługi.');
        $this->check($this->services->findById($id) == $this->service(id: $id), 'Błędny odczyt usługi.');

        $edited = $this->service(id: $id, price: 15678, featured: true);
        $this->check($this->services->update($edited), 'Nie zmieniono usługi.');
        $this->check($this->services->findById($id) == $edited, 'Błędna cena lub wyróżnienie.');
        $featured = $this->services->findFeatured($before + 1);
        $this->check(in_array($edited, $featured), 'Brak usługi wśród wyróżnionych.');

        $this->expectSqlState('23505', fn () => $this->services->create($this->service()));
        $this->check($this->services->delete($id), 'Nie usunięto usługi.');
        $this->check($this->services->findById($id) === null, 'Usunięta usługa nadal istnieje.');
        $this->check(!$this->services->update($edited), 'Zmieniono brakującą usługę.');
        $this->check(!$this->services->delete($id), 'Ponownie usunięto usługę.');
        $this->check($this->services->countAll() === $before, 'Błędna liczba usług po usunięciu.');

        $this->expectSqlState('23514', fn () => $this->services->create($this->service(price: -1)));
        $this->expectSqlState('23514', fn () => $this->services->create($this->service(duration: 0)));
        $used = $this->pdo->prepare('SELECT service_id FROM orders ORDER BY id LIMIT 1');
        $used->execute();
        $usedId = (int) $used->fetchColumn();
        $this->check($usedId > 0, 'Wczytaj dane demo do bazy testowej.');
        $this->expectSqlState('23503', fn () => $this->services->delete($usedId));
        $this->check($this->services->findById($usedId) !== null, 'Usunięto używaną usługę.');
    }

    private function testOrderRules(): void
    {
        // Pierwsza wolna godzina po ostatnim zleceniu nie zależy od dnia wczytania danych demo.
        $insert = $this->pdo->prepare(<<<'SQL'
            INSERT INTO orders (car_id, service_id, station_id, starts_at, ends_at)
            SELECT car_id, service_id, station_id, ends_at, ends_at + INTERVAL '1 hour'
            FROM orders ORDER BY ends_at DESC, id LIMIT 1
            RETURNING id
            SQL);
        $insert->execute();
        $orderId = (int) $insert->fetchColumn();
        $this->check($orderId > 0, 'Brak zlecenia testowego.');

        $sameSlot = $this->pdo->prepare(<<<'SQL'
            INSERT INTO orders (car_id, service_id, station_id, starts_at, ends_at)
            SELECT car_id, service_id, station_id, starts_at, ends_at FROM orders WHERE id = :id
            SQL);
        $this->expectSqlState('23P01', fn () => $sameSlot->execute(['id' => $orderId]));
        $cancel = $this->pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id");
        $cancel->execute(['id' => $orderId]);
        $sameSlot->execute(['id' => $orderId]);
        $this->check($sameSlot->rowCount() === 1, 'Anulowanie nie zwolniło terminu.');

        $history = $this->pdo->prepare(
            'SELECT status FROM order_status_history WHERE order_id = :id ORDER BY id'
        );
        $history->execute(['id' => $orderId]);
        $this->check($history->fetchAll(PDO::FETCH_COLUMN) === ['planned', 'cancelled'], 'Błędna historia.');
    }

    private function service(?int $id = null, int $price = 12345, int $duration = 60, bool $featured = false): Service
    {
        return new Service(
            name: 'Test przeglądu',
            shortName: 'Przegląd',
            description: 'Przegląd testowy',
            stationType: 'lift',
            basePriceInGrosze: $price,
            durationMinutes: $duration,
            isFeatured: $featured,
            id: $id,
        );
    }

    private function expectSqlState(string $expected, callable $operation): void
    {
        // Błąd SQL blokuje następne polecenia aż do cofnięcia transakcji lub jej części.
        $this->pdo->exec('SAVEPOINT before_error');
        try {
            $operation();
        } catch (DatabaseException | PDOException $exception) {
            $this->pdo->exec('ROLLBACK TO SAVEPOINT before_error');
            $cause = $exception instanceof DatabaseException ? $exception->getPrevious() : $exception;
            if (!$cause instanceof PDOException || $cause->getCode() !== $expected) {
                throw $exception;
            }

            return;
        }

        throw new RuntimeException("Brak oczekiwanego błędu SQLSTATE {$expected}.");
    }
}

(new ServiceRepositoryTest())->run();
