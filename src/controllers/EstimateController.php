<?php

declare(strict_types=1);

namespace App\Controller;

use App\SampleWorkshopData;

final class EstimateController extends PanelController
{
    // Kolejność grup na liście: najpierw to, co czeka na czyjś ruch.
    // 'updated' opisuje datę ostatniej zmiany, 'action' to przycisk (null = nic do zrobienia).
    private const STATES = [
        'waiting' => [
            'group' => 'Czekają na klienta',
            'label' => 'Czeka na klienta',
            'updated' => 'Pytanie wysłane %s',
            'action' => 'Przypomnij klientowi',
        ],
        'draft' => [
            'group' => 'Szkice',
            'label' => 'Szkic',
            'updated' => 'Zapisany %s, klient jeszcze go nie dostał',
            'action' => 'Wyślij do klienta',
        ],
        'declined' => [
            'group' => 'Dodatek odrzucony',
            'label' => 'Dodatek odrzucony',
            'updated' => 'Odpowiedź klienta %s',
            'action' => null,
        ],
        'accepted' => [
            'group' => 'Zaakceptowane',
            'label' => 'Zaakceptowany',
            'updated' => 'Zgoda klienta %s',
            'action' => null,
        ],
    ];

    private SampleWorkshopData $workshop;

    public function __construct()
    {
        $this->workshop = new SampleWorkshopData();
    }

    public function index(): void
    {
        $this->renderEstimates(null);
    }

    public function show(int $id): void
    {
        $order = $this->workshop->findOrder($id);

        if ($order === null || $order['estimate'] === null) {
            $this->renderNotFound();

            return;
        }

        $this->renderEstimates($order);
    }

    // Bez wybranego kosztorysu (null) na komputerze obok listy widać pierwszy z niej, a na telefonie samą listę.
    private function renderEstimates(?array $selected): void
    {
        $groups = $this->groupByState($this->recentOrders());
        $isOpen = $selected !== null;
        $selected ??= reset($groups)[0];

        $this->render('estimates', [
            'pageTitle' => $isOpen ? 'Kosztorys MS-' . $selected['number'] : 'Kosztorysy',
            'activePanelLink' => 'estimates',
            'isPanelSubpage' => $isOpen,
            ...self::MECHANIC,
            'panelScreenTitle' => $isOpen ? 'Kosztorys' : 'Kosztorysy',
            'isOpen' => $isOpen,
            'summary' => $this->summarize($groups),
            'estimateGroups' => $this->presentGroups($groups, $selected['number']),
            'order' => $this->presentOrder($selected),
            'clientPhone' => $selected['clientPhone'],
            'estimate' => $this->presentEstimate($selected['estimate']),
        ]);
    }

    // Zlecenia z kosztorysem, od ostatnio zmienionego.
    private function recentOrders(): array
    {
        $since = $this->workshop->today()->modify(self::RECENT_PERIOD);
        $orders = array_filter(
            $this->workshop->findOrdersSince($since),
            static fn (array $order): bool => $order['estimate'] !== null,
        );
        usort(
            $orders,
            static fn (array $a, array $b): int => $b['estimate']['updatedAt'] <=> $a['estimate']['updatedAt'],
        );

        return $orders;
    }

    // Grupy w kolejności STATES, bez pustych.
    private function groupByState(array $orders): array
    {
        $groups = array_fill_keys(array_keys(self::STATES), []);

        foreach ($orders as $order) {
            $groups[$order['estimate']['state']][] = $order;
        }

        return array_filter($groups);
    }

    private function presentGroups(array $groups, int $selectedNumber): array
    {
        $presented = [];

        foreach ($groups as $state => $orders) {
            $presented[] = [
                'heading' => self::STATES[$state]['group'],
                'rows' => array_map(
                    fn (array $order): array => $this->estimateRow($order, $order['number'] === $selectedNumber),
                    $orders,
                ),
            ];
        }

        return $presented;
    }

    // Przy czekającym kosztorysie ważniejsza od sumy jest kwota, o którą pytamy klienta.
    private function estimateRow(array $order, bool $isCurrent): array
    {
        $presented = $this->presentOrder($order);
        $isWaiting = $order['estimate']['state'] === 'waiting';

        return [
            'title' => $presented['plate'] . ' · ' . $presented['service'],
            'value' => $isWaiting ? '+' . $this->formatMoney($order['estimate']['extra']) : $presented['amount'],
            'meta' => $presented['client'] . ' · ' . $presented['number'],
            'url' => $presented['estimateUrl'],
            'status' => null,
            'statusLabel' => null,
            'current' => $isCurrent,
        ];
    }

    private function presentEstimate(array $estimate): array
    {
        $state = self::STATES[$estimate['state']];
        $items = array_map(
            fn (array $item): array => [...$item, 'amount' => $this->formatMoney($item['amount'])],
            $estimate['items'],
        );

        return [
            'state' => $estimate['state'],
            'stateLabel' => $state['label'],
            'updated' => sprintf($state['updated'], $estimate['updatedAt']->format('d.m.Y, G:i')),
            'action' => $state['action'],
            'note' => $estimate['note'],
            'agreedItems' => array_filter($items, static fn (array $item): bool => $item['decision'] === 'agreed'),
            'extraItems' => array_filter($items, static fn (array $item): bool => $item['decision'] !== 'agreed'),
            'total' => $this->formatMoney($estimate['total']),
            'totalWithExtra' => $estimate['state'] === 'waiting'
                ? $this->formatMoney($estimate['total'] + $estimate['extra'])
                : null,
        ];
    }

    private function summarize(array $groups): string
    {
        $waitingAmount = array_sum(array_map(
            static fn (array $order): int => $order['estimate']['extra'],
            $groups['waiting'] ?? [],
        ));

        return sprintf(
            'Na decyzję klientów czeka %s. Do wysłania: %s.',
            $this->formatMoney($waitingAmount),
            $this->pluralize(count($groups['draft'] ?? []), 'szkic', 'szkice', 'szkiców'),
        );
    }
}
