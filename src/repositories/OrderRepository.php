<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\Order;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;

final class OrderRepository
{
    private const SELECT_ORDER = <<<'SQL'
        SELECT o.id, o.starts_at, o.ends_at, o.status, o.issue,
               o.car_id, c.plate, c.make, c.model,
               c.owner_id, client.name AS client_name, client.phone AS client_phone,
               o.service_id, service.name AS service_name, service.short_name,
               o.station_id, station.number AS station_number,
               o.mechanic_id, mechanic.name AS mechanic_name,
               totals.state, totals.total, totals.pending, totals.declined
        FROM orders o
        JOIN cars c ON c.id = o.car_id
        JOIN users client ON client.id = c.owner_id
        JOIN services service ON service.id = o.service_id
        JOIN stations station ON station.id = o.station_id
        LEFT JOIN users mechanic ON mechanic.id = o.mechanic_id
        LEFT JOIN v_estimate_totals totals ON totals.order_id = o.id
        SQL;

    private readonly DateTimeZone $timezone;

    public function __construct(private readonly PDO $pdo)
    {
        $this->timezone = new DateTimeZone('Europe/Warsaw');
    }

    public function findById(int $id): ?Order
    {
        $orders = $this->fetchOrders('WHERE o.id = :id', ['id' => $id]);

        return $orders[0] ?? null;
    }

    /** @return list<Order> */
    public function findAll(): array
    {
        return $this->fetchOrders('ORDER BY o.starts_at, station.number, o.id');
    }

    /** @return list<Order> */
    public function findByClient(int $clientId): array
    {
        return $this->fetchOrders(
            'WHERE c.owner_id = :client_id ORDER BY o.starts_at DESC, station.number, o.id',
            ['client_id' => $clientId],
        );
    }

    /** @return list<Order> */
    public function findWithEstimate(): array
    {
        return $this->fetchOrders(
            'JOIN estimates e ON e.order_id = o.id ORDER BY e.updated_at DESC, o.id DESC',
        );
    }

    /** @return list<Order> */
    public function findForDay(DateTimeImmutable $day): array
    {
        $start = $day->setTimezone($this->timezone)->setTime(0, 0);

        return $this->fetchOrders(
            'WHERE o.starts_at < :next_day AND o.ends_at > :start
             ORDER BY o.starts_at, station.number, o.id',
            [
                'start' => $start->format(DATE_ATOM),
                'next_day' => $start->modify('+1 day')->format(DATE_ATOM),
            ],
        );
    }

    /** @return list<array{path: string, alt: string}> */
    public function findPhotos(int $orderId): array
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT path, alt FROM order_photos WHERE order_id = :order_id ORDER BY created_at, id'
            );
            $statement->execute(['order_id' => $orderId]);

            return $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać zdjęć zlecenia.', previous: $exception);
        }
    }

    public function findLastStatusChange(int $orderId): ?DateTimeImmutable
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT changed_at FROM order_status_history WHERE order_id = :order_id ORDER BY id DESC LIMIT 1'
            );
            $statement->execute(['order_id' => $orderId]);
            $changedAt = $statement->fetchColumn();

            return $changedAt === false ? null : (new DateTimeImmutable($changedAt))->setTimezone($this->timezone);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać historii zlecenia.', previous: $exception);
        }
    }

    /** @return list<Order> */
    private function fetchOrders(string $clause, array $parameters = []): array
    {
        try {
            $statement = $this->pdo->prepare(self::SELECT_ORDER . ' ' . $clause);
            $statement->execute($parameters);

            return array_map($this->mapRowToOrder(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać zleceń.', previous: $exception);
        }
    }

    private function mapRowToOrder(array $row): Order
    {
        return new Order(
            carId: (int) $row['car_id'],
            plate: $row['plate'],
            make: $row['make'],
            model: $row['model'],
            clientId: (int) $row['owner_id'],
            clientName: $row['client_name'],
            clientPhone: $row['client_phone'],
            serviceId: (int) $row['service_id'],
            serviceName: $row['service_name'],
            serviceShortName: $row['short_name'],
            stationId: (int) $row['station_id'],
            stationNumber: (int) $row['station_number'],
            mechanicId: $row['mechanic_id'] === null ? null : (int) $row['mechanic_id'],
            mechanicName: $row['mechanic_name'],
            startsAt: (new DateTimeImmutable($row['starts_at']))->setTimezone($this->timezone),
            endsAt: (new DateTimeImmutable($row['ends_at']))->setTimezone($this->timezone),
            status: $row['status'],
            issue: $row['issue'],
            estimateState: $row['state'],
            totalInGrosze: $row['total'] === null ? null : (int) $row['total'],
            pendingInGrosze: $row['pending'] === null ? null : (int) $row['pending'],
            declinedInGrosze: $row['declined'] === null ? null : (int) $row['declined'],
            id: (int) $row['id'],
        );
    }
}
