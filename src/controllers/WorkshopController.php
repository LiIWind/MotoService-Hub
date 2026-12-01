<?php

declare(strict_types=1);

namespace App\Controller;

final class WorkshopController extends AppController
{
    private const STATUS_LABELS = [
        'in_progress' => 'W trakcie',
        'waiting' => 'Czeka na klienta',
        'ready' => 'Gotowe do odbioru',
        'planned' => 'Zaplanowane',
        'cancelled' => 'Anulowana',
    ];

    public function board(): void
    {
        $this->render('board', [
            'pageTitle' => 'Tablica mechanika',
            'activePanelLink' => 'board',
            'panelUserName' => 'Marek Nowak',
            'panelUserRole' => 'mechanik',
            'panelUserInitials' => 'MN',
            'panelUserKind' => 'mechanic',
            'panelScreenTitle' => 'Tablica · wt 3.11',
            'statusLabels' => self::STATUS_LABELS,
            'timelineHours' => range(7, 17),
            'currentTime' => ['label' => '10:40', 'hour' => 10 + 40 / 60],
            'stations' => $this->sampleStations(),
            'orderFilters' => $this->sampleOrderFilters(),
            'orders' => $this->sampleOrders(),
            'selectedOrder' => $this->sampleSelectedOrder(),
        ]);
    }

    public function revenue(): void
    {
        $this->render('revenue', [
            'pageTitle' => 'Przychody i CRON',
            'activePanelLink' => 'revenue',
            'panelUserName' => 'Eva Adamczyk',
            'panelUserRole' => 'administrator',
            'panelUserInitials' => 'EA',
            'panelUserKind' => 'admin',
            'panelScreenTitle' => 'Przychody · 2026',
        ]);
    }

    // Przykładowe dane z prototypu w Figmie, dopóki nie powstanie warstwa modelu.
    // Godziny rezerwacji jako liczby (9.5 = 9:30), bo z nich wyliczane jest położenie na osi czasu.
    private function sampleStations(): array
    {
        return [
            [
                'name' => 'Stanowisko 1',
                'type' => 'kolumnowy',
                'bookings' => [
                    ['plate' => 'KWI 5520', 'service' => 'Rozrząd', 'status' => 'in_progress', 'from' => 7.0, 'to' => 12.0],
                    ['plate' => 'KR 1PL86', 'service' => 'Sprzęgło', 'status' => 'planned', 'from' => 14.0, 'to' => 17.0],
                ],
            ],
            [
                'name' => 'Stanowisko 2',
                'type' => 'kolumnowy',
                'bookings' => [
                    ['plate' => 'KR 7T331', 'service' => 'Olej', 'status' => 'ready', 'from' => 7.0, 'to' => 8.0],
                    ['plate' => 'KR 4X21B', 'service' => 'Hamulce', 'status' => 'waiting', 'from' => 9.0, 'to' => 11.0],
                    ['plate' => 'KRA 22041', 'service' => 'Klima', 'status' => 'planned', 'from' => 11.0, 'to' => 13.0],
                    ['plate' => 'KR 3MN10', 'service' => 'Amortyzatory', 'status' => 'planned', 'from' => 15.0, 'to' => 18.0],
                ],
            ],
            [
                'name' => 'Stanowisko 3',
                'type' => 'geometria',
                'bookings' => [
                    ['plate' => 'KR 9LM02', 'service' => 'Geometria', 'status' => 'ready', 'from' => 8.0, 'to' => 9.0],
                    ['plate' => 'KMY 0591', 'service' => 'Geometria', 'status' => 'planned', 'from' => 12.0, 'to' => 13.0],
                ],
            ],
            [
                'name' => 'Stanowisko 4',
                'type' => 'opony, diagnostyka',
                'bookings' => [
                    ['plate' => 'KR 8HH20', 'service' => 'Opony', 'status' => 'ready', 'from' => 7.0, 'to' => 9.0],
                    ['plate' => 'KWI 1203', 'service' => 'Diagnostyka', 'status' => 'in_progress', 'from' => 10.0, 'to' => 11.0],
                ],
            ],
        ];
    }

