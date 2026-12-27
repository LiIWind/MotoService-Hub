<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\ReservationSlot;
use App\Model\Service;
use App\Repository\OpeningHoursRepository;
use App\Repository\OrderRepository;
use App\Repository\StationRepository;
use App\WorkshopCalendar;
use DateInterval;
use DateTimeImmutable;

final class AvailabilityService
{
    private const BOOKING_DAYS = 6;

    public function __construct(
        private readonly OpeningHoursRepository $hours,
        private readonly StationRepository $stations,
        private readonly OrderRepository $orders,
    ) {
    }

    /** @return array<string, WorkshopCalendar> */
    public function days(DateTimeImmutable $now): array
    {
        $schedule = $this->hours->findAll();
        $days = [];
        $date = $now;
        for ($i = 0; $i < self::BOOKING_DAYS; $i++) {
            $calendar = WorkshopCalendar::forDate($date, $schedule);
            if ($calendar === null) {
                break;
            }
            $day = $calendar->getDay();
            $days[$day->format('Y-m-d')] = $calendar;
            $date = $day->modify('+1 day');
        }

        return $days;
    }

    public function publicBoard(WorkshopCalendar $calendar, DateTimeImmutable $now): array
    {
        $hours = $calendar->hourLabels();
        $occupancy = $this->orders->findOccupancy($calendar->getOpensAt(), $calendar->getClosesAt(), null);
        $busy = [];
        foreach ($occupancy as $entry) {
            $block = $calendar->bookingSlot($entry['start'], $entry['end']);
            if ($block !== null) {
                // Linie siatki kalendarza zaczynają się od 1, indeksy godzin od 0.
                $busy[$entry['stationId']][$block['start'] - 1] = [
                    'hours' => $block['end'] - $block['start'],
                    'job' => $entry['shortName'],
                ];
            }
        }

        $stations = [];
        $freeHours = 0;
        foreach ($this->stations->findAll() as $station) {
            $slots = $this->stationSlots($calendar, $busy[$station->getId()] ?? [], $now);
            $freeHours += count(array_filter($slots, static fn (array $slot): bool => $slot['status'] === 'free'));
            $stations[] = [
                'name' => 'Stanowisko ' . $station->getNumber(),
                'equipment' => self::equipmentName($station->getType()),
                'slots' => $slots,
            ];
        }

        return ['boardHours' => $hours, 'stations' => $stations, 'freeHours' => $freeHours];
    }

    public static function equipmentName(string $type): string
    {
        return match ($type) {
            'lift' => 'podnośnik kolumnowy',
            'alignment' => 'geometria kół',
            'tyres' => 'opony i diagnostyka',
        };
    }

    private function stationSlots(WorkshopCalendar $calendar, array $busy, DateTimeImmutable $now): array
    {
        $slots = [];
        $start = $calendar->getOpensAt();
        $column = 0;
        while ($start < $calendar->getClosesAt()) {
            $block = $busy[$column] ?? null;
            $hours = $block['hours'] ?? 1;
            $end = $start->add(new DateInterval("PT{$hours}H"));
            $slot = [
                'start' => $start->format('H:i'),
                'end' => $end->format('H:i'),
                'hours' => $hours,
                'status' => $block !== null ? 'busy' : ($start > $now ? 'free' : 'unavailable'),
            ];
            if ($block !== null) {
                $slot['job'] = $block['job'];
            }
            $slots[] = $slot;
            $column += $hours;
            $start = $end;
        }

        return $slots;
    }

    /** @return array<string, list<ReservationSlot>> */
    public function slots(Service $service, int $carId, DateTimeImmutable $now): array
    {
        $days = $this->days($now);
        if ($days === []) {
            return [];
        }

        $candidates = [];
        foreach ($this->stations->findAll() as $station) {
            if ($station->getType() === $service->getStationType()) {
                $candidates[$station->getId()] = true;
            }
        }
        $slots = array_fill_keys(array_keys($days), []);
        if ($candidates === []) {
            return $slots;
        }

        $occupancy = $this->orders->findOccupancy(
            $days[array_key_first($days)]->getOpensAt(),
            $days[array_key_last($days)]->getClosesAt(),
            $carId,
        );
        $hours = intdiv($service->getDurationMinutes() + 59, 60);
        $duration = new DateInterval("PT{$hours}H");
        $hour = new DateInterval('PT1H');
        foreach ($days as $date => $day) {
            for ($start = $day->getOpensAt(); $start < $day->getClosesAt(); $start = $start->add($hour)) {
                if ($start <= $now) {
                    continue;
                }
                $end = $start->add($duration);
                if ($end > $day->getClosesAt()) {
                    break;
                }
                $free = $this->freeStations($candidates, $occupancy, $start, $end);
                if ($free !== []) {
                    $slots[$date][] = new ReservationSlot($start, $end, $free);
                }
            }
        }

        return $slots;
    }

    /** @param array<int, true> $candidates ID stanowisk w kolejności ich numerów.
     *  @return list<int>
     */
    private function freeStations(
        array $candidates,
        array $occupancy,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
    ): array {
        foreach ($occupancy as $booking) {
            if ($booking['start'] < $end && $booking['end'] > $start) {
                // Auto może być zajęte także na stanowisku innego typu.
                if ($booking['blocksCar']) {
                    return [];
                }
                unset($candidates[$booking['stationId']]);
            }
        }

        return array_keys($candidates);
    }
}
