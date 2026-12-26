<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Identity;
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
        Identity $identity,
        string $logoutToken,
        private readonly StationRepository $stations,
        private readonly OpeningHoursRepository $openingHours,
        private readonly OrderRepository $orders,
        private readonly EstimateRepository $estimates,
    ) {
        parent::__construct($identity, $logoutToken);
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
        $mechanic = $this->identity->getRole() === 'mechanic';
        $mine = array_filter($orders, fn (Order $order): bool =>
            $order->getMechanicId() === $this->identity->getId()
        );
        $filter = $mechanic && ($_GET['mine'] ?? null) === '1' ? 'mine' : $this->requestedStatus();
        $visible = $filter === 'mine' ? $mine : $this->filterByStatus($orders, $filter);
        $selected = $this->selectOrder($visible);
        $details = $selected === null ? null : $this->orderDetails($selected, $day);
        $weekday = mb_strtolower(self::WEEKDAYS[(int) $day->format('N')]);

        $this->render('board', [
            'pageTitle' => 'Tablica mechanika',
            'activePanelLink' => 'board',
            ...$this->panelUserData(),
            'panelScreenTitle' => 'Tablica · ' . mb_substr($weekday, 0, 2) . ' ' . $day->format('j.m'),
            'heading' => 'Tablica · ' . $weekday . ', ' . $day->format('j') . ' ' . self::MONTHS[(int) $day->format('n')],
            'summary' => $calendar === null ? '' : $this->summary($filter === 'mine' ? $visible : $orders, $details),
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

        if ($this->identity->getRole() !== 'mechanic') {
            return $filters;
        }

        $filters['mine'] = [
            'label' => 'Moje',
            'count' => $mineCount,
            'url' => $url . '&mine=1',
            'current' => $current === 'mine',
            'visibility' => 'all',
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
}
