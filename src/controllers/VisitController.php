<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Estimate;
use App\Model\Identity;
use App\Model\Order;
use App\Repository\OrderRepository;
use App\Repository\EstimateRepository;
use App\Service\ClientRequestException;
use App\Service\EstimateDecisionService;
use App\Service\SessionService;
use App\VisitProgress;

final class VisitController extends AppController
{
    public function __construct(
        private readonly Identity $client,
        private readonly SessionService $session,
        private readonly OrderRepository $orders,
        private readonly EstimateRepository $estimates,
        private readonly EstimateDecisionService $decisions,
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

    public function decide(): void
    {
        $this->session->verifyCsrfToken($_POST['csrfToken'] ?? null);
        $orderId = $this->positiveId($_POST['orderId'] ?? null);
        $itemId = $this->positiveId($_POST['itemId'] ?? null);
        $decision = $_POST['decision'] ?? null;
        $version = $_POST['version'] ?? null;
        $amount = $_POST['expectedAmount'] ?? null;
        $expectedAmount = $amount === '0' ? 0 : $this->positiveId($amount);

        try {
            if ($orderId === null || $itemId === null || $expectedAmount === null
                || !is_string($decision) || !is_string($version) || $version === '') {
                throw new ClientRequestException(422);
            }
            $this->decisions->decide($this->client, $orderId, $itemId, $decision, $version, $expectedAmount);
        } catch (ClientRequestException $error) {
            if ($error->getCode() === 404) {
                $this->renderNotFound();

                return;
            }
            http_response_code($error->getCode());
            $this->renderVisits($orderId, $error->getCode() === 409
                ? 'Wizyta lub kosztorys uległy zmianie. Sprawdź aktualne dane przed ponowną decyzją.'
                : 'Nie udało się odczytać decyzji. Sprawdź formularz i spróbuj ponownie.');

            return;
        }

        $this->redirect('/visits/' . $orderId);
    }

    private function renderVisits(?int $id, ?string $decisionError = null): void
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
            'decisionError' => $decisionError,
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
        $questions = [];
        foreach ($estimate->getItems() as $item) {
            $decision = $item->getDecision();
            $amount = $this->formatMoney($item->getAmountInGrosze());
            if ($decision === 'pending' && $order->getStatus() === 'waiting') {
                $questions[] = [
                    'itemId' => $item->getId(),
                    'label' => $item->getLabel(),
                    'amount' => $amount,
                    'expectedAmount' => $item->getAmountInGrosze(),
                ];
            }
            $prefix = match ($decision) {
                'pending' => 'Do decyzji: ',
                'declined' => 'Odrzucono: ',
                'agreed' => '',
            };
            $rows[] = [
                'kind' => $decision,
                'label' => $prefix . $item->getLabel(),
                'amount' => $amount,
            ];
        }
        $total = $order->getTotalInGrosze() ?? 0;
        $rows[] = ['kind' => 'total', 'label' => 'Uzgodniono', 'amount' => $this->formatMoney($total)];
        if ($questions !== []) {
            $time = $estimate->getSentAt();
            foreach ($history as $event) {
                if ($event['status'] === 'waiting') {
                    $time = $event['changedAt'];
                }
            }
            $pending = $order->getPendingInGrosze() ?? 0;
            $details['questionTime'] = $time;
            $details['questions'] = $questions;
            $details['orderId'] = $order->getId();
            $details['version'] = $estimate->getUpdatedAt()->format('U.u');
            $rows[] = ['kind' => 'total', 'label' => 'Po zgodzie', 'amount' => $this->formatMoney($total + $pending)];
        }

        return $details + ['estimate' => $rows];
    }
}
