<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Order;
use App\Repository\EstimateRepository;
use App\Repository\OpeningHoursRepository;
use App\Repository\OrderRepository;
use App\Repository\StationRepository;
use App\WorkshopCalendar;
use DateTimeImmutable;
use DateTimeZone;

final class WorkshopController extends PanelController
{
    private const STATION_TYPES = [
        'lift' => 'kolumnowy',
        'alignment' => 'geometria',
        'tyres' => 'opony, diagnostyka',
    ];

    public function __construct(
        private readonly StationRepository $stations,
        private readonly OpeningHoursRepository $openingHours,
        private readonly OrderRepository $orders,
        private readonly EstimateRepository $estimates,
    ) {
    }

    public function board(): void
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw'));
        $date = $this->requestedDate($now);
        if ($date === null) {
            $this->renderNotFound();

            return;
        }

        $calendar = WorkshopCalendar::forDate($date, $this->openingHours->findAll());
        $day = $calendar?->getDay() ?? $date;
        $orders = $calendar === null ? [] : $this->orders->findForDay($day);
        // Filtr prototypu korzysta z przykładowego mechanika z nagłówka do czasu wdrożenia sesji.
        $mine = array_filter($orders, static fn (Order $order): bool =>
            $order->getMechanicName() === self::MECHANIC['panelUserName']
        );
        $filter = ($_GET['mine'] ?? null) === '1' ? 'mine' : $this->requestedStatus();
        $visible = $filter === 'mine' ? $mine : $this->filterByStatus($orders, $filter);
        $selected = $this->selectOrder($visible);
        $details = $selected === null ? null : $this->orderDetails($selected, $day);
        $weekday = mb_strtolower(self::WEEKDAYS[(int) $day->format('N')]);

        $this->render('board', [
            'pageTitle' => 'Tablica mechanika',
            'activePanelLink' => 'board',
            ...self::MECHANIC,
            'panelScreenTitle' => 'Tablica · ' . mb_substr($weekday, 0, 2) . ' ' . $day->format('j.m'),
            'heading' => 'Tablica · ' . $weekday . ', ' . $day->format('j') . ' ' . self::MONTHS[(int) $day->format('n')],
            'summary' => $calendar === null ? '' : $this->summary($orders, $details),
            'statusLabels' => self::STATUS_LABELS,
            'timelineHours' => $calendar?->hourLabels() ?? [],
            'hoursLabel' => $calendar?->hoursLabel(),
            'marker' => $calendar?->timeMarker($now),
            'currentTime' => $now->format('G:i'),
            'stations' => $calendar === null ? [] : $this->stationRows($calendar, $orders),
            'orderFilters' => $this->boardFilters($day, $orders, count($mine), $filter),
            'orders' => array_map(fn (Order $order): array => [
                ...$this->presentOrder($order),
                'id' => $order->getId(),
                'selected' => $order === $selected,
            ], $visible),
            'selectedOrder' => $details,
        ]);
    }

    private function requestedDate(DateTimeImmutable $now): ?DateTimeImmutable
    {
        $value = $_GET['date'] ?? null;
        if ($value === null) {
            return $now;
        }
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) || str_starts_with($value, '0000')) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $now->getTimezone());

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    /** @param list<Order> $orders */
    private function stationRows(WorkshopCalendar $calendar, array $orders): array
    {
        $rows = [];
        foreach ($this->stations->findAll() as $station) {
            $rows[$station->getId()] = [
                'name' => 'Stanowisko ' . $station->getNumber(),
                'type' => self::STATION_TYPES[$station->getType()],
                'bookings' => [],
            ];
        }

        foreach ($orders as $order) {
            if ($order->getStatus() === 'cancelled') {
                continue;
            }

            $slot = $calendar->bookingSlot($order->getStartsAt(), $order->getEndsAt());
            if ($slot !== null) {
                $rows[$order->getStationId()]['bookings'][] = [
                    ...$slot,
                    'label' => $order->getPlate() . ' · ' . $order->getServiceShortName(),
                    'status' => $order->getStatus(),
                ];
            }
        }

        return $rows;
    }

    private function boardFilters(DateTimeImmutable $day, array $orders, int $mineCount, ?string $current): array
    {
        $url = '/board?date=' . $day->format('Y-m-d');
        $filters = $this->statusFilters($orders, $current, $url);
        foreach ($filters as $status => $filter) {
            if ($status === 'all' || $filter['current']) {
                continue;
            }

            if ($filter['count'] === 0 && in_array($status, ['picked_up', 'cancelled'], true)) {
                unset($filters[$status]);
            } else {
                $filters[$status]['visibility'] = 'wide';
            }
        }

        $filters['mine'] = [
            'label' => 'Moje',
            'count' => $mineCount,
            'url' => $url . '&mine=1',
            'current' => $current === 'mine',
            'visibility' => $current === 'mine' ? 'all' : 'phone',
        ];

        return $filters;
    }

    private function selectOrder(array $orders): ?Order
    {
        foreach ($orders as $order) {
            if ($order->getStatus() === 'waiting') {
                return $order;
            }
        }

        return $orders === [] ? null : reset($orders);
    }

    private function orderDetails(Order $order, DateTimeImmutable $day): array
    {
        $id = $order->getId();
        $changed = $this->orders->findLastStatusChange($id);
        $sameDay = $changed?->format('Y-m-d') === $day->format('Y-m-d');
        $estimate = $this->estimates->findByOrderId($id);
        $items = [];
        foreach ($estimate?->getItems() ?? [] as $item) {
            $suffix = match ($item->getDecision()) {
                'pending' => ', czeka na zgodę',
                'declined' => ', odrzucono',
                default => '',
            };
            $items[] = [
                'label' => $item->getLabel() . $suffix,
                'amount' => $this->formatMoney($item->getAmountInGrosze()),
                'agreed' => $item->getDecision() === 'agreed',
            ];
        }

        return [
            ...$this->presentOrder($order),
            'phone' => $order->getClientPhone(),
            'endsAt' => $order->getEndsAt(),
            'dial' => $this->dialNumber($order->getClientPhone()),
            'issue' => $order->getIssue(),
            'photos' => $this->orders->findPhotos($id),
            'since' => $changed?->format($sameDay ? 'G:i' : 'd.m.Y G:i'),
            'estimate' => $items,
            'pending' => $order->getPendingInGrosze(),
        ];
    }

    private function summary(array $orders, ?array $selected): string
    {
        if ($selected === null || $selected['status'] !== 'waiting') {
            return $this->pluralize(count($orders), 'zlecenie', 'zlecenia', 'zleceń') . ' w tym dniu.';
        }

        $text = $selected['plate'] . ' czeka na odpowiedź klienta';
        if ($selected['pending'] > 0) {
            $text .= ' (+' . $this->formatMoney($selected['pending']) . ')';
        }
        if ($selected['since'] !== null) {
            $text .= ' od ' . $selected['since'];
        }

        foreach ($orders as $next) {
            if ($next->getStationNumber() === $selected['station'] && $next->getStatus() !== 'cancelled'
                && $next->getStartsAt() >= $selected['endsAt']) {
                return $text . '. Następne zlecenie na stanowisku ' . $selected['station']
                    . ' o ' . $next->getStartsAt()->format('G:i') . '.';
            }
        }

        return $text . '.';
    }

    public function revenue(): void
    {
        $this->render('revenue', [
            'pageTitle' => 'Przychody i CRON',
            'activePanelLink' => 'revenue',
            ...self::ADMIN,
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
