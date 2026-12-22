<?php

declare(strict_types=1);

namespace App\Model;

final class Service
{
    public function __construct(
        private readonly string $name,
        private readonly string $description,
        private readonly string $stationType,
        private readonly int $basePriceInGrosze,
        private readonly int $durationMinutes,
        private readonly ?int $id = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getStationType(): string
    {
        return $this->stationType;
    }

    public function getBasePriceInGrosze(): int
    {
        return $this->basePriceInGrosze;
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }
}
