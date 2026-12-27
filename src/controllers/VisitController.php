<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Estimate;
use App\Model\Identity;
use App\Model\Order;
use App\Repository\OrderRepository;
use App\Repository\EstimateRepository;
use App\Service\SessionService;
use App\VisitProgress;

final class VisitController extends AppController
{
    public function __construct(
        private readonly Identity $client,
        private readonly SessionService $session,
        private readonly OrderRepository $orders,
        private readonly EstimateRepository $estimates,
    ) {
    }

    public function index(): void
    {
        $this->renderVisits(null);
    }

    public function show(int $id): void
    {
        $this->renderVisits($id);
    }

    private function renderVisits(?int $id): void
    {
        $clientId = $this->client->getId();
        $selected = null;
        if ($id !== null) {
            $selected = $this->orders->findByIdForClient($id, $clientId);
            if ($selected === null) {
                $this->renderNotFound();

                return;
            }
        }

        $active = [];
        $history = [];
        foreach ($this->orders->findByClient($clientId) as $order) {
            if (in_array($order->getStatus(), ['picked_up', 'cancelled'], true)) {
                $history[] = VisitProgress::summary($order) + [
                    'cost' => in_array($order->getEstimateState(), [null, 'draft'], true)
                        ? '—' : $this->formatMoney($order->getTotalInGrosze()),
                ];
            } else {
                $active[] = $order;
            }
        }
        usort($active, static fn (Order $a, Order $b): int =>
            ($a->getStartsAt() <=> $b->getStartsAt()) ?: ($a->getId() <=> $b->getId()));
        $selected ??= $active[0] ?? null;

        $this->render('visits', [
            'logoutToken' => $this->session->csrfToken(),
            'pageTitle' => 'Moje wizyty',
            'activeNav' => 'visits',
            'singleActive' => count($active) === 1 && $active[0]->getId() === $selected->getId(),
            'activeVisits' => array_map(VisitProgress::summary(...), $active),
            'serviceHistory' => $history,
            'visit' => $selected === null ? null : VisitProgress::summary($selected),
        ] + ($selected === null ? [] : $this->details($selected)));
    }

    private function details(Order $order): array
    {
        $id = $order->getId();
        $clientId = $this->client->getId();
        $history = $this->orders->findStatusHistory($id, $clientId);
        $estimate = $this->estimates->findSentForClient($id, $clientId);
        $details = [
            'statusSteps' => VisitProgress::steps($order, $history),
            'photo' => $this->orders->findMechanicPhoto($id, $clientId),
        ];
        return $estimate === null ? $details : $details + $this->presentEstimate($order, $estimate, $history);
    }

    private function presentEstimate(Order $order, Estimate $estimate, array $history): array
    {
        $details = ['note' => $estimate->getNote()];
        $rows = [];
        $hasPending = false;
        foreach ($estimate->getItems() as $item) {
            $decision = $item->getDecision();
            $hasPending = $hasPending || $decision === 'pending';
            $prefix = match ($decision) {
                'pending' => 'Do decyzji: ',
                'declined' => 'Odrzucono: ',
                'agreed' => '',
            };
            $rows[] = [
                'kind' => $decision,
                'label' => $prefix . $item->getLabel(),
                'amount' => $this->formatMoney($item->getAmountInGrosze()),
            ];
        }
        $total = $order->getTotalInGrosze() ?? 0;
        $rows[] = ['kind' => 'total', 'label' => 'Uzgodniono', 'amount' => $this->formatMoney($total)];
        if ($order->getStatus() === 'waiting' && $hasPending) {
            $time = $estimate->getSentAt();
            foreach ($history as $event) {
                if ($event['status'] === 'waiting') {
                    $time = $event['changedAt'];
                }
            }
            $pending = $order->getPendingInGrosze() ?? 0;
            $details['questionTime'] = $time;
            $details['surcharge'] = $this->formatMoney($pending);
            $rows[] = ['kind' => 'total', 'label' => 'Po zgodzie', 'amount' => $this->formatMoney($total + $pending)];
        }

        return $details + ['estimate' => $rows];
    }
}
