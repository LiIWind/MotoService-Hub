<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Identity;
use App\Model\Service;
use App\Repository\ServiceRepository;
use App\Service\AuthorizationService;

final class DefaultController extends AppController
{
    // Zdjęcia warsztatu z prototypu w Figmie: ścieżka i wymiary pliku (atrybuty width i height rezerwują miejsce przed wczytaniem).
    private const PHOTOS = [
        'mechanic' => ['src' => '/images/issue-mechanic.jpg', 'width' => 668, 'height' => 1000],
        'lift' => ['src' => '/images/issue-lift.jpg', 'width' => 668, 'height' => 1000],
        'tools' => ['src' => '/images/workshop-tools.jpg', 'width' => 1000, 'height' => 668],
        'street' => ['src' => '/images/workshop-street.jpg', 'width' => 1000, 'height' => 749],
        'archive' => ['src' => '/images/workshop-archive.jpg', 'width' => 1000, 'height' => 745],
    ];

    // Miejsce w arkuszu zdjęć, w którym widok wstawia tekst powitalny zamiast kadru.
    private const INTRO = 'intro';

    // Godziny pracy warsztatu na tablicy stanowisk: pierwsza godzina i liczba godzinnych pól w dniu.
    private const OPENING_HOUR = 7;
    private const BOARD_HOURS = 11;

    private const FEATURED_LIMIT = 5;

    public function __construct(
        private readonly ServiceRepository $serviceRepository,
        private readonly ?Identity $identity,
        private readonly string $csrfToken,
    ) {
    }

    public function index(): void
    {
        $stations = $this->stations();
        $services = $this->serviceRepository->findFeatured(self::FEATURED_LIMIT);
        $serviceCount = $this->serviceRepository->countAll();

        $staff = $this->identity !== null && AuthorizationService::canViewPanel($this->identity);
        $this->render('home', [
            'staff' => $staff,
            'logoutToken' => $this->identity === null ? null : $this->csrfToken,
            'reservationUrl' => $staff ? '/board' : ($this->identity === null ? '/login' : '/reservation'),
            'statusUrl' => $staff ? '/orders' : ($this->identity === null ? '/login' : '/visits'),
            'pageTitle' => 'MotoService Hub',
            'photoColumns' => $this->photoColumns(),
            'photoStrip' => $this->photoStrip(),
            'boardHours' => array_map(
                fn (int $hour): string => $this->hourLabel($hour),
                range(self::OPENING_HOUR, self::OPENING_HOUR + self::BOARD_HOURS - 1),
            ),
            'stations' => $stations,
            'freeHours' => $this->countFreeHours($stations),
            'serviceCards' => array_map($this->serviceCard(...), $services),
            'openCard' => isset($services[3]) ? 3 : 0,
            'serviceCountLabel' => $this->pluralize($serviceCount, 'usługa', 'usługi', 'usług'),
        ]);
    }

    // Arkusz zdjęć na górze strony (Web 01): kolumny kadrów, a w środkowej kolumnie między kadrami tekst powitalny (INTRO).
    // 'size' to wysokość kadru (short, medium, tall), 'tone' to kolor paska z podpisem.
    private function photoColumns(): array
    {
        return [
            [
                $this->frame('mechanic', 'Stanowisko z podnośnikiem', 'tall', 'surface'),
                $this->frame('tools', 'Klucze płaskie na ścianie', 'medium', 'inverse'),
                $this->frame('street', 'Kraków, Kazimierz', 'short', 'stone'),
            ],
            [
                $this->frame('archive', 'Warsztat, 1943', 'medium', 'inverse-raised'),
                $this->frame('lift', 'Zawieszenie na podnośniku', 'tall', 'surface'),
                $this->frame('mechanic', 'Rano, 7:00', 'short', 'inverse'),
            ],
            [
                $this->frame('tools', 'Ściana narzędzi', 'medium', 'stone'),
                self::INTRO,
                $this->frame('street', 'ul. Józefa Dietla', 'medium', 'inverse-raised'),
            ],
            [
                $this->frame('lift', 'Kolumna podnośnika', 'tall', 'surface'),
                $this->frame('archive', 'Hala napraw, 1943', 'medium', 'inverse'),
                $this->frame('tools', 'Komplet 8–32 mm', 'short', 'stone'),
            ],
            [
                $this->frame('street', 'Widok na Wawel', 'medium', 'inverse-raised'),
                $this->frame('mechanic', 'Popołudnie na hali', 'tall', 'surface'),
                $this->frame('archive', 'Archiwum Fortepan', 'short', 'inverse'),
            ],
        ];
    }

