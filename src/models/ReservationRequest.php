<?php

declare(strict_types=1);

namespace App\Model;

final readonly class ReservationRequest
{
    public function __construct(
        private int $carId,
        private int $serviceId,
        private string $day,
        private string $time,
        private string $description,
        private bool $termsAccepted,
    ) {
    }

    public function getCarId(): int
    {
        return $this->carId;
    }

    public function getServiceId(): int
    {
        return $this->serviceId;
    }

    public function getDay(): string
    {
        return $this->day;
    }

    public function getTime(): string
    {
        return $this->time;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function hasAcceptedTerms(): bool
    {
        return $this->termsAccepted;
    }
}
