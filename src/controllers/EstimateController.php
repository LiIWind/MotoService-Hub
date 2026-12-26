<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Estimate;
use App\Model\Identity;
use App\Model\Order;
use App\Repository\EstimateRepository;
use App\Repository\OrderRepository;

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

    public function __construct(
        Identity $identity,
        string $logoutToken,
        private readonly OrderRepository $orders,
        private readonly EstimateRepository $estimates,
    ) {
        parent::__construct($identity, $logoutToken);
    }

    public function index(): void
    {
        $this->renderEstimates(null);
    }

    public function show(int $id): void
    {
        $this->renderEstimates($id);
    }

    private function renderEstimates(?int $orderId): void
    {
        $groups = array_fill_keys(array_keys(self::STATES), []);
        $selected = null;
        foreach ($this->orders->findWithEstimate() as $order) {
            $groups[$order->getEstimateState()][] = $order;
            if ($order->getId() === $orderId) {
                $selected = $order;
            }
        }

        $groups = array_filter($groups);
        $isOpen = $orderId !== null;
        if (!$isOpen && $groups !== []) {
            $selected = $groups[array_key_first($groups)][0];
        }

        $estimate = $selected === null ? null : $this->estimates->findByOrderId($selected->getId());
        if ($estimate === null && ($isOpen || $selected !== null)) {
            $this->renderNotFound();

            return;
        }

        $this->render('estimates', [
            'pageTitle' => $isOpen ? 'Kosztorys ' . $selected->getNumber() : 'Kosztorysy',
            'activePanelLink' => 'estimates',
            'isPanelSubpage' => $isOpen,
            ...$this->panelUserData(),
            'panelScreenTitle' => $isOpen ? 'Kosztorys' : 'Kosztorysy',
            'isOpen' => $isOpen,
            'summary' => $this->summarize($groups),
            'estimateGroups' => $this->presentGroups($groups, $selected?->getId()),
            'order' => $selected === null ? null : $this->presentOrder($selected),
            'clientPhone' => $selected?->getClientPhone(),
            'dial' => $selected === null ? null : $this->dialNumber($selected->getClientPhone()),
            'estimate' => $estimate === null ? null : $this->presentEstimate($selected, $estimate),
        ]);
    }

    private function presentGroups(array $groups, ?int $selectedId): array
    {
        $presented = [];

        foreach ($groups as $state => $orders) {
            $presented[] = [
                'heading' => self::STATES[$state]['group'],
                'rows' => array_map(
                    fn (Order $order): array => $this->estimateRow($order, $order->getId() === $selectedId),
                    $orders,
                ),
            ];
        }

        return $presented;
    }

    // Przy czekającym kosztorysie ważniejsza od sumy jest kwota, o którą pytamy klienta.
    private function estimateRow(Order $order, bool $isCurrent): array
    {
        $presented = $this->presentOrder($order);
        $isWaiting = $order->getEstimateState() === 'waiting';

        return [
            'title' => $presented['plate'] . ' · ' . $presented['service'],
            'value' => $isWaiting ? '+' . $this->formatMoney($order->getPendingInGrosze()) : $presented['amount'],
            'meta' => $presented['client'] . ' · ' . $presented['number'],
            'url' => $presented['estimateUrl'],
            'status' => null,
            'statusLabel' => null,
            'current' => $isCurrent,
        ];
    }

    private function presentEstimate(Order $order, Estimate $estimate): array
    {
        $state = self::STATES[$order->getEstimateState()];
        $date = $order->getEstimateState() === 'waiting' ? $estimate->getSentAt() : $estimate->getUpdatedAt();
        $items = ['agreed' => [], 'pending' => [], 'declined' => []];
        foreach ($estimate->getItems() as $item) {
            $items[$item->getDecision()][] = [
                'label' => $item->getLabel(),
                'amount' => $this->formatMoney($item->getAmountInGrosze()),
            ];
        }

        return [
            'state' => $order->getEstimateState(),
            'stateLabel' => $state['label'],
            'updated' => sprintf($state['updated'], $date->format('d.m.Y, G:i')),
            'action' => $state['action'],
            'note' => $estimate->getNote(),
            'items' => $items,
            'total' => $this->formatMoney($order->getTotalInGrosze()),
            'totalWithExtra' => $items['pending'] === []
                ? null
                : $this->formatMoney($order->getTotalInGrosze() + $order->getPendingInGrosze()),
        ];
    }

    private function summarize(array $groups): string
    {
        $waitingAmount = array_sum(array_map(
            static fn (Order $order): int => $order->getPendingInGrosze(),
            $groups['waiting'] ?? [],
        ));

        return sprintf(
            'Na decyzję klientów czeka %s. Do wysłania: %s.',
            $this->formatMoney($waitingAmount),
            $this->pluralize(count($groups['draft'] ?? []), 'szkic', 'szkice', 'szkiców'),
        );
    }
}
