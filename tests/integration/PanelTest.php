<?php

declare(strict_types=1);

use App\Controller\ClientController;
use App\Controller\EstimateController;
use App\Controller\OrderController;
use App\Model\Order;
use App\Repository\CarRepository;
use App\Repository\EstimateRepository;
use App\Repository\OrderRepository;
use App\Repository\UserRepository;

require __DIR__ . '/IntegrationTest.php';

final class PanelTest extends IntegrationTest
{
    private readonly OrderRepository $orders;
    private readonly EstimateRepository $estimates;

    public function __construct()
    {
        parent::__construct();
        $this->orders = new OrderRepository($this->pdo);
        $this->estimates = new EstimateRepository($this->pdo);
    }

    public function run(): void
    {
        $this->checkDemo();
        $this->inTransaction($this->checkEstimates(...));
        $this->inTransaction($this->checkEmptyPanel(...));
        echo "OK: zlecenia, klienci, kosztorysy i puste widoki.\n";
    }

    private function checkDemo(): void
    {
        $getId = static fn (Order $order): int => $order->getId();
        $all = array_map($getId, $this->orders->findAll());
        $this->check(count($all) === 86 && count(array_unique($all)) === 86, 'Powielone lub brakujące zlecenia.');
        $history = array_map($getId, $this->orders->findByClient(1));
        $this->check($history === [2481, 2257, 1862, 1704], 'Niepoprawna historia klienta.');

        $users = new UserRepository($this->pdo);
        $cars = (new CarRepository($this->pdo))->findGroupedByClient();
        $this->check(count($users->findClients()) === 13 && $users->findClientById(14) === null, 'Błąd roli klienta.');
        $this->check(array_sum(array_map('count', $cars)) === 15 && count($cars[2]) === 2, 'Błąd grupowania aut.');

        $visit = $this->orders->findById(2481);
        $this->check($visit !== null && $visit->getTotalInGrosze() === 50000
            && $visit->getPendingInGrosze() === 41000, 'Brak MS-2481 lub błędne podsumowanie.');
        $this->check($visit->getStationNumber() === 2 && $visit->getStartsAt()->format('H:i') === '09:00'
            && $visit->getEndsAt()->format('H:i') === '11:00', 'Błędny termin MS-2481.');
    }

    private function checkEstimates(): void
    {
        $this->check($this->estimates->findByOrderId(1704) === null, 'MS-1704 ma kosztorys.');
        $this->check($this->orders->findById(1704)->getTotalInGrosze() === null, 'Brak kosztorysu to nie zero.');
        $this->pdo->exec('INSERT INTO estimates (order_id) VALUES (1704)');
        $this->check($this->estimates->findByOrderId(1704)->getItems() === [], 'Pusty kosztorys ma pozycje.');
        $this->check($this->orders->findById(1704)->getTotalInGrosze() === 0, 'Błędna kwota pustego kosztorysu.');

        $this->check(count($this->estimates->findByOrderId(2481)->getItems()) === 3, 'Błędne pozycje MS-2481.');
        $this->pdo->exec("INSERT INTO estimate_items (order_id, position, label, amount, decision)
                          VALUES (2481, 4, '<test>', 26000, 'declined')");
        $controller = new EstimateController($this->orders, $this->estimates);
        $html = $this->render(fn () => $controller->show(2481));
        $this->check(str_contains($html, '&lt;test&gt;, klient odmówił'), 'Kodowanie lub decyzja klienta.');
        $this->check(str_contains($html, "910,00\u{00A0}zł"), 'Odrzucona pozycja zmieniła kwotę po zgodzie.');
    }

    private function checkEmptyPanel(): void
    {
        // Widoki są widoczne wyłącznie w tym połączeniu i znikają po wycofaniu transakcji.
        $this->pdo->exec('CREATE TEMP VIEW orders AS SELECT * FROM public.orders WHERE false');
        $this->pdo->exec('CREATE TEMP VIEW cars AS SELECT * FROM public.cars WHERE false');

        $clients = new ClientController(new UserRepository($this->pdo), new CarRepository($this->pdo), $this->orders);
        $estimates = new EstimateController($this->orders, $this->estimates);
        $orders = new OrderController($this->orders);
        $client = $this->render(fn () => $clients->show(1));
        $this->check(str_contains($client, 'Brak przypisanych aut') && str_contains($client, 'Brak wizyt'),
            'Klient bez samochodów i historii.');
        $this->pdo->exec('CREATE TEMP VIEW users AS SELECT id, name, phone, email, role FROM public.users WHERE false');
        $this->check(str_contains($this->render($clients->index(...)), 'Brak klientów'), 'Pusta lista klientów.');
        $this->check(str_contains($this->render($estimates->index(...)), 'Brak kosztorysów'), 'Pusta lista kosztorysów.');
        $this->check(str_contains($this->render($orders->index(...)), 'Nie ma teraz zleceń'), 'Pusta lista zleceń.');
    }

    private function render(callable $action): string
    {
        http_response_code(200);
        ob_start();
        try {
            $action();
            $this->check(http_response_code() === 200, 'Nieoczekiwany status HTTP.');

            $html = ob_get_contents();
            $this->check(!str_contains($html, 'Warning') && !str_contains($html, 'Deprecated'), 'Ostrzeżenie PHP.');

            return $html;
        } finally {
            ob_end_clean();
        }
    }
}

(new PanelTest())->run();
