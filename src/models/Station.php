<?php

declare(strict_types=1);

namespace App\Model;

final class Station
{
    public function __construct(
        private readonly int $number,
        private readonly string $type,
        private readonly ?int $id = null,
    ) {
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
