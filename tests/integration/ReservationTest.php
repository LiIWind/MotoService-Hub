<?php

declare(strict_types=1);

use App\Controller\ReservationController;
use App\Model\Identity;
use App\Model\ReservationRequest;
use App\Service\ReservationService;
use App\Transaction;
use App\Repository\CarRepository;
use App\Repository\OpeningHoursRepository;
use App\Repository\OrderRepository;
use App\Repository\ServiceRepository;
use App\Repository\StationRepository;
use App\Repository\UserRepository;
use App\Service\AvailabilityService;
use App\Service\CarService;
use App\Service\ClientRequestException;
use App\Service\SessionService;

require __DIR__ . '/IntegrationTest.php';

final class ReservationTest extends IntegrationTest
{
    private const CAR = [
        'plate' => 'kr 54 aa', 'make' => '  Łada  ', 'model' => '<b>Test</b> "A"',
        'productionYear' => '2020', 'mileage' => '0',
    ];

    private readonly CarRepository $cars;
    private readonly CarService $service;
    private readonly Identity $client;
    private readonly SessionService $session;

    private readonly OrderRepository $orders;
    private readonly ServiceRepository $services;
    private readonly AvailabilityService $availability;
    private readonly ReservationService $booking;
    private readonly Closure $clock;

    public function run(): void
    {
        $this->cars = new CarRepository($this->pdo);
        $this->session = new SessionService(false);
        $this->client = new Identity(1, 'Klient testowy', 'client');
        $this->orders = new OrderRepository($this->pdo);
        $this->services = new ServiceRepository($this->pdo);
        $this->availability = new AvailabilityService(
            new OpeningHoursRepository($this->pdo), new StationRepository($this->pdo), $this->orders,
        );
        $this->clock = static fn (): DateTimeImmutable =>
            new DateTimeImmutable('2030-01-07 06:30', new DateTimeZone('Europe/Warsaw'));
        $this->booking = new ReservationService(
            new Transaction($this->pdo), $this->cars, $this->services, $this->orders, $this->availability, $this->clock,
        );
        $this->service = new CarService($this->cars);
        $this->inTransaction($this->checkBooking(...));
        $this->inTransaction($this->checkClientCars(...));
        $this->inTransaction($this->checkDuplicatePlate(...));
        $this->inTransaction($this->checkCarValidation(...));
        $this->inTransaction($this->checkSelection(...));
        echo "OK: zapis rezerwacji, kolizje, wycofanie transakcji, własne auta, unikalność rejestracji, walidacja i wybór terminu.\n";
    }

