<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Identity;
use App\Model\MonthlyRevenue;
use App\Repository\RevenueRepository;
use DateTimeImmutable;
use DateTimeZone;

final class RevenueController extends PanelController
{
    private const MONTH_NAMES = [
        1 => 'styczeń', 'luty', 'marzec', 'kwiecień', 'maj', 'czerwiec',
        'lipiec', 'sierpień', 'wrzesień', 'październik', 'listopad', 'grudzień',
    ];

    public function __construct(
        Identity $identity,
        string $logoutToken,
        private readonly RevenueRepository $revenue,
    ) {
        parent::__construct($identity, $logoutToken);
    }

    public function index(): void
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw'));
        $months = $this->revenue->findLastTwelveMonths($now);
        $current = $months[array_key_last($months)];
        $rows = $this->presentMonths($months);
        $chartMax = $this->chartMaximum(max(array_column($rows, 'amount')));

        $this->render('revenue', [
            'pageTitle' => 'Przychody i CRON',
            'activePanelLink' => 'revenue',
            ...$this->panelUserData(),
            'panelScreenTitle' => 'Przychody',
            'period' => $this->monthLabel($months[0]) . ' – ' . $this->monthLabel($current),
            'updatedAt' => $now->format('d.m.Y, H:i'),
            'kpis' => $this->buildKpis($months, $current),
            'chartMax' => $chartMax,
            'chartTicks' => [
                '0' => '0',
                intdiv($chartMax, 2) => $this->formatMoney(intdiv($chartMax, 2), false),
                $chartMax => $this->formatMoney($chartMax, false),
            ],
            'monthlyRevenue' => $rows,
            'monthlySummary' => array_reverse($rows),
        ]);
    }

    /** @param list<MonthlyRevenue> $months */
    private function presentMonths(array $months): array
    {
        $rows = [];
        $previous = 0;
        foreach ($months as $index => $month) {
            $amount = $month->getRevenueInGrosze();
            $name = $this->monthLabel($month);
            $current = $index === array_key_last($months);
            $rows[] = [
                'month' => mb_substr($name, 0, 3),
                'monthName' => ucfirst($name) . ($current ? ' (w trakcie)' : ''),
                'current' => $current,
                'amount' => $amount,
                'revenue' => $this->formatMoney($amount),
                'orders' => $month->getCompletedOrders(),
                'average' => $this->formatMoney($month->getAverageOrderInGrosze()),
                'cancelled' => $month->getCancelledOrders(),
                ...$this->change($amount, $previous),
            ];
            $previous = $amount;
        }

        return $rows;
    }

    private function change(int $amount, int $previous): array
    {
        if ($previous === 0) {
            return ['trend' => 'none', 'change' => '—'];
        }

        $percent = round(($amount - $previous) / $previous * 100, 1);
        $trend = match (true) {
            $percent > 0 => 'up',
            $percent < 0 => 'down',
            default => 'none',
        };

        return [
            'trend' => $trend,
            'change' => ($percent > 0 ? '+' : '') . number_format($percent, 1, ',', "\u{00A0}") . '%',
        ];
    }

    /** @param list<MonthlyRevenue> $months */
    private function buildKpis(array $months, MonthlyRevenue $current): array
    {
        $year = $current->getMonth()->format('Y');
        $yearTotal = 0;
        foreach ($months as $month) {
            if ($month->getMonth()->format('Y') === $year) {
                $yearTotal += $month->getRevenueInGrosze();
            }
        }

        $period = $this->monthLabel($current) . ' (w trakcie)';

        return [
            ['label' => 'Przychód', 'value' => $this->formatMoney($current->getRevenueInGrosze(), false), 'note' => $period],
            ['label' => 'Odebrane zlecenia', 'value' => (string) $current->getCompletedOrders(), 'note' => $period],
            ['label' => 'Średnia wartość zlecenia', 'value' => $this->formatMoney($current->getAverageOrderInGrosze()), 'note' => $period],
            ['label' => 'Od początku roku', 'value' => $this->formatMoney($yearTotal, false), 'note' => 'od 1 stycznia ' . $year],
        ];
    }

    private function monthLabel(MonthlyRevenue $month): string
    {
        $date = $month->getMonth();

        return self::MONTH_NAMES[(int) $date->format('n')] . ' ' . $date->format('Y');
    }

    // Skala pozostaje w groszach. Nawet przy pustym zestawieniu kreski są oddalone o co najmniej 1 zł.
    private function chartMaximum(int $peak): int
    {
        $step = 100;
        while ($step * 20 < $peak) {
            $step *= 10;
        }

        return max(1, (int) ceil($peak / (2 * $step))) * 2 * $step;
    }
}
