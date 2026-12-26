<?php

declare(strict_types=1);

namespace App\Model;

final class OpeningHours
{
    public function __construct(
        private readonly int $weekday,
        private readonly int $openingHour,
        private readonly int $closingHour,
    ) {
    }

    public function getWeekday(): int
    {
        return $this->weekday;
    }

    public function getOpeningHour(): int
    {
        return $this->openingHour;
    }

    public function getClosingHour(): int
    {
        return $this->closingHour;
    }
}
