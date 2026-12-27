<?php

declare(strict_types=1);

namespace App;

use App\Model\Order;
use DateTimeImmutable;

final class VisitProgress
{
    private const LABELS = [
        'planned' => 'Zaplanowano',
        'in_progress' => 'W trakcie',
        'waiting' => 'Czeka na decyzję',
        'ready' => 'Gotowe do odbioru',
        'picked_up' => 'Odebrano',
        'cancelled' => 'Anulowano',
    ];

    public static function summary(Order $order): array
    {
        $start = $order->getStartsAt();
        $end = $order->getEndsAt();
        $endFormat = $start->format('Y-m-d') === $end->format('Y-m-d') ? 'H:i' : 'd.m.Y H:i';

        return [
            'number' => $order->getNumber(),
            'reservationUrl' => '/reservation/' . $order->getId(),
            'url' => '/visits/' . $order->getId(),
            'vehicle' => $order->getMake() . ' ' . $order->getModel() . ' · ' . $order->getPlate(),
            'service' => $order->getServiceName(),
            'mechanic' => $order->getMechanicName() ?? '—',
            'station' => $order->getStationNumber(),
            'status' => str_replace('_', '-', $order->getStatus()),
            'statusLabel' => self::LABELS[$order->getStatus()],
            'datetime' => $start->format(DATE_ATOM),
            'date' => $start->format('d.m.Y'),
            'hours' => $start->format('H:i') . '–' . $end->format($endFormat),
        ];
    }

    /** @param list<array{status: string, changedAt: DateTimeImmutable}> $history */
    public static function steps(Order $order, array $history): array
    {
        $start = $order->getCreatedAt();
        if (($history[0]['status'] ?? null) === 'planned') {
            $start = array_shift($history)['changedAt'];
        }
        $steps = [self::step(self::LABELS['planned'], $start)];
        if ($order->getConfirmedAt() !== null) {
            $steps[] = self::step('Potwierdzono', $order->getConfirmedAt());
        }
        foreach ($history as $event) {
            $steps[] = self::step(self::LABELS[$event['status']], $event['changedAt']);
        }
        $steps[array_key_last($steps)]['current'] = true;

        return $steps;
    }

    private static function step(string $title, DateTimeImmutable $time): array
    {
        return [
            'title' => $title,
            'detail' => $time->format('d.m.Y, H:i'),
            'detailShort' => $time->format('d.m, H:i'),
            'current' => false,
        ];
    }
}
