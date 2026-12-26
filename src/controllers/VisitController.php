<?php

declare(strict_types=1);

namespace App\Controller;

final class VisitController extends AppController
{
    public function __construct(private readonly string $logoutToken)
    {
    }

    public function index(): void
    {
        $this->render('visits', [
            'logoutToken' => $this->logoutToken,
            'pageTitle' => 'Demo · Moje wizyty',
            'activeNav' => 'visits',
            'visitNumber' => 'MS-2481',
            'mechanicQuestion' => $this->sampleMechanicQuestion(),
            'statusSteps' => $this->sampleStatusSteps(),
            'estimate' => $this->sampleEstimate(),
            'lastEmail' => $this->sampleLastEmail(),
            'serviceHistory' => $this->sampleServiceHistory(),
        ]);
    }

    // Przykładowe dane z prototypu w Figmie, dopóki nie powstanie warstwa modelu.
    private function sampleMechanicQuestion(): array
    {
        return [
            'author' => 'Marek Nowak, mechanik',
            'time' => '10:25',
            'datetime' => '2026-11-03T10:25',
            'quote' => '„Tarcze przednie mają 20,4 mm przy minimum 21 mm. Zalecam wymianę razem z klockami, '
                . 'inaczej nowe klocki szybko się zużyją.”',
            // Krótsze wersje tekstów z ekranu mobilnego w prototypie.
            'quoteShort' => '„Tarcze przednie mają 20,4 mm przy minimum 21 mm. Zalecam wymianę razem z klockami.”',
            'photo' => [
                'src' => '/images/issue-lift.jpg',
                'alt' => 'Mechanik mierzy tarczę hamulcową auta na podnośniku',
                'caption' => 'Zdjęcie od mechanika, 10:24',
            ],
            // Twarde spacje trzymają kwotę z walutą w jednej linii.
            'costLine' => "Tarcze przód 350,00\u{00A0}zł · robocizna 0,5\u{00A0}h 60,00\u{00A0}zł",
            'acceptLabel' => 'Zgadzam się, dopisz 410,00 zł',
            'acceptLabelShort' => 'Zgadzam się',
            'declineLabel' => 'Nie teraz',
            'totals' => [
                ['label' => 'Razem teraz', 'amount' => '500,00 zł', 'emphasis' => false],
                ['label' => 'Po zgodzie', 'amount' => '910,00 zł', 'emphasis' => true],
            ],
        ];
    }

    private function sampleStatusSteps(): array
    {
        return [
            [
                'title' => 'Przyjęte',
                'detail' => 'sob 31.10, 14:05',
                'detailShort' => 'sob 14:05',
                'current' => false,
            ],
            [
                'title' => 'Potwierdzone',
                'detail' => 'sob 31.10, 14:20, link z e-maila',
                'detailShort' => 'sob 14:20',
                'current' => false,
            ],
            [
                'title' => 'W trakcie',
                'detail' => 'stanowisko 2 od 9:04, czeka na decyzję od 10:25',
                'detailShort' => 'stanowisko 2 od 9:04',
                'current' => true,
            ],
            [
                'title' => 'Gotowe do odbioru',
                'detail' => 'ok. 12:30 po zgodzie, ok. 11:30 bez',
                'detailShort' => 'ok. 12:30',
                'current' => false,
            ],
        ];
    }

    private function sampleEstimate(): array
    {
        return [
            ['label' => 'Klocki hamulcowe przód', 'amount' => '320,00 zł', 'kind' => 'item'],
            ['label' => 'Robocizna 1,5 h', 'amount' => '180,00 zł', 'kind' => 'item'],
            ['label' => 'Razem teraz', 'amount' => '500,00 zł', 'kind' => 'total'],
            ['label' => 'Do decyzji: tarcze przód i 0,5 h', 'amount' => '410,00 zł', 'kind' => 'pending'],
            ['label' => 'Razem po zgodzie', 'amount' => '910,00 zł', 'kind' => 'pending'],
        ];
    }

    private function sampleLastEmail(): array
    {
        return [
            'sentAt' => 'wt 3.11, 10:26',
            'subject' => 'Pytanie o tarcze, Corolla KR 4X21B',
            'body' => 'Dzień dobry Pani Anno, podczas wymiany klocków mechanik zmierzył tarcze przednie. '
                . 'Mają 20,4 mm przy minimum 21 mm. Prosimy o decyzję w panelu albo telefonicznie: 12 345 67 89.',
        ];
    }

    private function sampleServiceHistory(): array
    {
        return [
            [
                'date' => '12.09.2026',
                'datetime' => '2026-09-12',
                'service' => 'Wymiana oleju i filtrów',
                'mechanic' => 'Piotr Wiśniewski',
                'status' => 'picked_up',
                'statusLabel' => 'Odebrane',
                'cost' => '289,00 zł',
            ],
            [
                'date' => '03.06.2026',
                'datetime' => '2026-06-03',
                'service' => 'Serwis klimatyzacji',
                'mechanic' => 'Marek Nowak',
                'status' => 'picked_up',
                'statusLabel' => 'Odebrane',
                'cost' => '219,00 zł',
            ],
            [
                'date' => '18.04.2026',
                'datetime' => '2026-04-18',
                'service' => 'Diagnostyka komputerowa',
                'mechanic' => '—',
                'status' => 'cancelled',
                'statusLabel' => 'Anulowana',
                'cost' => '0,00 zł',
            ],
        ];
    }
}