    private function checkBooking(): void
    {
        $now = ($this->clock)();
        $clear = $this->pdo->prepare(
            "UPDATE orders SET status = 'cancelled' WHERE starts_at < :until AND ends_at > :start"
        );
        $clear->execute(['start' => $now->format(DATE_ATOM), 'until' => $now->modify('+7 days')->format(DATE_ATOM)]);
        foreach ($this->services->findAll() as $service) {
            $ids[$service->getName()] = $service->getId();
        }
        $brakes = $ids['Hamulce: klocki przód'];
        $geometry = $ids['Geometria kół'];
        $car = $this->cars->findByOwnerId(1)[0]->getId();
        $other = new Identity(2, 'Drugi klient', 'client');
        [$first, $second] = $this->cars->findByOwnerId(2);
        $request = new ReservationRequest($car, $brakes, '2030-01-07', '09:00', str_repeat('ą', 497) . "a\r\nb", true);

        $before = $this->counts();
        $failure = new RuntimeException('Próba wycofania zapisu.');
        try {
            (new Transaction($this->pdo))->run(function () use ($request, $failure): void {
                $id = $this->booking->book($this->client, $request);
                $this->check(count($this->orders->findStatusHistory($id, 1)) === 1, 'Brak historii przed rollback.');
                throw $failure;
            });
        } catch (RuntimeException $exception) {
            $this->check($exception === $failure, 'Nie przekazano wyjątku operacji.');
        }
        $this->check($this->pdo->inTransaction() && $before === $this->counts(), 'Nie wycofano zlecenia i historii.');

        $id = $this->booking->book($this->client, $request);
        $saved = $this->orders->findByIdForClient($id, 1);
        $this->check($saved?->getStatus() === 'planned' && $saved->getStationNumber() === 1, 'Stan początkowy.');
        $this->check($saved->getStartsAt() == $now->setTime(9, 0) && $saved->getEndsAt() == $now->setTime(11, 0),
            'Nieprawidłowe godziny rezerwacji.');
        $this->check($saved->getMechanicId() === null && $saved->getConfirmedAt() !== null, 'Potwierdzenie.');
        $this->check($saved->getIssue() === str_repeat('ą', 497) . "a\nb", 'Opis 500 znaków po normalizacji.');
        $this->check(array_column($this->orders->findStatusHistory($id, 1), 'status') === ['planned'], 'Historia.');

        $fields = [
            'carId' => (string) $car, 'serviceId' => (string) $brakes, 'day' => '2030-01-07',
            'time' => '09:00', 'description' => '<b>test</b>', 'termsAccepted' => '1',
        ];
        $conflict = $this->refuseBooking($fields, 409);
        $this->check(preg_match('/name="retry" value="([a-f0-9]+)"/', $conflict, $match) === 1,
            'Brak możliwości ponownego wyboru dnia z zachowaniem opisu.');
        $retry = ['retry' => $match[1], 'day' => '2030-01-08', 'serviceId' => (string) $brakes, 'carId' => (string) $car];
        $this->check(str_contains($this->page($retry), '&lt;b&gt;test&lt;/b&gt;'), 'Opis po zmianie dnia.');
        $retry['serviceId'] = (string) $geometry;
        $this->check(!str_contains($this->page($retry), '&lt;b&gt;test&lt;/b&gt;'), 'Opis przy innej usłudze.');
        $this->refuseBooking(['serviceId' => (string) $geometry] + $fields, 409);
        $this->refuseBooking(['carId' => (string) $first->getId()] + $fields, 404);
        $this->refuseBooking(['serviceId' => '999999'] + $fields, 404);

        $next = $this->booking->book($other, new ReservationRequest(
            $first->getId(), $brakes, '2030-01-07', '09:00', '', true,
        ));
        $this->check($this->orders->findByIdForClient($next, 2)?->getStationNumber() === 2, 'Drugi podnośnik.');
        $this->refuseBooking(['carId' => (string) $second->getId()] + $fields, 409, $other);
        foreach (['2030-01-06', '2030-01-13', '2030-01-14'] as $date) {
            $this->refuseBooking(['day' => $date] + $fields, 409);
        }
        $this->refuseBooking(['time' => '06:00'] + $fields, 409);
        foreach ([
            ['time' => ['09:00']], ['time' => '09:30'], ['time' => '24:00'], ['day' => '2030-02-30'],
            ['day' => '2030-1-07'], ['day' => []], ['carId' => '0'], ['serviceId' => ['1']],
            ['termsAccepted' => ['1']], ['description' => str_repeat('ą', 501)],
            ['description' => "a\0b"], ['description' => "\xff"], ['description' => []],
        ] as $invalid) {
            $this->refuseBooking($invalid + $fields, 422);
        }
        unset($fields['termsAccepted']);
        $this->refuseBooking($fields, 422);
    }

    private function counts(): array
    {
        $statement = $this->pdo->prepare('SELECT (SELECT count(*) FROM orders), (SELECT count(*) FROM order_status_history)');
        $statement->execute();

        return $statement->fetch(PDO::FETCH_NUM);
    }

    private function refuseBooking(array $fields, int $status, ?Identity $client = null): string
    {
        $before = $this->counts();
        $previous = $_POST;
        $_POST = $fields + ['csrfToken' => $this->session->csrfToken()];
        http_response_code(200);
        ob_start();
        try {
            $this->controller($client)->store();
            $this->check(http_response_code() === $status, 'Oczekiwano odmowy HTTP ' . $status);
            $html = ob_get_contents();
            if ($status !== 404) {
                $this->check(str_contains($html, 'role="alert"'), 'Brak komunikatu formularza.');
            }
            if ($status === 409) {
                $this->check(str_contains($html, 'Termin nie jest już dostępny. Wybierz inną godzinę.')
                    && str_contains($html, '&lt;b&gt;test&lt;/b&gt;'), 'Komunikat lub opis po konflikcie.');
            }
        } finally {
            ob_end_clean();
            $_POST = $previous;
        }
        $this->check($before === $this->counts(), 'Odmowa zmieniła liczbę zleceń lub historii.');

        return $html;
    }

