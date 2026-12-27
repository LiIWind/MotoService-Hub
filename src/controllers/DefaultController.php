<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Identity;
use App\Model\Service;
use App\Repository\ServiceRepository;
use App\Service\AuthorizationService;
use App\Service\AvailabilityService;
use DateTimeImmutable;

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

    private const BOARD_DAYS = 4;
    private const FEATURED_LIMIT = 5;

    public function __construct(
        private readonly ServiceRepository $serviceRepository,
        private readonly ?Identity $identity,
        private readonly string $csrfToken,
        private readonly AvailabilityService $availability,
        private readonly DateTimeImmutable $now,
    ) {
    }

    public function index(): void
    {
        $days = array_slice($this->availability->days($this->now), 0, self::BOARD_DAYS, true);
        $requested = $_GET['date'] ?? null;
        $date = is_string($requested) && isset($days[$requested]) ? $requested : array_key_first($days);
        $calendar = $days[$date] ?? null;
        $board = $calendar === null
            ? ['boardHours' => [], 'stations' => [], 'freeHours' => 0]
            : $this->availability->publicBoard($calendar, $this->now);
        $tabs = [];
        foreach ($days as $key => $day) {
            $weekday = ['Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'Sob', 'Nd'][(int) $day->getDay()->format('N') - 1];
            $tabs[] = [
                'label' => $weekday . ' ' . $day->getDay()->format('d.m'),
                'url' => '/?date=' . $key . '#tablica',
                'current' => $key === $date,
            ];
        }
        $services = $this->serviceRepository->findFeatured(self::FEATURED_LIMIT);
        $serviceCount = $this->serviceRepository->countAll();

        $staff = $this->identity !== null && AuthorizationService::canViewPanel($this->identity);
        $reservationUrl = $this->identity === null ? '/login' : '/reservation';
        if ($staff) {
            $reservationUrl = '/board' . ($date === null ? '' : '?date=' . $date);
        }
        $timeUrls = [];
        foreach ($board['boardHours'] as $hour) {
            $time = str_pad($hour, 5, '0', STR_PAD_LEFT);
            $timeUrls[$time] = $this->reservationLink($reservationUrl, ['day' => $date, 'time' => $time]);
        }

        $this->render('home', $board + [
            'tabs' => $tabs,
            'boardDate' => $calendar?->getDay()->format('d.m.Y'),
            'openingHours' => $calendar?->hoursLabel(),
            'timeUrls' => $timeUrls,
            'staff' => $staff,
            'logoutToken' => $this->identity === null ? null : $this->csrfToken,
            'reservationUrl' => $reservationUrl,
            'statusUrl' => $staff ? '/orders' : ($this->identity === null ? '/login' : '/visits'),
            'pageTitle' => 'MotoService Hub',
            'photoColumns' => $this->photoColumns(),
            'photoStrip' => $this->photoStrip(),
            'serviceCards' => array_map(fn (Service $service): array => $this->serviceCard($service, $reservationUrl), $services),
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

    private function reservationLink(string $url, array $parameters): string
    {
        return $url === '/reservation' ? $url . '?' . http_build_query($parameters) : $url;
    }

    private function serviceCard(Service $service, string $reservationUrl): array
    {
        return [
            'name' => $service->getName(),
            'description' => preg_split('/(?<=\.)\s+/u', $service->getDescription(), 2)[0],
            'url' => $this->reservationLink($reservationUrl, ['serviceId' => $service->getId()]),
            'details' => sprintf(
                'od %s · %d min · %s',
                $this->formatMoney($service->getBasePriceInGrosze(), showZeroGrosze: false),
                $service->getDurationMinutes(),
                AvailabilityService::equipmentName($service->getStationType()),
            ),
        ];
    }

    private function frame(string $photo, string $caption, string $size, string $tone): array
    {
        return self::PHOTOS[$photo] + ['caption' => $caption, 'size' => $size, 'tone' => $tone];
    }
}
