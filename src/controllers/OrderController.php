<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Identity;
use App\Model\Order;
use App\Repository\OrderRepository;
use DateTimeImmutable;
use DateTimeZone;

final class OrderController extends PanelController
{
    public function __construct(
        Identity $identity,
        string $logoutToken,
        private readonly OrderRepository $orders,
    ) {
        parent::__construct($identity, $logoutToken);
    }

    public function index(): void
    {
        $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Warsaw'));
        $orders = $this->orders->findAll();
        $status = $this->requestedStatus();

        $this->render('orders', [
            'pageTitle' => 'Zlecenia',
            'activePanelLink' => 'orders',
            ...$this->panelUserData(),
            'panelScreenTitle' => 'Zlecenia',
            'summary' => $this->summarize($orders, $today),
            'orderFilters' => $this->statusFilters($orders, $status, '/orders'),
            'days' => $this->groupByDay($this->filterByStatus($orders, $status), $today),
        ]);
    }

    // Najpierw dziś i kolejne dni, potem minione od najnowszego.
    private function groupByDay(array $orders, DateTimeImmutable $today): array
    {
        $upcoming = [];
        $past = [];

        foreach ($orders as $order) {
            $start = $order->getStartsAt();
            $key = $start->format('Y-m-d');
            if ($start >= $today) {
                $upcoming[$key][] = $order;
            } else {
                $past[$key][] = $order;
            }
        }

        $days = [];
        foreach ($upcoming + array_reverse($past) as $visits) {
            $days[] = [
                'heading' => $this->dayHeading($visits[0]->getStartsAt(), $today),
                'orders' => array_map($this->presentOrder(...), $visits),
            ];
        }

        return $days;
    }

    private function dayHeading(DateTimeImmutable $startsAt, DateTimeImmutable $today): string
    {
        $weekday = self::WEEKDAYS[(int) $startsAt->format('N')];
        $date = $startsAt->format('j') . ' ' . self::MONTHS[(int) $startsAt->format('n')];
        if ($startsAt->format('Y') !== $today->format('Y')) {
            $date .= ' ' . $startsAt->format('Y');
        }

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

    private function summarize(array $orders, DateTimeImmutable $today): string
    {
        return sprintf(
            'Dziś %s, jutro %d. Do odbioru: %s.',
            $this->pluralize($this->countOn($orders, $today), 'zlecenie', 'zlecenia', 'zleceń'),
            $this->countOn($orders, $today->modify('+1 day')),
            $this->pluralize(count($this->filterByStatus($orders, 'ready')), 'auto', 'auta', 'aut'),
        );
    }

    private function countOn(array $orders, DateTimeImmutable $day): int
    {
        return count(array_filter(
            $orders,
            static fn (Order $order): bool => $order->getStartsAt()->format('Y-m-d') === $day->format('Y-m-d'),
        ));
    }
}
