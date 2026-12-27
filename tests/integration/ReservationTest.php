<?php

declare(strict_types=1);

use App\Controller\ReservationController;
use App\Model\Identity;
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
        $this->service = new CarService($this->cars);
        $this->inTransaction($this->checkClientCars(...));
        $this->inTransaction($this->checkDuplicatePlate(...));
        $this->inTransaction($this->checkCarValidation(...));
        $this->inTransaction($this->checkSelection(...));
        echo "OK: własne auta, unikalność rejestracji, walidacja i wybór terminu.\n";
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
            $this->cars, $this->service, $this->availability, $this->clock,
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
