<?php

declare(strict_types=1);

namespace App;

use App\Model\OpeningHours;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

final class WorkshopCalendar
{
    private readonly DateTimeImmutable $opensAt;
    private readonly DateTimeImmutable $closesAt;

    private function __construct(private readonly DateTimeImmutable $day, OpeningHours $hours)
    {
        $this->opensAt = $day->setTime($hours->getOpeningHour(), 0);
        $this->closesAt = $day->setTime($hours->getClosingHour(), 0);
    }

    /** @param list<OpeningHours> $schedule */
    public static function forDate(DateTimeImmutable $date, array $schedule): ?self
    {
        $day = $date->setTimezone(new DateTimeZone('Europe/Warsaw'))->setTime(0, 0);
        $byWeekday = [];
        foreach ($schedule as $hours) {
            $byWeekday[$hours->getWeekday()] = $hours;
        }

        for ($offset = 0; $offset < 7; $offset++) {
            $hours = $byWeekday[(int) $day->format('N')] ?? null;
            if ($hours !== null) {
                return new self($day, $hours);
            }
            $day = $day->modify('+1 day');
        }

        return null;
    }

    public function getDay(): DateTimeImmutable
    {
        return $this->day;
    }

    public function getOpensAt(): DateTimeImmutable
    {
        return $this->opensAt;
    }

    public function getClosesAt(): DateTimeImmutable
    {
        return $this->closesAt;
    }

    /** @return list<string> */
    public function hourLabels(): array
    {
        $labels = [];
        $step = new DateInterval('PT1H');
        for ($hour = $this->opensAt; $hour < $this->closesAt; $hour = $hour->add($step)) {
            $labels[] = $hour->format('G:i');
        }

        return $labels;
    }

    public function hoursLabel(): string
    {
        return $this->opensAt->format('G:i') . '–' . $this->closesAt->format('G:i');
    }

    public function timeMarker(DateTimeImmutable $now): ?float
    {
        if ($now < $this->opensAt || $now >= $this->closesAt) {
            return null;
        }

        return ($now->getTimestamp() - $this->opensAt->getTimestamp())
            / ($this->closesAt->getTimestamp() - $this->opensAt->getTimestamp());
    }

    /** @return array{start: int, end: int, hours: string}|null */
    public function bookingSlot(DateTimeImmutable $start, DateTimeImmutable $end): ?array
    {
        $start = max($start, $this->opensAt);
        $end = min($end, $this->closesAt);
        if ($end <= $start) {
            return null;
        }

        // Terminy i godziny otwarcia w bazie są pełnymi godzinami. Linie siatki zaczynają się od 1.
        return [
            'start' => 1 + intdiv($start->getTimestamp() - $this->opensAt->getTimestamp(), 3600),
            'end' => 1 + intdiv($end->getTimestamp() - $this->opensAt->getTimestamp(), 3600),
            'hours' => $start->format('G:i') . '–' . $end->format('G:i'),
        ];
    }
}
