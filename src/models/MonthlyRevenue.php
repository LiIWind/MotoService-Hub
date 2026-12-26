<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class MonthlyRevenue
{
    public function __construct(
        private readonly DateTimeImmutable $month,
        private readonly int $revenueInGrosze,
        private readonly int $completedOrders,
        private readonly int $averageOrderInGrosze,
        private readonly int $cancelledOrders,
    ) {
    }

    public function getMonth(): DateTimeImmutable
    {
        return $this->month;
    }

    public function getRevenueInGrosze(): int
    {
        return $this->revenueInGrosze;
    }

    public function getCompletedOrders(): int
    {
        return $this->completedOrders;
    }

    public function getAverageOrderInGrosze(): int
    {
        return $this->averageOrderInGrosze;
    }

    public function getCancelledOrders(): int
    {
        return $this->cancelledOrders;
    }
}
