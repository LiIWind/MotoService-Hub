<?php

declare(strict_types=1);

use App\Repository\EstimateRepository;
use App\Repository\OrderRepository;

require __DIR__ . '/IntegrationTest.php';

final class ClientVisitsTest extends IntegrationTest
{
    public function run(): void
    {
        $this->checkOwnerScope();
        $this->checkDraftPrivacy();
        $this->inTransaction($this->checkUnconfirmedVisit(...));
        echo "OK: własne wizyty, historia, zdjęcia i wysłane kosztorysy.\n";
    }

    private function checkOwnerScope(): void
    {
        $orders = new OrderRepository($this->pdo);
        $visit = $orders->findByIdForClient(2481, 1);
        $this->check($visit?->getNumber() === 'MS-2481', 'Brak własnej wizyty.');
        $this->check($orders->findByIdForClient(2481, 2) === null, 'Obca wizyta.');
        $this->check($orders->findByIdForClient(0, 1) === null, 'Nieistniejąca wizyta.');
        $this->check($visit->getCreatedAt()->format('H:i e') === '14:05 Europe/Warsaw', 'Utworzenie wizyty.');
        $this->check($visit->getConfirmedAt()?->format('H:i') === '14:20', 'Potwierdzenie wizyty.');

        $history = $orders->findStatusHistory(2481, 1);
        $this->check(array_column($history, 'status') === ['planned', 'in_progress', 'waiting'], 'Historia MS-2481.');
        $this->check($history[2]['changedAt']->format('H:i') === '10:25', 'Godzina zmiany na waiting.');
        $this->check($orders->findStatusHistory(2481, 2) === [], 'Obca historia.');

        $photo = $orders->findMechanicPhoto(2481, 1);
        $this->check(($photo['path'] ?? null) === '/images/issue-lift.jpg', 'Zdjęcie mechanika.');
        $this->check($photo['alt'] === 'Zawieszenie auta na podnośniku', 'Opis zdjęcia.');
        $this->check($photo['createdAt']->format('H:i') === '10:24', 'Godzina zdjęcia.');
        $this->check($orders->findMechanicPhoto(2481, 2) === null, 'Obce zdjęcie.');
    }

    private function checkDraftPrivacy(): void
    {
        $estimates = new EstimateRepository($this->pdo);
        $this->check($estimates->findSentForClient(2472, 9) === null, 'Szkic klienta 9.');
        $this->check($estimates->findSentForClient(2481, 2) === null, 'Cudzy kosztorys.');
        $this->check(count($estimates->findSentForClient(2481, 1)?->getItems() ?? []) === 3, 'Pozycje MS-2481.');
        $this->check(count($estimates->findByOrderId(2472)?->getItems() ?? []) === 2, 'Szkic w panelu.');
        $orders = new OrderRepository($this->pdo);
        $visit = $orders->findByIdForClient(2472, 9);
        $this->check($visit !== null && $visit->getTotalInGrosze() === null, 'Kwota szkicu w szczegółach klienta.');
    }

    private function checkUnconfirmedVisit(): void
    {
        $this->pdo->prepare('UPDATE orders SET confirmed_at = NULL WHERE id = :id')->execute(['id' => 2481]);
        $orders = new OrderRepository($this->pdo);
        $visit = $orders->findByIdForClient(2481, 1);
        $this->check($visit !== null && $visit->getConfirmedAt() === null, 'Wizyta bez potwierdzenia.');
    }
}

(new ClientVisitsTest())->run();
