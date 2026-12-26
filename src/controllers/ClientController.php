<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Car;
use App\Model\Identity;
use App\Model\Order;
use App\Model\User;
use App\Repository\CarRepository;
use App\Repository\OrderRepository;
use App\Repository\UserRepository;

final class ClientController extends PanelController
{
    public function __construct(
        Identity $identity,
        string $logoutToken,
        private readonly UserRepository $users,
        private readonly CarRepository $cars,
        private readonly OrderRepository $orders,
    ) {
        parent::__construct($identity, $logoutToken);
    }

    public function index(): void
    {
        $this->renderClients(null);
    }

    public function show(int $id): void
    {
        $client = $this->users->findClientById($id);

        if ($client === null) {
            $this->renderNotFound();

            return;
        }

        $this->renderClients($client);
    }

    // Bez wybranego klienta (null) na komputerze obok listy widać kartę pierwszego, a na telefonie samą listę.
    private function renderClients(?User $client): void
    {
        $clients = $this->users->findClients();
        $cars = $this->cars->findGroupedByClient();
        $isOpen = $client !== null;
        $client ??= $clients[0] ?? null;
        $visits = $client === null ? [] : $this->orders->findByClient($client->getId());

        $this->render('clients', [
            'pageTitle' => $isOpen ? $client->getName() : 'Klienci',
            'activePanelLink' => 'clients',
            'isPanelSubpage' => $isOpen,
            ...$this->panelUserData(),
            'panelScreenTitle' => $isOpen ? 'Klient' : 'Klienci',
            'isOpen' => $isOpen,
            'summary' => sprintf(
                '%s, %s. Kolejność według nazwisk.',
                $this->pluralize(count($clients), 'klient', 'klientów', 'klientów'),
                $this->pluralize(array_sum(array_map('count', $cars)), 'auto', 'auta', 'aut'),
            ),
            'clientRows' => array_map(
                fn (User $listed): array => $this->clientRow(
                    $listed,
                    $cars[$listed->getId()] ?? [],
                    $listed->getId() === $client?->getId(),
                ),
                $clients,
            ),
            'client' => $client,
            'dial' => $client === null ? null : $this->dialNumber($client->getPhone()),
            'clientCars' => $cars[$client?->getId()] ?? [],
            'visitRows' => array_map($this->visitRow(...), $visits),
        ]);
    }

    /** @param list<Car> $cars */
    private function clientRow(User $client, array $cars, bool $isCurrent): array
    {
        return [
            'title' => $client->getName(),
            'value' => $this->pluralize(count($cars), 'auto', 'auta', 'aut'),
            'meta' => implode(', ', array_map(static fn (Car $car): string => $car->getPlate(), $cars)),
            'url' => '/clients/' . $client->getId(),
            'status' => null,
            'statusLabel' => null,
            'current' => $isCurrent,
        ];
    }

    private function visitRow(Order $order): array
    {
        $visit = $this->presentOrder($order);

        return [
            'title' => $visit['service'],
            'value' => $visit['amount'],
            'meta' => $visit['date'] . ' · ' . $visit['plate'] . ' · ' . $visit['number'],
            'url' => $visit['estimateUrl'],
            'status' => $visit['status'],
            'statusLabel' => $visit['statusLabel'],
            'current' => false,
        ];
    }
}
