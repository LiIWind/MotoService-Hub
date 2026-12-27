<?php

declare(strict_types=1);

use App\Controller\ReservationController;
use App\Controller\VisitController;
use App\Model\Identity;
use App\Repository\CarRepository;
use App\Repository\EstimateRepository;
use App\Repository\OpeningHoursRepository;
use App\Repository\StationRepository;
use App\Service\AvailabilityService;
use App\Service\CarService;
use App\Repository\ServiceRepository;
use App\Repository\UserRepository;
use App\Service\ReservationService;
use App\Service\SessionService;
use App\Transaction;
use App\VisitProgress;
use App\Repository\OrderRepository;

require __DIR__ . '/IntegrationTest.php';

final class ClientVisitsTest extends IntegrationTest
{
    public function run(): void
    {
        $this->checkOwnerScope();
        $this->checkDraftPrivacy();
        $this->inTransaction($this->checkUnconfirmedVisit(...));
        $this->inTransaction($this->checkClientPages(...));
        echo "OK: strony klienta, własne wizyty, historia, zdjęcia i wysłane kosztorysy.\n";
    }

    private function checkClientPages(): void
    {
        $session = new SessionService(false);
        $orders = new OrderRepository($this->pdo);
        $identity = static fn (int $id) => new Identity($id, 'Klient testowy', 'client');
        $visits = fn (int $id) => new VisitController(
            $identity($id), $session, $orders, new EstimateRepository($this->pdo),
        );
        $cars = new CarRepository($this->pdo);
        $services = new ServiceRepository($this->pdo);
        $availability = new AvailabilityService(
            new OpeningHoursRepository($this->pdo), new StationRepository($this->pdo), $orders,
        );
        $clock = static fn (): DateTimeImmutable => new DateTimeImmutable('2030-01-07 06:30', new DateTimeZone('Europe/Warsaw'));
        $reservationService = new ReservationService(
            new Transaction($this->pdo), $cars, $services, $orders, $availability, $clock,
        );

        $booking = fn (int $id) => new ReservationController(
            $identity($id), $session, $orders, $services, $cars, new CarService($cars),
            $availability, $clock, $reservationService,
        );

        $page = $this->render($visits(1)->index(...));
        foreach (['MS-2481', 'Pytanie mechanika', '10:25', '500,00 zł', '410,00 zł', '910,00 zł',
            '/images/issue-lift.jpg', 'href="/visits/2481"'] as $value) {
            $this->check(str_contains($page, $value), 'Brak w wizytach: ' . $value);
        }
        $this->check(preg_match('/MS-2257.*MS-1862.*MS-1704/s', $page) === 1, 'Kolejność historii.');
        $this->check(substr_count($page, $session->csrfToken()) === 2, 'Wylogowanie w obu nagłówkach.');
        $this->check(substr_count($page, 'aria-current="step"') === 1, 'Bieżący etap.');
        $this->check(!str_contains($page, 'name="decision"'), 'Przedwczesna decyzja.');

        $summary = $this->render(fn () => $booking(1)->show(2481));
        foreach (['MS-2481', 'KR 4X21B', 'Obecna cena w cenniku', 'od 320,00 zł', 'Piszczenie',
            'href="/visits/2481"', '14:20'] as $value) {
            $this->check(str_contains($summary, $value), 'Brak w podsumowaniu: ' . $value);
        }
        foreach ([$visits(2), $booking(2)] as $controller) {
            $error = $this->render(fn () => $controller->show(2481), 404);
            $this->check(!str_contains($error, 'KR 4X21B') && !str_contains($error, 'Tarcze przednie')
                && !str_contains($error, 'MS-2481'), 'Wyciek przy 404.');
            $this->check($error === $this->render(fn () => $controller->show(PHP_INT_MAX), 404), 'Różne 404.');
        }

        $close = $this->pdo->prepare("UPDATE orders SET status = 'picked_up' WHERE id = :id");
        $draft = $this->render(fn () => $visits(9)->show(2472));
        $close->execute(['id' => 2472]);
        foreach ([$draft, $this->render($visits(9)->index(...))] as $html) {
            $this->check(str_contains($html, 'MS-2472') && !str_contains($html, 'Zestaw sprzęgła')
                && !str_contains(str_replace(' ', '', $html), '1340,00zł'), 'Widoczna treść szkicu.');
        }
        $this->check(preg_match('~/visits/2497~', $draft) === 1, 'Link do kolejnej aktywnej wizyty.');
        $ready = $this->render(fn () => $visits(5)->show(2479));
        $this->check(str_contains($ready, '180,00 zł') && str_contains($ready, '260,00 zł')
            && str_contains($ready, 'Odrzucono') && !str_contains($ready, '440,00 zł')
            && !str_contains($ready, 'name="decision"'), 'Odrzucona dopłata.');

        $this->pdo->prepare('UPDATE orders SET issue = :issue WHERE id = :id')
            ->execute(['issue' => '<b>test</b> "opis"', 'id' => 2481]);
        $escaped = $this->render(fn () => $booking(1)->show(2481));
        $this->check(str_contains($escaped, '&lt;b&gt;test&lt;/b&gt; &quot;opis&quot;'), 'Kodowanie opisu.');

        $newId = (new UserRepository($this->pdo))->createClient(
            'Nowy Klient', 'nowa-wizyta@example.test', '600 000 111', password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT),
        );
        $empty = $this->render($visits($newId)->index(...));
        $this->check(str_contains($empty, 'Nie masz jeszcze wizyt') && str_contains($empty, 'Zarezerwuj wizytę')
            && !str_contains($empty, 'Corolla') && !str_contains($empty, 'visit-photo')
            && !str_contains($empty, 'Historia serwisowa'), 'Puste konto.');

