<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class ReservationSlot
{
    /** @param non-empty-list<int> $stationIds */
    public function __construct(
        private DateTimeImmutable $start,
        private DateTimeImmutable $end,
        private array $stationIds,
    ) {
        if ($end <= $start) {
            throw new InvalidArgumentException('Koniec terminu musi wypadać po jego początku.');
        }
        if ($stationIds === [] || !array_is_list($stationIds)) {
            throw new InvalidArgumentException('Termin wymaga listy dostępnych stanowisk.');
        }
        foreach ($stationIds as $id) {
            if (!is_int($id) || $id < 1) {
                throw new InvalidArgumentException('Nieprawidłowy identyfikator stanowiska.');
            }
        }
    }

    public function getStart(): DateTimeImmutable
    {
        return $this->start;
    }

    public function getEnd(): DateTimeImmutable
    {
        return $this->end;
    }

    /** @return non-empty-list<int> */
    public function getStationIds(): array
    {
        return $this->stationIds;
    }
}