    // Pasek zdjęć nad formularzem statusu: kadry wąskie, kwadratowe i szerokie na zmianę.
    private function photoStrip(): array
    {
        $photos = ['mechanic', 'tools', 'archive', 'street', 'lift', 'mechanic', 'tools', 'archive', 'street', 'lift', 'mechanic', 'tools'];
        $shapes = ['narrow', 'square', 'wide'];
        $strip = [];

        foreach ($photos as $index => $photo) {
            $strip[] = self::PHOTOS[$photo] + ['shape' => $shapes[$index % count($shapes)]];
        }

        return $strip;
    }

    private function serviceCard(Service $service): array
    {
        $station = match ($service->getStationType()) {
            'lift' => 'podnośnik kolumnowy',
            'alignment' => 'geometria kół',
            'tyres' => 'opony i diagnostyka',
        };

        return [
            'service' => $service,
            'details' => sprintf(
                'od %s · %d min · %s',
                $this->formatMoney($service->getBasePriceInGrosze(), showZeroGrosze: false),
                $service->getDurationMinutes(),
                $station,
            ),
        ];
    }

    private function frame(string $photo, string $caption, string $size, string $tone): array
    {
        return self::PHOTOS[$photo] + ['caption' => $caption, 'size' => $size, 'tone' => $tone];
    }

    // Tablica stanowisk na wtorek z prototypu. Każde stanowisko to bloki po kolei od otwarcia: zlecenie (busy),
    // termin wybrany przez klienta (selected) albo wolne godziny (free); długości bloków sumują się do BOARD_HOURS.
    private function stations(): array
    {
        return [
            $this->station('Stanowisko 1', 'podnośnik kolumnowy', [
                $this->busy(5, 'KWI 5520', 'Rozrząd'),
                $this->free(2),
                $this->busy(3, 'KR 1PL86', 'Sprzęgło'),
                $this->free(1),
            ]),
            $this->station('Stanowisko 2', 'podnośnik kolumnowy', [
                $this->busy(1, 'KR 7T331', 'Olej'),
                $this->free(1),
                ['status' => 'selected', 'hours' => 2],
                $this->busy(2, 'KRA 22041', 'Klimatyzacja'),
                $this->free(2),
                $this->busy(3, 'KR 3MN10', 'Amortyzatory'),
            ]),
            $this->station('Stanowisko 3', 'geometria kół', [
                $this->free(1),
                $this->busy(1, 'KR 9LM02', 'Geometria'),
                $this->free(3),
                $this->busy(1, 'KMY 0591', 'Geometria'),
                $this->free(5),
            ]),
            $this->station('Stanowisko 4', 'opony i diagnostyka', [
                $this->busy(2, 'KR 8HH20', 'Opony'),
                $this->free(1),
                $this->busy(1, 'KWI 1203', 'Diagnostyka'),
                $this->free(7),
            ]),
        ];
    }

    // Rozkłada bloki na pola tablicy z godziną początku i końca. Wolny blok dzieli na pojedyncze godziny,
    // bo każdą wolną godzinę można zarezerwować osobno.
    private function station(string $name, string $equipment, array $blocks): array
    {
        $slots = [];
        $hour = self::OPENING_HOUR;

        foreach ($blocks as $block) {
            $parts = $block['status'] === 'free' ? array_fill(0, $block['hours'], ['hours' => 1] + $block) : [$block];

            foreach ($parts as $slot) {
                $slots[] = $slot + [
                    'start' => $this->hourLabel($hour),
                    'end' => $this->hourLabel($hour + $slot['hours']),
                ];
                $hour += $slot['hours'];
            }
        }

        return ['name' => $name, 'equipment' => $equipment, 'slots' => $slots];
    }

    private function busy(int $hours, string $plate, string $job): array
    {
        return ['status' => 'busy', 'hours' => $hours, 'plate' => $plate, 'job' => $job];
    }

    private function free(int $hours): array
    {
        return ['status' => 'free', 'hours' => $hours];
    }

    private function countFreeHours(array $stations): int
    {
        $count = 0;

        foreach ($stations as $station) {
            foreach ($station['slots'] as $slot) {
                $count += $slot['status'] === 'free' ? 1 : 0;
            }
        }

        return $count;
    }

    private function hourLabel(int $hour): string
    {
        return $hour . ':00';
    }
}
