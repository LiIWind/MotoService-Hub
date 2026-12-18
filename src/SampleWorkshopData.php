<?php

declare(strict_types=1);

namespace App;

// Przykładowe dane panelu warsztatu, dopóki nie powstanie baza. Metody mają kształt przyszłych repozytoriów,
// które je zastąpią. Kwoty są w groszach, a sumy liczone z pozycji kosztorysu.
final class SampleWorkshopData
{
    // Ten sam dzień co na tablicy mechanika w prototypie.
    private const TODAY = '2026-11-03';

    // W kolejności nazwisk, tak jak zwróci je ORDER BY.
    private const CLIENTS = [
        7 => ['name' => 'Ewa Dąbrowska', 'phone' => '600 118 402', 'email' => 'ewa.dabrowska@example.com'],
        9 => ['name' => 'Joanna Jankowska', 'phone' => '600 145 730', 'email' => 'joanna.jankowska@example.com'],
        5 => ['name' => 'Magdalena Kamińska', 'phone' => '600 127 655', 'email' => 'magdalena.kaminska@example.com'],
        1 => ['name' => 'Anna Kowalska', 'phone' => '600 112 934', 'email' => 'anna.kowalska@example.com'],
        8 => ['name' => 'Michał Kozłowski', 'phone' => '600 139 218', 'email' => 'michal.kozlowski@example.com'],
        12 => ['name' => 'Barbara Krawczyk', 'phone' => '600 151 086', 'email' => 'barbara.krawczyk@example.com'],
        4 => ['name' => 'Tomasz Lewandowski', 'phone' => '600 120 547', 'email' => 'tomasz.lewandowski@example.com'],
        10 => ['name' => 'Krzysztof Mazur', 'phone' => '600 148 361', 'email' => 'krzysztof.mazur@example.com'],
        11 => ['name' => 'Piekarnia Rogalik', 'phone' => '600 150 904', 'email' => 'flota@piekarnia-rogalik.example.com'],
        6 => ['name' => 'Jakub Szymański', 'phone' => '600 131 872', 'email' => 'jakub.szymanski@example.com'],
        3 => ['name' => 'Katarzyna Wójcik', 'phone' => '600 116 478', 'email' => 'katarzyna.wojcik@example.com'],
        13 => ['name' => 'Natalia Wrona', 'phone' => '600 156 293', 'email' => 'natalia.wrona@example.com'],
        2 => ['name' => 'Piotr Zieliński', 'phone' => '600 114 209', 'email' => 'piotr.zielinski@example.com'],
    ];

    private const CARS = [
        'KR 4X21B' => ['clientId' => 1, 'name' => 'Toyota Corolla', 'year' => 2019, 'mileage' => 84200],
        'KR 7T331' => ['clientId' => 2, 'name' => 'Toyota Yaris', 'year' => 2017, 'mileage' => 96400],
        'KR 2RE45' => ['clientId' => 2, 'name' => 'Renault Megane', 'year' => 2014, 'mileage' => 171300],
        'KWI 5520' => ['clientId' => 3, 'name' => 'Škoda Octavia', 'year' => 2016, 'mileage' => 178900],
        'KR 8HH20' => ['clientId' => 4, 'name' => 'VW Golf', 'year' => 2018, 'mileage' => 103700],
        'KR 9LM02' => ['clientId' => 5, 'name' => 'Škoda Fabia', 'year' => 2015, 'mileage' => 122500],
        'KWI 1203' => ['clientId' => 6, 'name' => 'Kia Ceed', 'year' => 2020, 'mileage' => 61800],
        'KRA 22041' => ['clientId' => 7, 'name' => 'Ford Focus', 'year' => 2013, 'mileage' => 189600],
        'KMY 0591' => ['clientId' => 8, 'name' => 'Opel Astra', 'year' => 2012, 'mileage' => 204100],
        'KR 1PL86' => ['clientId' => 9, 'name' => 'VW Passat', 'year' => 2014, 'mileage' => 216800],
        'KR 3MN10' => ['clientId' => 10, 'name' => 'Audi A4', 'year' => 2016, 'mileage' => 154300],
        'KR 5PK10' => ['clientId' => 11, 'name' => 'Renault Kangoo', 'year' => 2019, 'mileage' => 142600],
        'KR 5PK11' => ['clientId' => 11, 'name' => 'Citroën Berlingo', 'year' => 2021, 'mileage' => 88900],
        'KR 6JZ18' => ['clientId' => 12, 'name' => 'Honda Jazz', 'year' => 2011, 'mileage' => 133200],
        'KWI 7704' => ['clientId' => 13, 'name' => 'Mazda 3', 'year' => 2018, 'mileage' => 79500],
    ];

