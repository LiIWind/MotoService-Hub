<?php

declare(strict_types=1);

namespace App\Controller;

final class ReservationController extends AppController
{
    private const SAMPLE_RESERVATION_ID = 1;

    public function __construct(private readonly string $logoutToken)
    {
    }

    public function index(): void
    {
        $issueDescription = 'Piszczenie przy hamowaniu, szczególnie na mokrej nawierzchni. '
            . 'Od wczoraj świeci się kontrolka ABS.';

        $this->render('reservation-form', [
            'logoutToken' => $this->logoutToken,
            'pageTitle' => 'Demo · Rezerwacja wizyty',
            'heading' => 'Hamulce we wtorek, 3 listopada',
            'reservation' => $this->sampleReservation(),
            'days' => [
                ['date' => '2026-11-02', 'label' => 'Pn 2', 'availability' => '3 wolne', 'free' => true, 'selected' => false],
                ['date' => '2026-11-03', 'label' => 'Wt 3', 'availability' => '4 wolne', 'free' => true, 'selected' => true],
                ['date' => '2026-11-04', 'label' => 'Śr 4', 'availability' => 'brak', 'free' => false, 'selected' => false],
                ['date' => '2026-11-05', 'label' => 'Cz 5', 'availability' => '6 wolnych', 'free' => true, 'selected' => false],
                ['date' => '2026-11-06', 'label' => 'Pt 6', 'availability' => '2 wolne', 'free' => true, 'selected' => false],
                ['date' => '2026-11-07', 'label' => 'Sob 7', 'availability' => '1 wolna', 'free' => true, 'selected' => false],
            ],
            'timeSlots' => [
                ['time' => '7:00', 'status' => 'zajęte', 'free' => false, 'selected' => false],
                ['time' => '8:00', 'status' => 'wolne', 'free' => true, 'selected' => false],
                ['time' => '9:00', 'status' => 'do 11:00', 'free' => true, 'selected' => true],
                ['time' => '10:00', 'status' => 'zajęte', 'free' => false, 'selected' => false],
                ['time' => '11:00', 'status' => 'zajęte', 'free' => false, 'selected' => false],
                ['time' => '12:00', 'status' => 'wolne', 'free' => true, 'selected' => false],
                ['time' => '13:00', 'status' => 'wolne', 'free' => true, 'selected' => false],
                ['time' => '14:00', 'status' => 'zajęte', 'free' => false, 'selected' => false],
                ['time' => '15:00', 'status' => 'zajęte', 'free' => false, 'selected' => false],
                ['time' => '16:00', 'status' => 'zajęte', 'free' => false, 'selected' => false],
            ],
            'photos' => [
                [
                    'src' => '/images/issue-lift.jpg',
                    'alt' => 'Zawieszenie auta na podnośniku',
                    'name' => 'IMG_4021.jpg',
                    'size' => '2,1 MB',
                ],
                [
                    'src' => '/images/issue-mechanic.jpg',
                    'alt' => 'Mechanik przy aucie na hali',
                    'name' => 'IMG_4022.jpg',
                    'size' => '1,8 MB',
                ],
            ],
            'issueDescription' => $issueDescription,
            'issueLength' => mb_strlen($issueDescription),
            'activeNav' => 'board',
        ]);
    }

    public function show(int $id): void
    {
        if ($id !== self::SAMPLE_RESERVATION_ID) {
            $this->renderNotFound();

            return;
        }

        $this->render('reservation', [
            'logoutToken' => $this->logoutToken,
            'pageTitle' => 'Demo · Rezerwacja nr ' . $id,
            'reservationId' => $id,
            'reservation' => $this->sampleReservation(),
            'confirmation' => [
                'deadline' => 'niedzieli, 14:05',
                'deadlineDatetime' => '2026-11-01T14:05',
                'startHour' => '9:00',
            ],
            'statusSteps' => $this->sampleStatusSteps(),
            'activeNav' => 'board',
        ]);
    }

    // Przykładowe dane z prototypu w Figmie, dopóki nie powstanie warstwa modelu.
    private function sampleReservation(): array
    {
        return [
            'service' => 'Hamulce: klocki przód',
            'serviceDetails' => 'ok. 90 min · od 320 zł · podnośnik kolumnowy',
            'vehicle' => 'Toyota Corolla 1.8 Hybrid',
            'vehicleDetails' => 'KR 4X21B · 2019 · 84 210 km',
            'vehicleShort' => 'Toyota Corolla · KR 4X21B',
            'term' => 'wtorek 3.11, 9:00–11:00',
            'termHours' => '9:00–11:00',
            'termDay' => 'wtorek, 3 listopada',
            'termDatetime' => '2026-11-03T09:00',
            'workstation' => '2, podnośnik kolumnowy',
            'photoCount' => '2 pliki',
            'estimatedCost' => 'od 320 zł',
        ];
    }

    // Etapy tuż po wysłaniu formularza; te same cztery etapy w dniu naprawy pokazują Moje wizyty.
    private function sampleStatusSteps(): array
    {
        return [
            [
                'title' => 'Przyjęte',
                'detail' => 'sob 31.10, 14:05',
                'detailShort' => 'sob 14:05',
                'current' => true,
            ],
            [
                'title' => 'Potwierdzone',
                'detail' => 'gdy klikniesz link z e-maila',
                'detailShort' => 'po kliknięciu linku',
                'current' => false,
            ],
            [
                'title' => 'W trakcie',
                'detail' => 'wt 3.11 od 9:00, stanowisko 2',
                'detailShort' => 'wt 3.11 od 9:00',
                'current' => false,
            ],
            [
                'title' => 'Gotowe do odbioru',
                'detail' => 'e-mail z kosztorysem i godziną odbioru',
                'detailShort' => 'damy znać e-mailem',
                'current' => false,
            ],
        ];
    }
}