        $close->execute(['id' => 2481]);
        $past = $this->render($visits(1)->index(...));
        $this->check(substr_count($past, 'class="visit-history__row"') === 4
            && !str_contains($past, 'Pytanie mechanika') && !str_contains($past, 'visit-progress')
            && str_contains($past, 'Zarezerwuj wizytę'), 'Tylko historia.');
        $details = $this->render(fn () => $visits(1)->show(2481));
        $this->check(str_contains($details, 'visit-progress') && !str_contains($details, 'Pytanie mechanika'),
            'Zamknięta wizyta.');

        $order = $orders->findByIdForClient(2481, 1);
        $history = array_slice($orders->findStatusHistory(2481, 1), 1, 2);
        $history[] = ['status' => 'in_progress', 'changedAt' => $order->getEndsAt()];
        $steps = VisitProgress::steps($order, $history);
        $this->check(count($steps) === 5 && $steps[4]['current'] && $steps[2]['title'] === $steps[4]['title']
            && str_contains($steps[0]['detail'], '14:05'), 'Powrót do pracy i brak planned.');
    }

    private function render(callable $action, int $expected = 200): string
    {
        http_response_code(200);
        ob_start();
        try {
            $action();
            $this->check(http_response_code() === $expected, 'Oczekiwano HTTP ' . $expected);
            $html = ob_get_contents();
            $this->check(!preg_match('/Warning|Deprecated|Notice:/', $html), 'Ostrzeżenie PHP.');

            return str_replace(["\u{00A0}", '&nbsp;'], ' ', $html);
        } finally {
            ob_end_clean();
        }
    }

    private function checkOwnerScope(): void
    {
        $orders = new OrderRepository($this->pdo);
        $visit = $orders->findByIdForClient(2481, 1);
        $this->check($visit?->getNumber() === 'MS-2481', 'Brak własnej wizyty.');
        $this->check($orders->findByIdForClient(2481, 2) === null, 'Obca wizyta.');
        $this->check($orders->findByIdForClient(0, 1) === null, 'Nieistniejąca wizyta.');
        $this->check($visit->getCreatedAt()->format('H:i e') === '14:05 Europe/Warsaw', 'Utworzenie wizyty.');
        $this->check($visit->getConfirmedAt()?->format('H:i') === '14:20', 'Potwierdzenie wizyty.');

        $history = $orders->findStatusHistory(2481, 1);
        $this->check(array_column($history, 'status') === ['planned', 'in_progress', 'waiting'], 'Historia MS-2481.');
        $this->check($history[2]['changedAt']->format('H:i') === '10:25', 'Godzina zmiany na waiting.');
        $this->check($orders->findStatusHistory(2481, 2) === [], 'Obca historia.');

        $photo = $orders->findMechanicPhoto(2481, 1);
        $this->check(($photo['path'] ?? null) === '/images/issue-lift.jpg', 'Zdjęcie mechanika.');
        $this->check($photo['alt'] === 'Zawieszenie auta na podnośniku', 'Opis zdjęcia.');
        $this->check($photo['createdAt']->format('H:i') === '10:24', 'Godzina zdjęcia.');
        $this->check($orders->findMechanicPhoto(2481, 2) === null, 'Obce zdjęcie.');
    }

    private function checkDraftPrivacy(): void
    {
        $estimates = new EstimateRepository($this->pdo);
        $this->check($estimates->findSentForClient(2472, 9) === null, 'Szkic klienta 9.');
        $this->check($estimates->findSentForClient(2481, 2) === null, 'Cudzy kosztorys.');
        $this->check(count($estimates->findSentForClient(2481, 1)?->getItems() ?? []) === 3, 'Pozycje MS-2481.');
        $this->check(count($estimates->findByOrderId(2472)?->getItems() ?? []) === 2, 'Szkic w panelu.');
        $orders = new OrderRepository($this->pdo);
        $visit = $orders->findByIdForClient(2472, 9);
        $this->check($visit !== null && $visit->getTotalInGrosze() === null, 'Kwota szkicu w szczegółach klienta.');
    }

    private function checkUnconfirmedVisit(): void
    {
        $this->pdo->prepare('UPDATE orders SET confirmed_at = NULL WHERE id = :id')->execute(['id' => 2481]);
        $orders = new OrderRepository($this->pdo);
        $visit = $orders->findByIdForClient(2481, 1);
        $this->check($visit !== null && $visit->getConfirmedAt() === null, 'Wizyta bez potwierdzenia.');
    }
}

(new ClientVisitsTest())->run();