    private const ORDERS = [
        1577 => ['plate' => 'KWI 5520', 'startsAt' => '2026-03-14 09:00', 'service' => 'Wymiana oleju', 'station' => 2, 'status' => 'picked_up'],
        1690 => ['plate' => 'KR 8HH20', 'startsAt' => '2026-04-11 10:00', 'service' => 'Wymiana opon', 'station' => 4, 'status' => 'picked_up'],
        1704 => ['plate' => 'KR 4X21B', 'startsAt' => '2026-04-18 08:00', 'service' => 'Diagnostyka komputerowa', 'station' => 4, 'status' => 'cancelled'],
        1811 => ['plate' => 'KR 5PK10', 'startsAt' => '2026-05-20 07:00', 'service' => 'Wymiana opon', 'station' => 4, 'status' => 'picked_up'],
        1862 => ['plate' => 'KR 4X21B', 'startsAt' => '2026-06-03 11:00', 'service' => 'Serwis klimatyzacji', 'station' => 2, 'status' => 'picked_up'],
        2257 => ['plate' => 'KR 4X21B', 'startsAt' => '2026-09-12 09:00', 'service' => 'Wymiana oleju i filtrów', 'station' => 2, 'status' => 'picked_up'],
        2459 => ['plate' => 'KR 5PK11', 'startsAt' => '2026-10-30 07:00', 'service' => 'Wymiana oleju', 'station' => 2, 'status' => 'picked_up'],
        2460 => ['plate' => 'KRA 22041', 'startsAt' => '2026-10-30 13:00', 'service' => 'Diagnostyka', 'station' => 4, 'status' => 'picked_up'],
        2463 => ['plate' => 'KR 2RE45', 'startsAt' => '2026-11-02 10:00', 'service' => 'Diagnostyka', 'station' => 4, 'status' => 'picked_up'],
        2465 => ['plate' => 'KR 5PK10', 'startsAt' => '2026-11-02 08:00', 'service' => 'Wymiana opon', 'station' => 4, 'status' => 'picked_up'],
        2467 => ['plate' => 'KR 6JZ18', 'startsAt' => '2026-11-02 09:00', 'service' => 'Hamulce: klocki i tarcze', 'station' => 1, 'status' => 'picked_up'],
        2468 => ['plate' => 'KWI 5520', 'startsAt' => '2026-11-03 07:00', 'service' => 'Rozrząd', 'station' => 1, 'status' => 'in_progress'],
        2472 => ['plate' => 'KR 1PL86', 'startsAt' => '2026-11-03 14:00', 'service' => 'Sprzęgło', 'station' => 1, 'status' => 'planned'],
        2474 => ['plate' => 'KR 7T331', 'startsAt' => '2026-11-03 07:00', 'service' => 'Wymiana oleju', 'station' => 2, 'status' => 'ready'],
        2476 => ['plate' => 'KR 8HH20', 'startsAt' => '2026-11-03 07:00', 'service' => 'Wymiana opon', 'station' => 4, 'status' => 'ready'],
        2477 => ['plate' => 'KR 3MN10', 'startsAt' => '2026-11-03 15:00', 'service' => 'Amortyzatory', 'station' => 2, 'status' => 'planned'],
        2479 => ['plate' => 'KR 9LM02', 'startsAt' => '2026-11-03 08:00', 'service' => 'Geometria kół', 'station' => 3, 'status' => 'ready'],
        2481 => ['plate' => 'KR 4X21B', 'startsAt' => '2026-11-03 09:00', 'service' => 'Hamulce: klocki', 'station' => 2, 'status' => 'waiting'],
        2483 => ['plate' => 'KRA 22041', 'startsAt' => '2026-11-03 11:00', 'service' => 'Serwis klimatyzacji', 'station' => 2, 'status' => 'planned'],
        2485 => ['plate' => 'KWI 1203', 'startsAt' => '2026-11-03 10:00', 'service' => 'Diagnostyka', 'station' => 4, 'status' => 'in_progress'],
        2486 => ['plate' => 'KMY 0591', 'startsAt' => '2026-11-03 12:00', 'service' => 'Geometria kół', 'station' => 3, 'status' => 'planned'],
        2488 => ['plate' => 'KR 2RE45', 'startsAt' => '2026-11-04 08:00', 'service' => 'Czujnik ABS', 'station' => 1, 'status' => 'planned'],
        2490 => ['plate' => 'KR 5PK10', 'startsAt' => '2026-11-04 09:00', 'service' => 'Wymiana oleju', 'station' => 2, 'status' => 'planned'],
        2493 => ['plate' => 'KWI 7704', 'startsAt' => '2026-11-05 10:00', 'service' => 'Geometria kół', 'station' => 3, 'status' => 'planned'],
    ];

