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
