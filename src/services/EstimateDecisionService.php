<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Identity;
use App\Repository\EstimateRepository;
use App\Repository\OrderRepository;
use App\Transaction;

final class EstimateDecisionService
{
    public function __construct(
        private readonly Transaction $transaction,
        private readonly OrderRepository $orders,
        private readonly EstimateRepository $estimates,
    ) {
    }

    public function decide(
        Identity $client,
        int $orderId,
        int $itemId,
        string $decision,
        string $version,
        int $expectedAmount,
    ): void {
        $newDecision = match ($decision) {
            'accept' => 'agreed',
            'decline' => 'declined',
            default => throw new ClientRequestException(422),
        };

        $this->transaction->run(function () use ($client, $orderId, $itemId, $newDecision, $version, $expectedAmount): void {
            $item = $this->estimates->lockClientItem($orderId, $itemId, $client->getId());
            if ($item === null) {
                throw new ClientRequestException(404);
            }
            if ($item['status'] !== 'waiting' || $item['sentAt'] === null || $item['decision'] !== 'pending'
                || $item['amount'] !== $expectedAmount || $item['updatedAt']->format('U.u') !== $version) {
                throw new ClientRequestException(409);
            }
            if (!$this->estimates->decidePending($orderId, $itemId, $newDecision)) {
                throw new ClientRequestException(409);
            }
            $this->orders->resumeIfDecided($orderId);
        });
    }
}
