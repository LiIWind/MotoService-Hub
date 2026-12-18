<?php

declare(strict_types=1);

namespace App\Controller;

use App\SampleWorkshopData;

final class OrderController extends PanelController
{
    // Biała lista wartości ?status= i zarazem kolejność zakładek.
    private const FILTERS = [
        'in_progress' => 'W trakcie',
        'waiting' => 'Czeka na klienta',
        'ready' => 'Gotowe',
        'planned' => 'Zaplanowane',
        'picked_up' => 'Odebrane',
        'cancelled' => 'Anulowane',
    ];

    private const WEEKDAYS = [1 => 'Poniedziałek', 'Wtorek', 'Środa', 'Czwartek', 'Piątek', 'Sobota', 'Niedziela'];

    private const MONTHS = [
        1 => 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca',
        'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia',
    ];

    public function index(): void
    {
        $workshop = new SampleWorkshopData();
        $today = $workshop->today();
        $orders = $workshop->findOrdersSince($today->modify(self::RECENT_PERIOD));
        $status = $this->requestedStatus();

        $this->render('orders', [
            'pageTitle' => 'Zlecenia',
            'activePanelLink' => 'orders',
            ...self::MECHANIC,
            'panelScreenTitle' => 'Zlecenia',
            'summary' => $this->summarize($orders, $today),
            'orderFilters' => $this->buildFilters($orders, $status),
            'days' => $this->groupByDay($this->filterByStatus($orders, $status), $today),
        ]);
    }

    // Parametr może przyjść jako tablica (?status[]=x), więc najpierw sprawdzany jest typ. Nieznana wartość = wszystkie.
    private function requestedStatus(): ?string
    {
        $status = $_GET['status'] ?? null;

        return is_string($status) && isset(self::FILTERS[$status]) ? $status : null;
    }

    private function filterByStatus(array $orders, ?string $status): array
    {
        if ($status === null) {
            return $orders;
        }

        return array_filter($orders, static fn (array $order): bool => $order['status'] === $status);
    }

    private function buildFilters(array $orders, ?string $current): array
    {
        $filters = [[
            'label' => 'Wszystkie',
            'count' => count($orders),
            'url' => '/orders',
            'current' => $current === null,
            'visibility' => 'all',
        ]];

        foreach (self::FILTERS as $status => $label) {
            $filters[] = [
                'label' => $label,
                'count' => count($this->filterByStatus($orders, $status)),
                'url' => '/orders?status=' . $status,
                'current' => $current === $status,
                'visibility' => 'all',
            ];
        }

        return $filters;
    }

    // Najpierw dziś i kolejne dni, potem minione od najnowszego.
    private function groupByDay(array $orders, \DateTimeImmutable $today): array
    {
        $upcoming = [];
        $past = [];

        foreach ($orders as $order) {
            $heading = $this->dayHeading($order['startsAt'], $today);

            if ($order['startsAt'] >= $today) {
                $upcoming[$heading][] = $this->presentOrder($order);
            } else {
                $past[$heading][] = $this->presentOrder($order);
            }
        }

        return [...$upcoming, ...array_reverse($past)];
    }

    private function dayHeading(\DateTimeImmutable $startsAt, \DateTimeImmutable $today): string
    {
        $weekday = self::WEEKDAYS[(int) $startsAt->format('N')];
        $date = $startsAt->format('j') . ' ' . self::MONTHS[(int) $startsAt->format('n')];
        $relative = match ((int) $today->diff($startsAt->setTime(0, 0))->format('%r%a')) {
            -1 => 'Wczoraj',
            0 => 'Dziś',
            1 => 'Jutro',
            default => null,
        };

        return $relative === null
            ? $weekday . ', ' . $date
            : $relative . ', ' . mb_strtolower($weekday) . ' ' . $date;
    }

    private function summarize(array $orders, \DateTimeImmutable $today): string
    {
        return sprintf(
            'Dziś %s, jutro %d. Do odbioru: %s.',
            $this->pluralize($this->countOn($orders, $today), 'zlecenie', 'zlecenia', 'zleceń'),
            $this->countOn($orders, $today->modify('+1 day')),
            $this->pluralize(count($this->filterByStatus($orders, 'ready')), 'auto', 'auta', 'aut'),
        );
    }

    private function countOn(array $orders, \DateTimeImmutable $day): int
    {
        return count(array_filter(
            $orders,
            static fn (array $order): bool => $order['startsAt']->format('Y-m-d') === $day->format('Y-m-d'),
        ));
    }
}
