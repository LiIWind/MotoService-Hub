<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Identity;
use App\Model\Order;
use App\Service\AuthorizationService;

// Wspólna część kontrolerów panelu warsztatu: zalogowana osoba, nazwy statusów i zapis danych zlecenia dla widoków.
abstract class PanelController extends AppController
{
    protected const STATUS_LABELS = [
        'in_progress' => 'W trakcie',
        'waiting' => 'Czeka na klienta',
        'ready' => 'Gotowe do odbioru',
        'planned' => 'Zaplanowane',
        'picked_up' => 'Odebrane',
        'cancelled' => 'Anulowana',
    ];

    // Biała lista wartości ?status= i zarazem kolejność zakładek.
    protected const FILTERS = [
        'in_progress' => 'W trakcie',
        'waiting' => 'Czeka na klienta',
        'ready' => 'Gotowe',
        'planned' => 'Zaplanowane',
        'picked_up' => 'Odebrane',
        'cancelled' => 'Anulowane',
    ];

    protected const WEEKDAYS = [1 => 'Poniedziałek', 'Wtorek', 'Środa', 'Czwartek', 'Piątek', 'Sobota', 'Niedziela'];

    protected const MONTHS = [
        1 => 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca',
        'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia',
    ];

    public function __construct(protected readonly Identity $identity, private readonly string $logoutToken)
    {
    }

    protected function panelUserData(): array
    {
        $parts = preg_split('/\s+/u', trim($this->identity->getName()));
        $initials = mb_substr($parts[0], 0, 1);
        if (count($parts) > 1) {
            $initials .= mb_substr(end($parts), 0, 1);
        }
        $admin = AuthorizationService::canViewRevenue($this->identity);

        return [
            'panelUserName' => $this->identity->getName(),
            'panelUserRole' => $admin ? 'administrator' : 'mechanik',
            'panelUserInitials' => mb_strtoupper($initials),
            'panelUserKind' => $this->identity->getRole(),
            'canViewRevenue' => $admin,
            'canManageUsers' => AuthorizationService::canManageUsers($this->identity),
            'logoutToken' => $this->logoutToken,
        ];
    }

    // Parametr może przyjść jako tablica (?status[]=x), więc najpierw sprawdzany jest typ. Nieznana wartość = wszystkie.
    protected function requestedStatus(): ?string
    {
        $status = $_GET['status'] ?? null;

        return is_string($status) && isset(self::FILTERS[$status]) ? $status : null;
    }

    protected function filterByStatus(array $orders, ?string $status): array
    {
        if ($status === null) {
            return $orders;
        }

        return array_filter($orders, static fn (Order $order): bool => $order->getStatus() === $status);
    }

    /** @param Order[] $orders */
    protected function statusFilters(array $orders, ?string $current, string $url): array
    {
        $counts = array_count_values(array_map(static fn (Order $order): string => $order->getStatus(), $orders));
        $separator = str_contains($url, '?') ? '&' : '?';
        $filters = [
            'all' => [
                'label' => 'Wszystkie',
                'count' => count($orders),
                'url' => $url,
                'current' => $current === null,
                'visibility' => 'all',
            ],
        ];

        foreach (self::FILTERS as $status => $label) {
            $filters[$status] = [
                'label' => $label,
                'count' => $counts[$status] ?? 0,
                'url' => $url . $separator . 'status=' . $status,
                'current' => $current === $status,
                'visibility' => 'all',
            ];
        }

        return $filters;
    }

    protected function dialNumber(string $phone): string
    {
        $number = str_replace(' ', '', $phone);

        return str_starts_with($number, '+') ? $number : '+48' . $number;
    }

    protected function presentOrder(Order $order): array
    {
        return [
            'number' => $order->getNumber(),
            'boardUrl' => '/board?date=' . $order->getStartsAt()->format('Y-m-d'),
            'estimateUrl' => $order->getEstimateState() === null ? null : '/estimates/' . $order->getId(),
            'clientUrl' => '/clients/' . $order->getClientId(),
            'client' => $order->getClientName(),
            'plate' => $order->getPlate(),
            'car' => $order->getMake() . ' ' . $order->getModel(),
            'service' => $order->getServiceName(),
            'station' => $order->getStationNumber(),
            'status' => $order->getStatus(),
            'statusLabel' => self::STATUS_LABELS[$order->getStatus()],
            'date' => $order->getStartsAt()->format('d.m.Y'),
            'time' => $order->getStartsAt()->format('G:i'),
            'amount' => $this->formatMoney($order->getTotalInGrosze() ?? 0),
        ];
    }
}
