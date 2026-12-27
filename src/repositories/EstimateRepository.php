<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\Estimate;
use App\Model\EstimateItem;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;

final class EstimateRepository
{
    private const SELECT_ESTIMATE = <<<'SQL'
        SELECT e.order_id, e.note, e.sent_at, e.updated_at,
               i.id, i.label, i.amount, i.decision
        FROM estimates e
        LEFT JOIN estimate_items i ON i.order_id = e.order_id
        SQL;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByOrderId(int $orderId): ?Estimate
    {
        return $this->fetchEstimate('WHERE e.order_id = :order_id', ['order_id' => $orderId]);
    }

    public function findSentForClient(int $orderId, int $clientId): ?Estimate
    {
        return $this->fetchEstimate(
            'JOIN orders o ON o.id = e.order_id
             JOIN cars c ON c.id = o.car_id
             WHERE e.order_id = :order_id AND c.owner_id = :client_id AND e.sent_at IS NOT NULL',
            ['order_id' => $orderId, 'client_id' => $clientId],
        );
    }

    private function fetchEstimate(string $clause, array $parameters): ?Estimate
    {
        try {
            $statement = $this->pdo->prepare(self::SELECT_ESTIMATE . ' ' . $clause . ' ORDER BY i.position');
            $statement->execute($parameters);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać kosztorysu.', previous: $exception);
        }

        if ($rows === []) {
            return null;
        }

        $header = $rows[0];
        $timezone = new DateTimeZone('Europe/Warsaw');

        // LEFT JOIN zachowuje także nagłówek kosztorysu bez pozycji.
        return new Estimate(
            orderId: (int) $header['order_id'],
            note: $header['note'],
            sentAt: $header['sent_at'] === null ? null : (new DateTimeImmutable($header['sent_at']))->setTimezone($timezone),
            updatedAt: (new DateTimeImmutable($header['updated_at']))->setTimezone($timezone),
            items: $header['id'] === null ? [] : array_map($this->mapRowToItem(...), $rows),
        );
    }

    private function mapRowToItem(array $row): EstimateItem
    {
        return new EstimateItem(
            label: $row['label'],
            amountInGrosze: (int) $row['amount'],
            decision: $row['decision'],
            id: (int) $row['id'],
        );
    }
}
