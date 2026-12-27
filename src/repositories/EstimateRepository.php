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

    public function lockClientItem(int $orderId, int $itemId, int $clientId): ?array
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                SELECT o.status, e.sent_at, e.updated_at, i.amount, i.decision
                FROM orders o
                JOIN cars c ON c.id = o.car_id
                JOIN estimates e ON e.order_id = o.id
                JOIN estimate_items i ON i.order_id = e.order_id
                WHERE o.id = :order_id AND i.id = :item_id AND c.owner_id = :client_id
                FOR UPDATE OF o, e, i
                SQL);
            $statement->execute(['order_id' => $orderId, 'item_id' => $itemId, 'client_id' => $clientId]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zablokować pozycji kosztorysu.', previous: $exception);
        }

        return $row === false ? null : [
            'status' => $row['status'],
            'sentAt' => $row['sent_at'] === null ? null : $this->workshopTime($row['sent_at']),
            'updatedAt' => $this->workshopTime($row['updated_at']),
            'amount' => (int) $row['amount'],
            'decision' => $row['decision'],
        ];
    }

    public function decidePending(int $orderId, int $itemId, string $newDecision): bool
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                UPDATE estimate_items SET decision = :decision
                WHERE order_id = :order_id AND id = :item_id AND decision = 'pending'
                SQL);
            $statement->execute(['order_id' => $orderId, 'item_id' => $itemId, 'decision' => $newDecision]);
            if ($statement->rowCount() !== 1) {
                return false;
            }
            $this->pdo->prepare('UPDATE estimates SET updated_at = clock_timestamp() WHERE order_id = :id')
                ->execute(['id' => $orderId]);

            return true;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zapisać decyzji klienta.', previous: $exception);
        }
    }

    private function workshopTime(string $timestamp): DateTimeImmutable
    {
        return (new DateTimeImmutable($timestamp))->setTimezone(new DateTimeZone('Europe/Warsaw'));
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

        // LEFT JOIN zachowuje także nagłówek kosztorysu bez pozycji.
        return new Estimate(
            orderId: (int) $header['order_id'],
            note: $header['note'],
            sentAt: $header['sent_at'] === null ? null : $this->workshopTime($header['sent_at']),
            updatedAt: $this->workshopTime($header['updated_at']),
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
