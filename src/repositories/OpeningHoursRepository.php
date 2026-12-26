<?php

declare(strict_types=1);

namespace App\Repository;

use App\DatabaseException;
use App\Model\OpeningHours;
use PDO;
use PDOException;

final class OpeningHoursRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<OpeningHours> */
    public function findAll(): array
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT weekday,
                        EXTRACT(HOUR FROM opens_at) AS opening_hour,
                        EXTRACT(HOUR FROM closes_at) AS closing_hour
                 FROM opening_hours
                 ORDER BY weekday'
            );
            $statement->execute();

            return array_map($this->mapRowToOpeningHours(...), $statement->fetchAll(PDO::FETCH_ASSOC));
        } catch (PDOException $exception) {
            throw new DatabaseException('Nie udało się pobrać godzin otwarcia.', previous: $exception);
        }
    }

    private function mapRowToOpeningHours(array $row): OpeningHours
    {
        return new OpeningHours(
            weekday: (int) $row['weekday'],
            openingHour: (int) $row['opening_hour'],
            closingHour: (int) $row['closing_hour'],
        );
    }
}
