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
               o.created_at, o.confirmed_at,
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
        SQL;

    private const JOIN_TOTALS = ' LEFT JOIN v_estimate_totals totals ON totals.order_id = o.id';

    private readonly DateTimeZone $timezone;

    public function __construct(private readonly PDO $pdo)
    {
        $this->timezone = new DateTimeZone('Europe/Warsaw');
    }

    public function tryCreateReservation(
        int $carId,
        int $serviceId,
        int $stationId,
        DateTimeImmutable $start,
        DateTimeImmutable $end,
        string $issue,
    ): ?int {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                INSERT INTO orders (car_id, service_id, station_id, starts_at, ends_at, issue, confirmed_at)
                VALUES (:car_id, :service_id, :station_id, :start, :end, :issue, CURRENT_TIMESTAMP)
                ON CONFLICT ON CONSTRAINT orders_station_overlap DO NOTHING
                RETURNING id
                SQL);
            $statement->execute([
                'car_id' => $carId,
                'service_id' => $serviceId,
                'station_id' => $stationId,
                'start' => $start->format(DATE_ATOM),
                'end' => $end->format(DATE_ATOM),
                'issue' => $issue,
            ]);
            $id = $statement->fetchColumn();

            return $id === false ? null : (int) $id;
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się zapisać rezerwacji.', previous: $exception);
        }
    }

    public function resumeIfDecided(int $orderId): void
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                UPDATE orders o SET status = 'in_progress'
                WHERE o.id = :order_id AND o.status = 'waiting'
                  AND NOT EXISTS (
                      SELECT 1 FROM estimate_items i WHERE i.order_id = o.id AND i.decision = 'pending'
                  )
                SQL);
            $statement->execute(['order_id' => $orderId]);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się wznowić zlecenia.', previous: $exception);
        }
    }

    public function findById(int $id): ?Order
    {
        $orders = $this->fetchOrders('WHERE o.id = :id', ['id' => $id]);

        return $orders[0] ?? null;
    }

    public function findByIdForClient(int $orderId, int $clientId): ?Order
    {
        $orders = $this->fetchOrders(
            'WHERE o.id = :order_id AND c.owner_id = :client_id',
            ['order_id' => $orderId, 'client_id' => $clientId],
            hideDrafts: true,
        );

        return $orders[0] ?? null;
    }

    /** @return list<array{status: string, changedAt: DateTimeImmutable}> */
    public function findStatusHistory(int $orderId, int $clientId): array
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                SELECT history.status, history.changed_at
                FROM order_status_history history
                JOIN orders o ON o.id = history.order_id
                JOIN cars c ON c.id = o.car_id
                WHERE o.id = :order_id AND c.owner_id = :client_id
                ORDER BY history.id
                SQL);
            $statement->execute(['order_id' => $orderId, 'client_id' => $clientId]);

            return array_map(fn (array $row): array => [
                'status' => $row['status'],
                'changedAt' => $this->workshopTime($row['changed_at']),
            ], $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać historii zlecenia.', previous: $exception);
        }
    }

    /** @return array{path: string, alt: string, createdAt: DateTimeImmutable}|null */
    public function findMechanicPhoto(int $orderId, int $clientId): ?array
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                SELECT p.path, p.alt, p.created_at
                FROM order_photos p
                JOIN orders o ON o.id = p.order_id AND p.uploaded_by = o.mechanic_id
                JOIN cars c ON c.id = o.car_id
                WHERE o.id = :order_id AND c.owner_id = :client_id
                ORDER BY p.created_at DESC, p.id DESC
                LIMIT 1
                SQL);
            $statement->execute(['order_id' => $orderId, 'client_id' => $clientId]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            return $row === false ? null : [
                'path' => $row['path'],
                'alt' => $row['alt'],
                'createdAt' => $this->workshopTime($row['created_at']),
            ];
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać zdjęcia mechanika.', previous: $exception);
        }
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

    /** @return list<array{stationId: int, start: DateTimeImmutable, end: DateTimeImmutable, shortName: string, blocksCar: bool}> */
    public function findOccupancy(DateTimeImmutable $from, DateTimeImmutable $until, ?int $carId): array
    {
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                SELECT o.station_id, o.starts_at, o.ends_at, s.short_name,
                       COALESCE(o.car_id = :car_id, FALSE) AS blocks_car
                FROM orders o
                JOIN services s ON s.id = o.service_id
                WHERE o.status <> 'cancelled' AND o.starts_at < :until AND o.ends_at > :from
                ORDER BY o.starts_at, o.station_id
                SQL);
            $statement->execute([
                'from' => $from->format(DATE_ATOM),
                'until' => $until->format(DATE_ATOM),
                'car_id' => $carId,
            ]);

            return array_map(fn (array $row): array => [
                'stationId' => (int) $row['station_id'],
                'start' => $this->workshopTime($row['starts_at']),
                'end' => $this->workshopTime($row['ends_at']),
                'shortName' => $row['short_name'],
                'blocksCar' => (bool) $row['blocks_car'],
            ], $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać zajętości stanowisk.', previous: $exception);
        }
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

            return $changedAt === false ? null : $this->workshopTime($changedAt);
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać historii zlecenia.', previous: $exception);
        }
    }

    /** @return list<Order> */
    private function fetchOrders(string $clause, array $parameters = [], bool $hideDrafts = false): array
    {
        try {
            $join = self::JOIN_TOTALS . ($hideDrafts ? " AND totals.state <> 'draft'" : '');
            $statement = $this->pdo->prepare(self::SELECT_ORDER . $join . ' ' . $clause);
            $statement->execute($parameters);

            return array_map($this->mapRowToOrder(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać zleceń.', previous: $exception);
        }
    }

    private function workshopTime(string $timestamp): DateTimeImmutable
    {
        return (new DateTimeImmutable($timestamp))->setTimezone($this->timezone);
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
            startsAt: $this->workshopTime($row['starts_at']),
            endsAt: $this->workshopTime($row['ends_at']),
            createdAt: $this->workshopTime($row['created_at']),
            confirmedAt: $row['confirmed_at'] === null ? null : $this->workshopTime($row['confirmed_at']),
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
