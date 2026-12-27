<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Identity;
use App\Model\ReservationRequest;
use App\Repository\CarRepository;
use App\Repository\OrderRepository;
use App\Repository\ServiceRepository;
use App\Transaction;
use Closure;
use DateTimeImmutable;
use DateTimeZone;

final class ReservationService
{
    /** @param Closure(): DateTimeImmutable $clock */
    public function __construct(
        private readonly Transaction $transaction,
        private readonly CarRepository $cars,
        private readonly ServiceRepository $services,
        private readonly OrderRepository $orders,
        private readonly AvailabilityService $availability,
        private readonly Closure $clock,
    ) {
    }

    public function book(Identity $client, ReservationRequest $request): int
    {
        $issue = $this->validate($request);

        return $this->transaction->run(function () use ($client, $request, $issue): int {
            $carId = $request->getCarId();
            // Osobne zapytanie po blokadzie widzi także rezerwację, na którą czekaliśmy.
            if (!$this->cars->lockOwned($carId, $client->getId())) {
                throw new ClientRequestException(404);
            }
            $service = $this->services->findForBooking($request->getServiceId());
            if ($service === null) {
                throw new ClientRequestException(404);
            }

            $days = $this->availability->slots($service, $carId, ($this->clock)());
            foreach ($days[$request->getDay()] ?? [] as $slot) {
                if ($slot->getStart()->format('H:i') !== $request->getTime()) {
                    continue;
                }
                foreach ($slot->getStationIds() as $stationId) {
                    $id = $this->orders->tryCreateReservation(
                        $carId, $service->getId(), $stationId, $slot->getStart(), $slot->getEnd(), $issue,
                    );
                    if ($id !== null) {
                        return $id;
                    }
                }
                break;
            }

            throw new ClientRequestException(409, ['time' => 'Termin nie jest już dostępny. Wybierz inną godzinę.']);
        });
    }

    public static function validTime(string $time): bool
    {
        return preg_match('/\A(?:[01][0-9]|2[0-3]):00\z/', $time) === 1;
    }

    private function validate(ReservationRequest $request): string
    {
        $errors = [];
        $day = $request->getDay();
        $date = str_contains($day, "\0") ? false
            : DateTimeImmutable::createFromFormat('!Y-m-d', $day, new DateTimeZone('Europe/Warsaw'));
        if (!$date || $date->format('Y-m-d') !== $day || $date->format('Y') === '0000') {
            $errors['day'] = 'Wybierz prawidłowy dzień wizyty.';
        }
        if (!self::validTime($request->getTime())) {
            $errors['time'] = 'Wybierz pełną godzinę rozpoczęcia wizyty.';
        }
        if (!$request->hasAcceptedTerms()) {
            $errors['termsAccepted'] = 'Zaakceptuj regulamin warsztatu.';
        }
        $issue = str_replace(["\r\n", "\r"], "\n", $request->getDescription());
        if (str_contains($issue, "\0") || !mb_check_encoding($issue, 'UTF-8')) {
            $errors['description'] = 'Opis zawiera nieprawidłowe znaki.';
        } elseif (mb_strlen($issue) > 500) {
            $errors['description'] = 'Skróć opis do 500 znaków.';
        }
        if ($errors !== []) {
            throw new ClientRequestException(422, $errors);
        }

        return $issue;
    }
}
