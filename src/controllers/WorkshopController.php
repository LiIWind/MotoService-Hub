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
            'kpis' => $this->sampleKpis(),
            'chartMax' => 50000,
            'chartTicks' => [
                ['value' => 0, 'label' => '0'],
                ['value' => 25000, 'label' => '25 tys.'],
                ['value' => 50000, 'label' => '50 tys.'],
            ],
            'monthlyRevenue' => $this->sampleMonthlyRevenue(),
            'cronJobs' => $this->sampleCronJobs(),
            'cronCancelledThisMonth' => 6,
            'monthlySummary' => $this->sampleMonthlySummary(),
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

    // Przykładowe dane z prototypu w Figmie, dopóki nie powstanie warstwa modelu.
    private function sampleKpis(): array
    {
        return [
            ['value' => '48 920 zł', 'label' => 'Przychód', 'note' => 'październik 2026'],
            ['value' => '142', 'label' => 'Zlecenia zakończone', 'note' => 'październik 2026'],
            ['value' => '344,51 zł', 'label' => 'Średnia wartość zlecenia', 'note' => '48 920 zł / 142 zlecenia'],
            ['value' => '384 590 zł', 'label' => 'Od początku roku', 'note' => 'styczeń–październik'],
        ];
    }

    // Czerwiec–październik z zestawienia miesięcznego, styczeń–maj odczytane z wysokości słupków w prototypie,
    // maj podniesiony o 120 zł, żeby suma zgadzała się z kafelkiem „Od początku roku” (384 590 zł).
    // null = miesiąc jeszcze trwa, więc nie ma danych.
    private function sampleMonthlyRevenue(): array
    {
        return [
            ['month' => 'sty', 'monthName' => 'styczeń', 'amount' => 31140, 'current' => false],
            ['month' => 'lut', 'monthName' => 'luty', 'amount' => 29770, 'current' => false],
            ['month' => 'mar', 'monthName' => 'marzec', 'amount' => 35230, 'current' => false],
            ['month' => 'kwi', 'monthName' => 'kwiecień', 'amount' => 38410, 'current' => false],
            ['month' => 'maj', 'monthName' => 'maj', 'amount' => 41030, 'current' => false],
            ['month' => 'cze', 'monthName' => 'czerwiec', 'amount' => 39200, 'current' => false],
            ['month' => 'lip', 'monthName' => 'lipiec', 'amount' => 36490, 'current' => false],
            ['month' => 'sie', 'monthName' => 'sierpień', 'amount' => 40790, 'current' => false],
            ['month' => 'wrz', 'monthName' => 'wrzesień', 'amount' => 43610, 'current' => false],
            ['month' => 'paź', 'monthName' => 'październik', 'amount' => 48920, 'current' => true],
            ['month' => 'lis', 'monthName' => 'listopad', 'amount' => null, 'current' => false],
            ['month' => 'gru', 'monthName' => 'grudzień', 'amount' => null, 'current' => false],
        ];
    }

    private function sampleCronJobs(): array
    {
        return [
            [
                'name' => 'Przypomnienia o wizytach',
                'state' => 'działa',
                'schedule' => 'co godzinę, o pełnej',
                'lastRun' => 'Ostatnio 14:00: 6 e-maili o wizytach zaplanowanych na jutro.',
                'nextRun' => '15:00',
            ],
            [
                'name' => 'Anulowanie niepotwierdzonych',
                'state' => 'działa',
                'schedule' => 'co godzinę, 15 minut po pełnej',
                'lastRun' => 'Ostatnio 14:15: 2 rezerwacje bez potwierdzenia po 24 h, 4 godziny wróciły na tablicę.',
                'nextRun' => '15:15',
            ],
            [
                'name' => 'Sprzątanie /uploads',
                'state' => 'działa',
                'schedule' => 'codziennie o 3:00',
                'lastRun' => 'Ostatnio 3:00: usunięto 4 zdjęcia bez rezerwacji.',
                'nextRun' => 'jutro 3:00',
            ],
        ];
    }

    // Zmiana m/m ze znakiem w tekście, a 'trend' wybiera kolor (stan nie jest przekazywany samym kolorem).
    private function sampleMonthlySummary(): array
    {
        return [
            ['month' => 'Październik 2026', 'orders' => 142, 'revenue' => '48 920,00 zł', 'average' => '344,51 zł', 'cancelled' => 6, 'change' => '+12,2%', 'trend' => 'up'],
            ['month' => 'Wrzesień 2026', 'orders' => 134, 'revenue' => '43 610,00 zł', 'average' => '325,45 zł', 'cancelled' => 6, 'change' => '+6,9%', 'trend' => 'up'],
            ['month' => 'Sierpień 2026', 'orders' => 121, 'revenue' => '40 790,00 zł', 'average' => '337,11 zł', 'cancelled' => 5, 'change' => '+11,8%', 'trend' => 'up'],
            ['month' => 'Lipiec 2026', 'orders' => 115, 'revenue' => '36 490,00 zł', 'average' => '317,22 zł', 'cancelled' => 9, 'change' => '−6,9%', 'trend' => 'down'],
            ['month' => 'Czerwiec 2026', 'orders' => 119, 'revenue' => '39 200,00 zł', 'average' => '329,41 zł', 'cancelled' => 4, 'change' => '−4,4%', 'trend' => 'down'],
        ];
    }
}
