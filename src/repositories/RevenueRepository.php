<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\MonthlyRevenue;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;

final class RevenueRepository
{
    private readonly DateTimeZone $timezone;

    public function __construct(private readonly PDO $pdo)
    {
        $this->timezone = new DateTimeZone('Europe/Warsaw');
    }

    /** @return list<MonthlyRevenue> Od najstarszego miesiąca do bieżącego włącznie. */
    public function findLastTwelveMonths(DateTimeImmutable $asOf): array
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                WITH months AS (
                    SELECT (CAST(:month AS date) - n * INTERVAL '1 month')::date AS month
                    FROM generate_series(0, 11) AS series(n)
                )
                SELECT m.month,
                       COALESCE(r.revenue, 0) AS revenue,
                       COALESCE(r.completed_orders, 0) AS completed_orders,
                       COALESCE(r.average_order, 0) AS average_order,
                       COALESCE(r.cancelled_orders, 0) AS cancelled_orders
                FROM months m
                LEFT JOIN v_monthly_revenue r ON r.month = m.month
                ORDER BY m.month
                SQL);
            $statement->execute(['month' => $asOf->setTimezone($this->timezone)->format('Y-m-01')]);

            return array_map($this->mapRowToMonthlyRevenue(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać przychodów.', previous: $exception);
        }
    }

    private function mapRowToMonthlyRevenue(array $row): MonthlyRevenue
    {
        return new MonthlyRevenue(
            month: new DateTimeImmutable($row['month'], $this->timezone),
            revenueInGrosze: (int) $row['revenue'],
            completedOrders: (int) $row['completed_orders'],
            averageOrderInGrosze: (int) $row['average_order'],
            cancelledOrders: (int) $row['cancelled_orders'],
        );
    }
}
