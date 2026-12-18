<?php

declare(strict_types=1);

namespace App\Controller;

// Wspólna część kontrolerów panelu warsztatu: zalogowana osoba, nazwy statusów i zapis danych zlecenia dla widoków.
abstract class PanelController extends AppController
{
    // Przykładowe osoby z prototypu w Figmie, dopóki nie ma logowania.
    protected const MECHANIC = [
        'panelUserName' => 'Marek Nowak',
        'panelUserRole' => 'mechanik',
        'panelUserInitials' => 'MN',
        'panelUserKind' => 'mechanic',
    ];

    protected const ADMIN = [
        'panelUserName' => 'Eva Adamczyk',
        'panelUserRole' => 'administrator',
        'panelUserInitials' => 'EA',
        'panelUserKind' => 'admin',
    ];

    protected const STATUS_LABELS = [
        'in_progress' => 'W trakcie',
        'waiting' => 'Czeka na klienta',
        'ready' => 'Gotowe do odbioru',
        'planned' => 'Zaplanowane',
        'picked_up' => 'Odebrane',
        'cancelled' => 'Anulowana',
    ];

    // Jak daleko wstecz sięgają listy zleceń i kosztorysów. Starsze wizyty są w karcie klienta.
    protected const RECENT_PERIOD = '-7 days';

    // Twarde spacje trzymają kwotę z walutą w jednej linii.
    protected function formatMoney(int $grosze): string
    {
        return number_format($grosze / 100, 2, ',', "\u{00A0}") . "\u{00A0}zł";
    }

    // Liczba z odmienionym rzeczownikiem: 1 auto, 3 auta, 12 aut.
    protected function pluralize(int $count, string $one, string $few, string $many): string
    {
        $lastDigit = $count % 10;
        $isTeen = intdiv($count % 100, 10) === 1;

        $noun = match (true) {
            $count === 1 => $one,
            !$isTeen && $lastDigit >= 2 && $lastDigit <= 4 => $few,
            default => $many,
        };

        return $count . ' ' . $noun;
    }

    // Anulowana wizyta nie ma kosztorysu, więc jej adres kosztorysu to null.
    protected function presentOrder(array $order): array
    {
        return [
            'number' => 'MS-' . $order['number'],
            'estimateUrl' => $order['estimate'] === null ? null : '/estimates/' . $order['number'],
            'clientUrl' => '/clients/' . $order['clientId'],
            'client' => $order['clientName'],
            'plate' => $order['plate'],
            'car' => $order['car'],
            'service' => $order['service'],
            'station' => $order['station'],
            'status' => $order['status'],
            'statusLabel' => self::STATUS_LABELS[$order['status']],
            'date' => $order['startsAt']->format('d.m.Y'),
            'time' => $order['startsAt']->format('G:i'),
            'amount' => $this->formatMoney($order['estimate']['total'] ?? 0),
        ];
    }
}
