<?php

declare(strict_types=1);

namespace App\Controller;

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

    public function index(): void
    {
        $stations = $this->stations();

        $this->render('home', [
            'pageTitle' => 'MotoService Hub',
            'photoColumns' => $this->photoColumns(),
            'photoStrip' => $this->photoStrip(),
            'boardHours' => array_map(
                fn (int $hour): string => $this->hourLabel($hour),
                range(self::OPENING_HOUR, self::OPENING_HOUR + self::BOARD_HOURS - 1),
            ),
            'stations' => $stations,
            'freeHours' => $this->countFreeHours($stations),
            'services' => $this->services(),
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => 'Nie znaleziono strony',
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

    // Cennik w sekcji Usługi i ceny. Ceny jak w zleceniach z prototypu; 'open' to karta rozłożona na starcie (jedna naraz).
    private function services(): array
    {
        return [
            [
                'name' => 'Wymiana oleju i filtrów',
                'description' => 'Olej silnikowy z filtrem oleju, powietrza i kabinowym. Stary olej oddajemy do utylizacji.',
                'details' => 'od 289 zł · podnośnik kolumnowy',
                'open' => false,
            ],
            [
                'name' => 'Diagnostyka komputerowa',
                'description' => 'Odczyt błędów sterowników i sprawdzenie kontrolek. Wynik dostajesz e-mailem.',
                'details' => 'od 149 zł · opony i diagnostyka',
                'open' => false,
            ],
            [
                'name' => 'Serwis klimatyzacji',
                'description' => 'Odgrzybianie, kontrola szczelności i uzupełnienie czynnika.',
                'details' => 'od 219 zł · podnośnik kolumnowy',
                'open' => false,
            ],
            [
                'name' => 'Hamulce: klocki przód',
                'description' => 'Wymiana klocków z kontrolą tarcz i płynu. Jeśli tarcze są poniżej minimum, zapytamy o zgodę przed wymianą.',
                'details' => 'od 320 zł · 90 min · podnośnik kolumnowy',
                'open' => true,
            ],
            [
                'name' => 'Geometria kół',
                'description' => 'Pomiar i ustawienie zbieżności na stanowisku 3.',
                'details' => 'od 180 zł · geometria kół',
                'open' => false,
            ],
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
