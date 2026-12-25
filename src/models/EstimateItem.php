<?php

declare(strict_types=1);

namespace App\Model;

final class EstimateItem
{
    public function __construct(
        private readonly string $label,
        private readonly int $amountInGrosze,
        private readonly string $decision,
        private readonly ?int $id = null,
    ) {
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getAmountInGrosze(): int
    {
        return $this->amountInGrosze;
    }

    public function getDecision(): string
    {
        return $this->decision;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
