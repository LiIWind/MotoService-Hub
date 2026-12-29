<?php

declare(strict_types=1);

use App\Controller\AdminUserController;
use App\Controller\ClientController;
use App\Controller\EstimateController;
use App\Controller\OrderController;
use App\Controller\RevenueController;
use App\Controller\WorkshopController;
use App\Model\Identity;
use App\Model\Order;
use App\Repository\CarRepository;
use App\Repository\EstimateRepository;
use App\Repository\OpeningHoursRepository;
use App\Repository\OrderRepository;
use App\Repository\RevenueRepository;
use App\Repository\StationRepository;
use App\Repository\UserRepository;
use App\WorkshopCalendar;

require __DIR__ . '/IntegrationTest.php';

final class PanelTest extends IntegrationTest
{
    private readonly Identity $mechanic;
    private readonly OrderRepository $orders;
    private readonly EstimateRepository $estimates;
    private readonly OpeningHoursRepository $hours;
    private readonly RevenueRepository $revenue;

    public function __construct()
    {
        parent::__construct();
        $this->mechanic = new Identity(14, 'Marek Nowak', 'mechanic');
        $this->orders = new OrderRepository($this->pdo);
        $this->estimates = new EstimateRepository($this->pdo);
        $this->hours = new OpeningHoursRepository($this->pdo);
        $this->revenue = new RevenueRepository($this->pdo);
    }

    public function run(): void
    {
        $this->checkDemo();
        $this->checkCalendar();
        $this->inTransaction($this->checkMine(...));
        $this->checkUsers();
        $this->inTransaction($this->checkEstimates(...));
        $this->inTransaction($this->checkEmptyPanel(...));
        echo "OK: zlecenia, klienci, kosztorysy, kalendarz, przychody, konta i puste widoki.\n";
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
        $this->check(count($this->orders->findForDay($visit->getStartsAt())) === 10, 'Niepełny dzień MS-2481.');
        $this->check($visit->getStationNumber() === 2 && $visit->getStartsAt()->format('H:i') === '09:00'
            && $visit->getEndsAt()->format('H:i') === '11:00', 'Błędny termin MS-2481.');
        $this->check(count($this->orders->findPhotos(2481)) === 2, 'Brak zdjęć MS-2481.');
        $this->check($this->orders->findLastStatusChange(2481)?->format('H:i') === '10:25', 'Błędna historia statusu.');
    }

    private function boardFor(Identity $user): WorkshopController
    {
        return new WorkshopController(
            $user, 'test', new StationRepository($this->pdo), $this->hours, $this->orders, $this->estimates,
        );
    }

    private function checkMine(): void
    {
        $day = $this->orders->findById(2481)->getStartsAt();
        $query = $_GET;
        try {
            $_GET = ['date' => $day->format('Y-m-d'), 'mine' => '1'];
            $this->pdo->exec("UPDATE users SET name = 'Marek Nowak' WHERE id = 15");
            $other = new Identity(15, 'Marek Nowak', 'mechanic');
            $admin = new Identity(16, 'Łukasz <Test>', 'admin');
            $first = $this->render($this->boardFor($this->mechanic)->board(...));
            $second = $this->render($this->boardFor($other)->board(...));
            $this->check(str_contains($first, 'id="zlecenie-2481"') && !str_contains($second, 'MS-2481'),
                'Filtr Moje nie rozróżnia mechaników o tej samej nazwie.');
            $this->check(!str_contains($first, 'href="/admin/users"'), 'Mechanik widzi zarządzanie kontami.');
            $this->check(!str_contains($first, 'href="/revenue') && str_contains($first, 'mine=1'),
                'Błędna nawigacja mechanika.');

            $this->pdo->exec('UPDATE orders SET mechanic_id = NULL WHERE id = 2481');
            $unassigned = $this->render($this->boardFor($this->mechanic)->board(...));
            $this->check(!str_contains($unassigned, 'MS-2481'), 'Moje zawiera nieprzypisane zlecenie.');
            $all = $this->render($this->boardFor($admin)->board(...));
            $this->check(substr_count($all, 'href="/admin/users"') === 2, 'Brak linków do kont w menu admina.');
            $this->check(str_contains($all, 'id="zlecenie-2481"') && !str_contains($all, 'mine=1')
                && substr_count($all, 'href="/revenue"') === 2 && substr_count($all, 'href="/revenue#cron"') === 2
                && substr_count($all, 'Łukasz &lt;Test&gt;') === 2, 'Nieprawidłowa tablica administratora.');
        } finally {
            $_GET = $query;
        }
    }

