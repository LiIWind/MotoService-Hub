<?php

declare(strict_types=1);

namespace App\Controller;

use App\SampleWorkshopData;

final class ClientController extends PanelController
{
    private SampleWorkshopData $workshop;

    public function __construct()
    {
        $this->workshop = new SampleWorkshopData();
    }

    public function index(): void
    {
        $this->renderClients(null);
    }

    public function show(int $id): void
    {
        $client = $this->workshop->findClient($id);

        if ($client === null) {
            $this->renderNotFound();

            return;
        }

        $this->renderClients($client);
    }

    // Bez wybranego klienta (null) na komputerze obok listy widać kartę pierwszego, a na telefonie samą listę.
    private function renderClients(?array $client): void
    {
        $clients = $this->workshop->findClients();
        $isOpen = $client !== null;
        $client ??= $clients[0];

        $this->render('clients', [
            'pageTitle' => $isOpen ? $client['name'] : 'Klienci',
            'activePanelLink' => 'clients',
            'isPanelSubpage' => $isOpen,
            ...self::MECHANIC,
            'panelScreenTitle' => $isOpen ? 'Klient' : 'Klienci',
            'isOpen' => $isOpen,
            'summary' => sprintf(
                '%s, %s. Kolejność według nazwisk.',
                $this->pluralize(count($clients), 'klient', 'klientów', 'klientów'),
                $this->pluralize(array_sum(array_map(
                    static fn (array $client): int => count($client['cars']),
                    $clients,
                )), 'auto', 'auta', 'aut'),
            ),
            'clientRows' => array_map(
                fn (array $listed): array => $this->clientRow($listed, $listed['id'] === $client['id']),
                $clients,
            ),
            'client' => $client,
            'visitRows' => array_map($this->visitRow(...), $this->workshop->findOrdersByClient($client['id'])),
        ]);
    }

    private function clientRow(array $client, bool $isCurrent): array
    {
        return [
            'title' => $client['name'],
            'value' => $this->pluralize(count($client['cars']), 'auto', 'auta', 'aut'),
            'meta' => implode(', ', array_column($client['cars'], 'plate')),
            'url' => '/clients/' . $client['id'],
            'status' => null,
            'statusLabel' => null,
            'current' => $isCurrent,
        ];
    }

    private function visitRow(array $order): array
    {
        $visit = $this->presentOrder($order);

        return [
            'title' => $visit['service'],
            'value' => $visit['amount'],
            'meta' => $visit['date'] . ' · ' . $visit['plate'],
            'url' => $visit['estimateUrl'],
            'status' => $visit['status'],
            'statusLabel' => $visit['statusLabel'],
            'current' => false,
        ];
    }
}
