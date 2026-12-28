<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class Order
{
    public function __construct(
        private readonly int $carId,
        private readonly string $plate,
        private readonly string $make,
        private readonly string $model,
        private readonly int $clientId,
        private readonly string $clientName,
        private readonly string $clientPhone,
        private readonly int $serviceId,
        private readonly string $serviceName,
        private readonly string $serviceShortName,
        private readonly int $stationId,
        private readonly int $stationNumber,
        private readonly ?int $mechanicId,
        private readonly ?string $mechanicName,
        private readonly DateTimeImmutable $startsAt,
        private readonly DateTimeImmutable $endsAt,
        private readonly DateTimeImmutable $createdAt,
        private readonly ?DateTimeImmutable $confirmedAt,
        private readonly string $status,
        private readonly string $issue,
        private readonly ?string $estimateState,
        private readonly ?int $totalInGrosze,
        private readonly ?int $pendingInGrosze,
        private readonly ?int $declinedInGrosze,
        private readonly ?int $id = null,
    ) {
    }

    public function getNumber(): ?string
    {
        return $this->id === null ? null : self::numberFor($this->id);
    }

    public static function numberFor(int $id): string
    {
        return 'MS-' . $id;
    }

    public function getCarId(): int
    {
        return $this->carId;
    }

    public function getPlate(): string
    {
        return $this->plate;
    }

    public function getMake(): string
    {
        return $this->make;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function getClientId(): int
    {
        return $this->clientId;
    }

    public function getClientName(): string
    {
        return $this->clientName;
    }

    public function getClientPhone(): string
    {
        return $this->clientPhone;
    }

    public function getServiceId(): int
    {
        return $this->serviceId;
    }

    public function getServiceName(): string
    {
        return $this->serviceName;
    }

    public function getServiceShortName(): string
    {
        return $this->serviceShortName;
    }

    public function getStationId(): int
    {
        return $this->stationId;
    }

    public function getStationNumber(): int
    {
        return $this->stationNumber;
    }

    public function getMechanicId(): ?int
    {
        return $this->mechanicId;
    }

    public function getMechanicName(): ?string
    {
        return $this->mechanicName;
    }

    public function getStartsAt(): DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getEndsAt(): DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getConfirmedAt(): ?DateTimeImmutable
    {
        return $this->confirmedAt;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getIssue(): string
    {
        return $this->issue;
    }

    public function getEstimateState(): ?string
    {
        return $this->estimateState;
    }

    public function getTotalInGrosze(): ?int
    {
        return $this->totalInGrosze;
    }

    public function getPendingInGrosze(): ?int
    {
        return $this->pendingInGrosze;
    }

    public function getDeclinedInGrosze(): ?int
    {
        return $this->declinedInGrosze;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
