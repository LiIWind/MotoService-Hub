<?php

declare(strict_types=1);

use App\Model\ReservationSlot;
use App\Model\Service;
use App\Repository\CarRepository;
use App\Repository\OpeningHoursRepository;
use App\Repository\OrderRepository;
use App\Repository\ServiceRepository;
use App\Repository\StationRepository;
use App\Service\AvailabilityService;

require __DIR__ . '/IntegrationTest.php';

final class AvailabilityTest extends IntegrationTest
{
    private readonly DateTimeImmutable $monday;
    private readonly AvailabilityService $availability;
    private readonly OrderRepository $orders;
    private readonly Service $brakes;
    private readonly Service $oil;
    private readonly Service $alignment;
    private readonly int $car;
    private readonly int $otherCar;
    private array $stations = [];

    public function run(): void
    {
        $this->monday = new DateTimeImmutable('2030-01-07 06:30', new DateTimeZone('Europe/Warsaw'));
        $repository = new ServiceRepository($this->pdo);
        $services = [];
        foreach ($repository->findAll() as $service) {
            $services[$service->getName()] = $service;
        }
        $this->check(count($services) === $repository->countAll(), 'Niepełny katalog usług.');
        $this->brakes = $services['Hamulce: klocki przód'];
        $this->oil = $services['Wymiana oleju i filtrów'];
        $this->alignment = $services['Geometria kół'];
        $stations = new StationRepository($this->pdo);
        foreach ($stations->findAll() as $station) {
            $this->stations[$station->getNumber()] = $station->getId();
        }
        $cars = (new CarRepository($this->pdo))->findGroupedByClient();
        $this->car = $cars[1][0]->getId();
        $this->otherCar = $cars[2][0]->getId();
        $this->orders = new OrderRepository($this->pdo);
        $this->availability = new AvailabilityService(new OpeningHoursRepository($this->pdo), $stations, $this->orders);

        $this->emptyWeek($this->checkOpeningHours(...));
        $this->emptyWeek($this->checkContinuousSlot(...));
        $this->emptyWeek($this->checkBoundaries(...));
        $this->emptyWeek($this->checkCarConflict(...));
        $this->emptyWeek($this->checkUnavailable(...));
        echo "OK: dni otwarcia, zmiana czasu, ciągłość stanowiska i kolizje auta.\n";
    }

    private function emptyWeek(callable $scenario): void
    {
        $this->inTransaction(function () use ($scenario): void {
            // Lokalna tabela i własna sekwencja uniezależniają test od daty wczytania danych demo.
            $this->pdo->exec('CREATE TEMP TABLE orders (LIKE public.orders INCLUDING DEFAULTS INCLUDING IDENTITY)');
            $scenario();
        });
    }

    private function checkOpeningHours(): void
    {
        $slots = $this->availability->slots($this->brakes, $this->car, $this->monday);
        $this->check(array_keys($slots) === [
            '2030-01-07', '2030-01-08', '2030-01-09', '2030-01-10', '2030-01-11', '2030-01-12',
        ], 'Sześć dni od poniedziałku.');
        $monday = $slots['2030-01-07'];
        $hours = array_map(static fn (ReservationSlot $slot): int => (int) $slot->getStart()->format('G'), $monday);
        $this->check($hours === range(7, 16), 'Kolejność i unikalność godzin.');
        $this->check($monday[2]->getEnd() == $this->monday->setTime(11, 0)
            && $monday[2]->getStationIds() === [$this->stations[1], $this->stations[2]], 'Dwa podnośniki 09–11.');

        $later = $this->availability->slots($this->brakes, $this->car, $this->monday->setTime(9, 0))['2030-01-07'];
        $this->check(count($later) === 7 && $later[0]->getStart()->format('H:i') === '10:00'
            && $later[6]->getEnd()->format('H:i') === '18:00', 'Granice dnia roboczego.');
        $this->check($this->availability->slots($this->brakes, $this->car, $this->monday->setTime(16, 0))
            ['2030-01-07'] === [], 'Otwarty dzień bez wolnych godzin.');

        $saturday = $this->monday->modify('+5 days');
        $weekend = $this->availability->slots($this->oil, $this->car, $saturday);
        $this->check(count($weekend['2030-01-12']) === 6 && count($slots['2030-01-12']) === 5
            && array_keys($weekend)[1] === '2030-01-14', 'Sobota i pominięcie niedzieli.');
        $days = $this->availability->days($saturday->setDate(2030, 3, 30));
        $this->check($days['2030-03-30']->getClosesAt()->format('H:i P') === '14:00 +01:00'
            && $days['2030-04-01']->getOpensAt()->format('H:i P') === '07:00 +02:00', 'Zmiana czasu.');
    }