    // Klucz to numer zlecenia; anulowana wizyta (1704) nie ma kosztorysu.
    // Pozycja: opis, kwota w groszach i decyzja klienta (agreed, pending, declined).
    private const ESTIMATES = [
        1577 => ['state' => 'accepted', 'updatedAt' => '2026-03-13 16:10', 'items' => [['Wymiana oleju i filtrów', 28900, 'agreed']]],
        1690 => ['state' => 'accepted', 'updatedAt' => '2026-04-09 12:35', 'items' => [['Wymiana i wyważenie 4 kół', 16000, 'agreed']]],
        1811 => ['state' => 'accepted', 'updatedAt' => '2026-05-19 15:02', 'items' => [['Wymiana i wyważenie 4 kół', 16000, 'agreed']]],
        1862 => ['state' => 'accepted', 'updatedAt' => '2026-06-01 18:20', 'items' => [['Serwis klimatyzacji', 21900, 'agreed']]],
        2257 => ['state' => 'accepted', 'updatedAt' => '2026-09-10 20:41', 'items' => [['Wymiana oleju i filtrów', 28900, 'agreed']]],
        2459 => ['state' => 'accepted', 'updatedAt' => '2026-10-29 13:15', 'items' => [['Wymiana oleju i filtrów', 28900, 'agreed']]],
        2460 => ['state' => 'accepted', 'updatedAt' => '2026-10-29 17:48', 'items' => [['Diagnostyka komputerowa', 14900, 'agreed']]],
        2463 => ['state' => 'accepted', 'updatedAt' => '2026-10-30 09:05', 'items' => [['Diagnostyka komputerowa', 14900, 'agreed']]],
        2465 => ['state' => 'accepted', 'updatedAt' => '2026-10-30 11:30', 'items' => [['Wymiana i wyważenie 4 kół', 16000, 'agreed']]],
        2467 => ['state' => 'accepted', 'updatedAt' => '2026-11-02 10:12', 'items' => [
            ['Klocki hamulcowe przód', 32000, 'agreed'],
            ['Robocizna 1,5 h', 18000, 'agreed'],
            ['Tarcze przód i 0,5 h', 41000, 'agreed'],
        ]],
        2468 => ['state' => 'accepted', 'updatedAt' => '2026-10-30 12:40', 'items' => [
            ['Zestaw rozrządu z pompą wody', 85000, 'agreed'],
            ['Robocizna 5 h', 60000, 'agreed'],
        ]],
        2472 => ['state' => 'draft', 'updatedAt' => '2026-11-03 08:50', 'items' => [
            ['Zestaw sprzęgła', 98000, 'agreed'],
            ['Robocizna 3 h', 36000, 'agreed'],
        ]],
        2474 => ['state' => 'accepted', 'updatedAt' => '2026-10-30 18:22', 'items' => [['Wymiana oleju i filtrów', 28900, 'agreed']]],
        2476 => ['state' => 'accepted', 'updatedAt' => '2026-10-30 19:37', 'items' => [['Wymiana i wyważenie 4 kół', 16000, 'agreed']]],
        2477 => ['state' => 'accepted', 'updatedAt' => '2026-10-31 08:14', 'items' => [
            ['Amortyzatory przód, 2 szt.', 64000, 'agreed'],
            ['Robocizna 3 h', 36000, 'agreed'],
        ]],
        2479 => [
            'state' => 'declined',
            'updatedAt' => '2026-11-03 08:35',
            'note' => '„Końcówki drążków mają luz. Warto je wymienić przy najbliższej wizycie i ustawić geometrię ponownie.”',
            'items' => [
                ['Geometria kół', 18000, 'agreed'],
                ['Końcówki drążków, 2 szt.', 26000, 'declined'],
            ],
        ],
        2481 => [
            'state' => 'waiting',
            'updatedAt' => '2026-11-03 10:26',
            'note' => '„Tarcze przednie mają 20,4 mm przy minimum 21 mm. Zalecam wymianę razem z klockami, inaczej nowe klocki szybko się zużyją.”',
            'items' => [
                ['Klocki hamulcowe przód', 32000, 'agreed'],
                ['Robocizna 1,5 h', 18000, 'agreed'],
                ['Tarcze przód i 0,5 h', 41000, 'pending'],
            ],
        ],
        2483 => ['state' => 'accepted', 'updatedAt' => '2026-10-31 16:09', 'items' => [['Serwis klimatyzacji', 21900, 'agreed']]],
        2485 => [
            'state' => 'draft',
            'updatedAt' => '2026-11-03 10:05',
            'note' => '„Po odczycie błędów dopiszę części i robociznę.”',
            'items' => [['Diagnostyka komputerowa', 14900, 'agreed']],
        ],
        2486 => ['state' => 'accepted', 'updatedAt' => '2026-11-02 09:27', 'items' => [['Geometria kół', 18000, 'agreed']]],
        2488 => ['state' => 'accepted', 'updatedAt' => '2026-11-02 12:51', 'items' => [
            ['Czujnik ABS, lewy przód', 22000, 'agreed'],
            ['Robocizna 1 h', 12000, 'agreed'],
        ]],
        2490 => ['state' => 'accepted', 'updatedAt' => '2026-11-02 14:33', 'items' => [['Wymiana oleju i filtrów', 28900, 'agreed']]],
        2493 => ['state' => 'accepted', 'updatedAt' => '2026-11-03 07:58', 'items' => [['Geometria kół', 18000, 'agreed']]],
    ];