    private function checkUsers(): void
    {
        $users = new AdminUserController(new Identity(16, 'Eva Adamczyk', 'admin'), 'a"&b');
        $html = $this->render($users->index(...));
        $this->check(substr_count($html, 'href="/admin/users"') === 2
            && substr_count($html, 'aria-current="page"') === 2, 'Brak aktywnej zakładki użytkowników.');
        $this->check(str_contains($html, 'data-users></ul>') && str_contains($html, 'Odśwież')
            && substr_count($html, 'src="/js/users.js"') === 1, 'Widok musi pobrać konta przez Fetch.');
        $this->check(substr_count($html, 'name="csrf-token" content="a&quot;&amp;b"') === 1,
            'Brak zakodowanego tokenu do zarządzania kontami.');
    }

    private function checkCalendar(): void
    {
        $hours = $this->hours->findAll();
        $date = new DateTimeImmutable('2027-01-16 11:00', new DateTimeZone('Europe/Warsaw'));
        $saturday = WorkshopCalendar::forDate($date, $hours);
        $this->check($saturday->hoursLabel() === '8:00–14:00' && $saturday->timeMarker($date) === 0.5, 'Sobota.');
        $slot = $saturday->bookingSlot($date->setTime(7, 0), $date->setTime(15, 0));
        $this->check($slot['hours'] === '8:00–14:00', 'Błędne przycięcie wizyty.');
        $next = WorkshopCalendar::forDate($date->modify('+1 day'), $hours);
        $this->check($next->getDay()->format('Y-m-d') === '2027-01-18', 'Niedziela.');
        $this->check($next->timeMarker($date) === null, 'Znacznik czasu poza dniem pracy.');

        $months = $this->revenue->findLastTwelveMonths($date->modify('-1 day'));
        $this->check(count($months) === 12 && $months[0]->getMonth()->format('Y-m') === '2026-02'
            && $months[11]->getMonth()->format('Y-m') === '2027-01', 'Błędny okres przychodów.');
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
        $controller = new EstimateController($this->mechanic, 'test', $this->orders, $this->estimates);
        $html = $this->render(fn () => $controller->show(2481));
        $this->check(str_contains($html, '&lt;test&gt;, klient odmówił'), 'Kodowanie lub decyzja klienta.');
        $this->check(str_contains($html, "910,00\u{00A0}zł"), 'Odrzucona pozycja zmieniła kwotę po zgodzie.');
    }

    private function checkEmptyPanel(): void
    {
        // Widoki są widoczne wyłącznie w tym połączeniu i znikają po wycofaniu transakcji.
        $this->pdo->exec('CREATE TEMP VIEW orders AS SELECT * FROM public.orders WHERE false');
        $this->pdo->exec('CREATE TEMP VIEW cars AS SELECT * FROM public.cars WHERE false');
        $this->pdo->exec('CREATE TEMP VIEW opening_hours AS SELECT * FROM public.opening_hours WHERE false');
        $this->pdo->exec('CREATE TEMP VIEW v_monthly_revenue AS SELECT * FROM public.v_monthly_revenue WHERE false');

        $clients = new ClientController(
            $this->mechanic, 'test', new UserRepository($this->pdo), new CarRepository($this->pdo), $this->orders,
        );
        $estimates = new EstimateController($this->mechanic, 'test', $this->orders, $this->estimates);
        $orders = new OrderController($this->mechanic, 'test', $this->orders);
        $board = $this->boardFor($this->mechanic);
        $revenue = new RevenueController(new Identity(16, 'Eva Adamczyk', 'admin'), 'test', $this->revenue);
        $client = $this->render(fn () => $clients->show(1));
        $this->check(str_contains($client, 'Brak przypisanych aut') && str_contains($client, 'Brak wizyt'),
            'Klient bez samochodów i historii.');
        $this->pdo->exec('CREATE TEMP VIEW users AS SELECT id, name, phone, email, role FROM public.users WHERE false');
        $this->check(str_contains($this->render($clients->index(...)), 'Brak klientów'), 'Pusta lista klientów.');
        $this->check(str_contains($this->render($estimates->index(...)), 'Brak kosztorysów'), 'Pusta lista kosztorysów.');
        $this->check(str_contains($this->render($orders->index(...)), 'Nie ma teraz zleceń'), 'Pusta lista zleceń.');
        $this->check(str_contains($this->render($board->board(...)), 'Brak harmonogramu'), 'Brak godzin otwarcia.');
        $this->check(substr_count($this->render($revenue->index(...)), 'class="revenue-summary__row"') === 12,
            'Brak miesięcy z zerowym przychodem.');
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