    // 'visibility': all = zawsze, wide = od tabletu, phone = tylko na telefonie (jak w prototypie Mobile 05).
    private function sampleOrderFilters(): array
    {
        return [
            ['label' => 'Wszystkie', 'count' => 10, 'current' => true, 'visibility' => 'all'],
            ['label' => 'W trakcie', 'count' => 2, 'current' => false, 'visibility' => 'wide'],
            ['label' => 'Czeka na klienta', 'count' => 1, 'current' => false, 'visibility' => 'wide'],
            ['label' => 'Gotowe', 'count' => 3, 'current' => false, 'visibility' => 'wide'],
            ['label' => 'Zaplanowane', 'count' => 4, 'current' => false, 'visibility' => 'wide'],
            ['label' => 'Moje', 'count' => 4, 'current' => false, 'visibility' => 'phone'],
        ];
    }

    private function sampleOrders(): array
    {
        return [
            ['time' => '7:00', 'plate' => 'KR 7T331', 'car' => 'Toyota Yaris', 'service' => 'Wymiana oleju', 'station' => 2, 'status' => 'ready', 'amount' => '289,00 zł', 'selected' => false],
            ['time' => '7:00', 'plate' => 'KWI 5520', 'car' => 'Škoda Octavia', 'service' => 'Rozrząd', 'station' => 1, 'status' => 'in_progress', 'amount' => '1 450,00 zł', 'selected' => false],
            ['time' => '7:00', 'plate' => 'KR 8HH20', 'car' => 'VW Golf', 'service' => 'Wymiana opon', 'station' => 4, 'status' => 'ready', 'amount' => '160,00 zł', 'selected' => false],
            ['time' => '8:00', 'plate' => 'KR 9LM02', 'car' => 'Škoda Fabia', 'service' => 'Geometria kół', 'station' => 3, 'status' => 'ready', 'amount' => '180,00 zł', 'selected' => false],
            ['time' => '9:00', 'plate' => 'KR 4X21B', 'car' => 'Toyota Corolla', 'service' => 'Hamulce: klocki', 'station' => 2, 'status' => 'waiting', 'amount' => '500,00 zł', 'selected' => true],
            ['time' => '10:00', 'plate' => 'KWI 1203', 'car' => 'Kia Ceed', 'service' => 'Diagnostyka', 'station' => 4, 'status' => 'in_progress', 'amount' => '149,00 zł', 'selected' => false],
        ];
    }

    private function sampleSelectedOrder(): array
    {
        return [
            'plate' => 'KR 4X21B',
            'car' => 'Toyota Corolla',
            'client' => 'Anna Kowalska',
            'phone' => '600 112 934',
            'number' => 'MS-2481',
            'serviceLine' => 'Hamulce: klocki · stanowisko 2',
            'photos' => [
                ['src' => '/images/issue-lift.jpg', 'alt' => 'Zawieszenie auta na podnośniku'],
                ['src' => '/images/issue-mechanic.jpg', 'alt' => 'Mechanik przy aucie na hali'],
            ],
            'issue' => '„Piszczenie przy hamowaniu, szczególnie na mokrej nawierzchni. Od wczoraj świeci się kontrolka ABS.”',
            'statusOptions' => [
                ['value' => 'in_progress', 'note' => '', 'noteShort' => '', 'checked' => false],
                ['value' => 'waiting', 'note' => 'obecny, od 10:25', 'noteShort' => 'obecny', 'checked' => true],
                ['value' => 'ready', 'note' => '', 'noteShort' => '', 'checked' => false],
                ['value' => 'cancelled', 'note' => '', 'noteShort' => '', 'checked' => false],
            ],
            'estimate' => [
                ['label' => 'Klocki hamulcowe przód', 'amount' => '320,00 zł', 'pending' => false],
                ['label' => 'Robocizna 1,5 h', 'amount' => '180,00 zł', 'pending' => false],
                ['label' => 'Tarcze przód i 0,5 h, czeka na zgodę', 'amount' => '410,00 zł', 'pending' => true],
            ],
            'total' => '500,00 zł',
            'notice' => 'Klient dostanie e-mail z nowym statusem i kosztorysem.',
            'noticeShort' => 'Klient dostanie e-mail z kosztorysem: 500,00 zł.',
        ];
    }
}