    private function checkContinuousSlot(): void
    {
        $this->book(1, 9, $this->otherCar);
        $this->book(2, 10, $this->otherCar);
        $this->check($this->atNine($this->car) === null, 'Nie wolno zmieniać stanowiska w trakcie usługi.');
    }

    private function checkBoundaries(): void
    {
        $this->book(1, 8, $this->car);
        $this->book(1, 11, $this->car);
        $this->book(1, 9, $this->car, 'cancelled');
        $this->book(2, 9, $this->otherCar, 'picked_up');
        $this->check($this->atNine($this->car)?->getStationIds() === [$this->stations[1]], 'Granice i statusy.');
        $public = $this->orders->findOccupancy($this->monday->setTime(9, 0), $this->monday->setTime(11, 0), null);
        $this->check(count($public) === 1 && $public[0]['blocksCar'] === false
            && $public[0]['shortName'] === $this->oil->getShortName()
            && count($public[0]) === 5, 'Minimalny zakres publicznej zajętości.');
    }

    private function checkCarConflict(): void
    {
        $this->book(3, 9, $this->car);
        $this->check($this->atNine($this->car) === null, 'To samo auto na geometrii.');
        $this->check($this->atNine($this->otherCar)?->getStationIds() === [$this->stations[1], $this->stations[2]],
            'Geometria innego auta nie blokuje podnośników.');
    }

    private function checkUnavailable(): void
    {
        $long = new Service('Test', 'Test', '', 'lift', 100, 661, false);
        $empty = array_fill_keys(array_keys($this->availability->days($this->monday)), []);
        $this->check($this->availability->slots($long, $this->car, $this->monday) === $empty, 'Za długa usługa.');
        $this->pdo->exec("CREATE TEMP VIEW stations AS SELECT * FROM public.stations WHERE type <> 'lift'");
        $this->check($this->availability->slots($this->oil, $this->car, $this->monday) === $empty, 'Brak podnośników.');
        $this->pdo->exec('CREATE TEMP VIEW opening_hours AS SELECT * FROM public.opening_hours WHERE false');
        $this->check($this->availability->days($this->monday) === []
            && $this->availability->slots($this->oil, $this->car, $this->monday) === [], 'Brak harmonogramu.');
    }

    private function atNine(int $carId): ?ReservationSlot
    {
        foreach ($this->availability->slots($this->brakes, $carId, $this->monday)['2030-01-07'] as $slot) {
            if ($slot->getStart()->format('H:i') === '09:00') {
                return $slot;
            }
        }

        return null;
    }

    private function book(int $number, int $hour, int $carId, string $status = 'planned'): void
    {
        $start = $this->monday->setTime($hour, 0);
        $statement = $this->pdo->prepare(<<<'SQL'
            INSERT INTO orders (station_id, service_id, car_id, starts_at, ends_at, status)
            VALUES (:station, :service, :car, :start, :end, :status)
            SQL);
        $statement->execute([
            'station' => $this->stations[$number],
            'service' => ($number === 3 ? $this->alignment : $this->oil)->getId(),
            'car' => $carId,
            'start' => $start->format(DATE_ATOM),
            'end' => $start->modify('+1 hour')->format(DATE_ATOM),
            'status' => $status,
        ]);
    }
}

(new AvailabilityTest())->run();