    private function checkClientCars(): void
    {
        $this->check(count($this->cars->findByOwnerId(1)) === 1, 'Auto klienta 1.');
        $other = $this->cars->findByOwnerId(2);
        $this->check(count($other) === 2 && $other[0]->getId() < $other[1]->getId(), 'Auta klienta 2.');
        $this->page(['carId' => (string) $other[0]->getId()], 404);
        $id = (new UserRepository($this->pdo))->createClient(
            'Nowy Klient', 'auto@example.test', '600 000 111', password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT),
        );
        $this->check($this->cars->findByOwnerId($id) === [], 'Nowe konto ma auto.');
        $new = new Identity($id, 'Nowy Klient', 'client');
        $empty = $this->page([], 200, $new);
        $this->check(str_contains($empty, '/reservation/car') && str_contains($empty, 'name="serviceId"')
            && !str_contains($empty, 'name="time"') && !str_contains($empty, 'name="day"'), 'Wybór bez auta.');
        $explicit = $this->page(['day' => '2030-01-08'], 200, $new);
        $this->check(substr_count($explicit, 'name="day" value="2030-01-08"') === 2,
            'Zachowanie wskazanego dnia przy zmianie usługi i dodawaniu auta.');
        $carId = $this->service->add($new, self::CAR + ['ownerId' => '1']);
        $car = $this->cars->findByOwnerId($id)[0];
        $this->check($car->getId() === $carId && $car->getPlate() === 'KR54AA'
            && $car->getMake() === 'Łada' && $car->getMileage() === 0, 'Zapis własnego auta.');
        $html = $this->page(['carId' => (string) $carId], 200, $new);
        $this->check(str_contains($html, '&lt;b&gt;Test&lt;/b&gt; &quot;A&quot;')
            && !str_contains($html, '<b>Test</b>'), 'Kodowanie modelu.');
    }

    private function checkDuplicatePlate(): void
    {
        $other = new Identity(2, 'Drugi klient', 'client');
        $before = $this->cars->findByOwnerId(1);
        foreach (['kr4x21b', 'KR 4X21B'] as $plate) {
            $this->reject($other, ['plate' => $plate], 409);
        }
        $this->check($before == $this->cars->findByOwnerId(1), 'Zmiana właściciela auta.');
        $this->service->add($this->client, self::CAR);
        $this->reject($other, ['plate' => 'KR54AA'], 409);
    }

    private function checkCarValidation(): void
    {
        foreach ([
            ['make' => []], ['make' => ' '], ['model' => str_repeat('ą', 61)], ['model' => "A\0B"],
            ['plate' => 'KR-123'], ['plate' => '   '], ['plate' => 'ABC1234567890'], ['plate' => "KR\t1"],
            ['mileage' => '-1'], ['mileage' => '2147483648'], ['mileage' => '1e2'],
            ['productionYear' => '1899'], ['productionYear' => '2101'], ['productionYear' => '2000.5'],
        ] as $invalid) {
            $this->reject($this->client, $invalid, 422);
        }
        $this->check(count($this->cars->findByOwnerId(1)) === 1, 'Zapis błędnego auta.');
    }

    private function reject(Identity $client, array $fields, int $status): void
    {
        try {
            $this->service->add($client, $fields + self::CAR);
        } catch (ClientRequestException $error) {
            $this->check($error->getCode() === $status && isset($error->getErrors()[array_key_first($fields)]),
                'Błędny status lub pole.');
            return;
        }
        throw new RuntimeException('Przyjęto błędne dane auta.');
    }

    private function checkSelection(): void
    {
        $this->pdo->exec('CREATE TEMP VIEW orders AS SELECT * FROM public.orders WHERE false');
        foreach (['0', '-1', '+1', '1.2', [], '9999999999999999999999', '999999'] as $id) {
            $this->page(['serviceId' => $id], 404);
        }
        $this->page(['day' => '2030-01-13'], 404);
        $this->page(['time' => []], 404);
        $html = $this->page(['time' => '09:00']);
        $this->check(str_contains($html, 'value="09:00" checked') && str_contains($html, 'maxlength="500"')
            && !str_contains($html, 'stationId'), 'Podpowiedź terminu.');
        $stale = $this->page(['time' => '04:00']);
        $this->check(!preg_match('/name="time"[^>]+checked/', $stale)
            && str_contains($stale, 'niedostępna'), 'Nieaktualna godzina.');
        $this->pdo->exec('CREATE TEMP VIEW opening_hours AS SELECT * FROM public.opening_hours WHERE false');
        $this->check(!str_contains($this->page([]), 'name="time"'), 'Brak harmonogramu.');
        $this->pdo->exec('CREATE TEMP VIEW services AS SELECT * FROM public.services WHERE false');
        $this->check(!str_contains($this->page([]), 'name="time"'), 'Brak usług.');
    }

    private function controller(?Identity $client): ReservationController
    {
        return new ReservationController(
            $client ?? $this->client, $this->session, $this->orders, $this->services,
            $this->cars, $this->service, $this->availability, $this->clock, $this->booking,
        );
    }

    private function page(array $query, int $status = 200, ?Identity $client = null): string
    {
        $controller = $this->controller($client);
        $previous = $_GET;
        $_GET = $query;
        http_response_code(200);
        ob_start();
        try {
            $controller->index();
            $this->check(http_response_code() === $status, 'Nieoczekiwany status formularza.');

            return ob_get_contents();
        } finally {
            ob_end_clean();
            $_GET = $previous;
        }
    }
}

(new ReservationTest())->run();
