<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Car;
use App\Model\Identity;
use App\Model\Service;
use App\Repository\CarRepository;
use App\Repository\OrderRepository;
use App\Repository\ServiceRepository;
use App\Service\AvailabilityService;
use App\Service\CarService;
use App\Service\ClientRequestException;
use App\Service\SessionService;
use App\VisitProgress;
use Closure;
use DateTimeImmutable;

final class ReservationController extends AppController
{
    public function __construct(
        private readonly Identity $client,
        private readonly SessionService $session,
        private readonly OrderRepository $orders,
        private readonly ServiceRepository $services,
        private readonly CarRepository $cars,
        private readonly CarService $carService,
        private readonly AvailabilityService $availability,
        private readonly Closure $clock,
    ) {
    }

    public function index(): void
    {
        try {
            $this->renderForm($_GET);
        } catch (ClientRequestException $error) {
            $this->renderNotFound();
        }
    }

    public function addCar(): void
    {
        $this->session->verifyCsrfToken($_POST['csrfToken'] ?? null);
        $fields = array_intersect_key($_POST, array_flip(['plate', 'make', 'model', 'productionYear', 'mileage']));
        $context = [];
        try {
            if (array_key_exists('serviceId', $_POST)) {
                $id = $this->positiveId($_POST['serviceId']);
                if ($id === null || $this->services->findById($id) === null) {
                    throw new ClientRequestException(422, ['serviceId' => 'Wybierz usługę ponownie.']);
                }
                $context['serviceId'] = (string) $id;
            }
            if (array_key_exists('day', $_POST)) {
                $day = $_POST['day'];
                if (!is_string($day) || !isset($this->availability->days(($this->clock)())[$day])) {
                    throw new ClientRequestException(422, ['day' => 'Wybierz ponownie dzień wizyty.']);
                }
                $context['day'] = $day;
            }
            $carId = $this->carService->add($this->client, $fields);
            $this->redirect('/reservation?' . http_build_query(['carId' => $carId] + $context));
        } catch (ClientRequestException $error) {
            http_response_code($error->getCode());
            $this->renderForm($context, array_filter($fields, 'is_string'), $error->getErrors());
        }
    }

    private function renderForm(
        array $query,
        array $values = [],
        array $errors = [],
    ): void {
        $now = ($this->clock)();
        $services = $this->services->findAll();
        $cars = $this->cars->findByOwnerId($this->client->getId());
        $service = $this->selection($services, $query, 'serviceId');
        $car = $this->selection($cars, $query, 'carId');
        $canChooseTime = $service !== null && $car !== null;
        $slots = $canChooseTime
            ? $this->availability->slots($service, $car->getId(), $now)
            : array_fill_keys(array_keys($this->availability->days($now)), []);

        $this->render('reservation-form', [
            'pageTitle' => 'Rezerwacja wizyty',
            'activeNav' => 'board',
            'logoutToken' => $this->session->csrfToken(),
            'services' => $services,
            'cars' => $cars,
            'service' => $service,
            'car' => $car,
            'price' => $service ? $this->formatMoney($service->getBasePriceInGrosze()) : null,
            'carValues' => $values,
            'carErrors' => $errors,
        ] + $this->schedule($slots, $query, $canChooseTime, $now));
    }

    /** @param list<Service>|list<Car> $items */
    private function selection(array $items, array $query, string $key): Service|Car|null
    {
        if (!array_key_exists($key, $query)) {
            return $items[0] ?? null;
        }
        $id = $this->positiveId($query[$key]);
        foreach ($items as $item) {
            if ($item->getId() === $id) {
                return $item;
            }
        }

        throw new ClientRequestException(404);
    }

    private function schedule(array $slots, array $query, bool $canChooseTime, DateTimeImmutable $now): array
    {
        $day = $canChooseTime ? (array_key_first(array_filter($slots)) ?? array_key_first($slots)) : null;
        if (array_key_exists('day', $query)) {
            $day = $query['day'];
            if (!is_string($day) || !isset($slots[$day])) {
                throw new ClientRequestException(404);
            }
        }
        $hint = $query['time'] ?? null;
        if ($hint !== null && (!is_string($hint) || !preg_match('/\A(?:[01][0-9]|2[0-3]):00\z/', $hint))) {
            throw new ClientRequestException(404);
        }

        $days = [];
        foreach ($slots as $date => $choices) {
            $localDate = $now->modify($date);
            $days[$date] = [
                'label' => $localDate->format('d.m.Y'),
                'weekday' => ['Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'Sob', 'Nd'][(int) $localDate->format('N') - 1],
                'count' => $this->pluralize(count($choices), 'termin', 'terminy', 'terminów'),
            ];
        }
        $times = [];
        foreach ($slots[$day] ?? [] as $slot) {
            $times[$slot->getStart()->format('H:i')] = $slot->getEnd()->format('H:i');
        }

        return [
            'days' => $days,
            'day' => $day,
            'times' => $times,
            'hint' => $hint,
            'unavailableHint' => $hint !== null && !isset($times[$hint]),
        ];
    }

    public function show(int $id): void
    {
        $clientId = $this->client->getId();
        $order = $this->orders->findByIdForClient($id, $clientId);
        if ($order === null) {
            $this->renderNotFound();

            return;
        }

        $service = $this->services->findById($order->getServiceId());
        $this->render('reservation', [
            'logoutToken' => $this->session->csrfToken(),
            'pageTitle' => 'Rezerwacja ' . $order->getNumber(),
            'reservation' => VisitProgress::summary($order),
            'issue' => $order->getIssue(),
            'price' => $service === null ? null : $this->formatMoney($service->getBasePriceInGrosze()),
            'statusSteps' => VisitProgress::steps($order, $this->orders->findStatusHistory($id, $clientId)),
            'activeNav' => 'visits',
        ]);
    }
}
