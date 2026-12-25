<?php

declare(strict_types=1);

namespace App\Model;

final class Car
{
    public function __construct(
        private readonly int $ownerId,
        private readonly string $plate,
        private readonly string $make,
        private readonly string $model,
        private readonly int $productionYear,
        private readonly int $mileage,
        private readonly ?int $id = null,
    ) {
    }

    public function getOwnerId(): int
    {
        return $this->ownerId;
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

    public function getProductionYear(): int
    {
        return $this->productionYear;
    }

    public function getMileage(): int
    {
        return $this->mileage;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
