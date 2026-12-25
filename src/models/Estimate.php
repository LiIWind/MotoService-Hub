<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class Estimate
{
    /** @param list<EstimateItem> $items */
    public function __construct(
        private readonly int $orderId,
        private readonly string $note,
        private readonly ?DateTimeImmutable $sentAt,
        private readonly DateTimeImmutable $updatedAt,
        private readonly array $items,
    ) {
    }

    public function getOrderId(): int
    {
        return $this->orderId;
    }

    public function getNote(): string
    {
        return $this->note;
    }

    public function getSentAt(): ?DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** @return list<EstimateItem> */
    public function getItems(): array
    {
        return $this->items;
    }
}