    public function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::TODAY);
    }

    public function findClients(): array
    {
        return array_map($this->joinClient(...), array_keys(self::CLIENTS));
    }

    public function findClient(int $id): ?array
    {
        return isset(self::CLIENTS[$id]) ? $this->joinClient($id) : null;
    }

    public function findOrder(int $number): ?array
    {
        return isset(self::ORDERS[$number]) ? $this->joinOrder($number) : null;
    }

    // Od najwcześniejszego terminu.
    public function findOrdersSince(\DateTimeImmutable $since): array
    {
        return array_values(array_filter(
            $this->allOrders(),
            static fn (array $order): bool => $order['startsAt'] >= $since,
        ));
    }

    // Od najnowszej wizyty.
    public function findOrdersByClient(int $clientId): array
    {
        return array_reverse(array_filter(
            $this->allOrders(),
            static fn (array $order): bool => $order['clientId'] === $clientId,
        ));
    }

    private function allOrders(): array
    {
        $orders = array_map($this->joinOrder(...), array_keys(self::ORDERS));
        usort(
            $orders,
            static fn (array $a, array $b): int => [$a['startsAt'], $a['station']] <=> [$b['startsAt'], $b['station']],
        );

        return $orders;
    }

    private function joinClient(int $id): array
    {
        $cars = [];

        foreach (self::CARS as $plate => $car) {
            if ($car['clientId'] === $id) {
                $cars[] = ['plate' => $plate, ...$car];
            }
        }

        return ['id' => $id, ...self::CLIENTS[$id], 'cars' => $cars];
    }

    // Zlecenie razem z autem, klientem i kosztorysem, jak po JOIN-ie w bazie.
    private function joinOrder(int $number): array
    {
        $order = self::ORDERS[$number];
        $car = self::CARS[$order['plate']];
        $client = self::CLIENTS[$car['clientId']];

        return [
            ...$order,
            'number' => $number,
            'startsAt' => new \DateTimeImmutable($order['startsAt']),
            'car' => $car['name'],
            'clientId' => $car['clientId'],
            'clientName' => $client['name'],
            'clientPhone' => $client['phone'],
            'estimate' => isset(self::ESTIMATES[$number]) ? $this->buildEstimate(self::ESTIMATES[$number]) : null,
        ];
    }

    // 'total' to pozycje ze zgodą klienta, 'extra' to dodatek, na który klient jeszcze się nie zgodził albo odmówił.
    private function buildEstimate(array $estimate): array
    {
        $items = array_map(
            static fn (array $item): array => array_combine(['label', 'amount', 'decision'], $item),
            $estimate['items'],
        );
        $agreed = array_filter($items, static fn (array $item): bool => $item['decision'] === 'agreed');
        $total = array_sum(array_column($agreed, 'amount'));

        return [
            'state' => $estimate['state'],
            'updatedAt' => new \DateTimeImmutable($estimate['updatedAt']),
            'note' => $estimate['note'] ?? '',
            'items' => $items,
            'total' => $total,
            'extra' => array_sum(array_column($items, 'amount')) - $total,
        ];
    }
}
