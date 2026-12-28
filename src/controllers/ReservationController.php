<?php

declare(strict_types=1);

namespace App\Controller;

use App\JsonRequest;
use App\JsonResponse;
use App\Model\Car;
use App\Model\Identity;
use App\Model\Order;
use App\Model\ReservationRequest;
use App\Model\Service;
use App\Repository\CarRepository;
use App\Repository\OrderRepository;
use App\Repository\ServiceRepository;
use App\Service\AvailabilityService;
use App\Service\CarService;
use App\Service\ClientRequestException;
use App\Service\ReservationService;
use App\Service\SessionService;
use App\VisitProgress;
use Closure;
use DateTimeImmutable;
use InvalidArgumentException;

final class ReservationController extends AppController
{
    private const BOOKING_FIELDS = ['carId', 'serviceId', 'day', 'time', 'description', 'termsAccepted'];

    public function __construct(
        private readonly Identity $client,
        private readonly SessionService $session,
        private readonly OrderRepository $orders,
        private readonly ServiceRepository $services,
        private readonly CarRepository $cars,
        private readonly CarService $carService,
        private readonly AvailabilityService $availability,
        private readonly Closure $clock,
        private readonly ReservationService $booking,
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

    public function availability(): void
    {
        $query = array_intersect_key($_GET, array_flip(['serviceId', 'carId', 'day']));
        $errors = [];
        if (!array_key_exists('serviceId', $query)) {
            $errors['serviceId'] = 'Wybierz usługę.';
        }
        if (!array_key_exists('carId', $query)) {
            $errors['carId'] = 'Wybierz pojazd.';
        }
        if ($errors) {
            JsonResponse::error(422, $errors);
            return;
        }

        try {
            $data = $this->formData($query, api: true);
        } catch (ClientRequestException $error) {
            JsonResponse::error($error->getCode(), $error->getErrors());
            return;
        }

        $service = $data['service'];
        $car = $data['car'];
        $days = [];
        foreach ($data['days'] as $date => $info) {
            $days[] = [
                'date' => $date, 'label' => $info['label'],
                'weekday' => $info['weekday'], 'countLabel' => $info['count'],
            ];
        }
        $times = [];
        foreach ($data['times'] as $start => $end) {
            $times[] = ['start' => $start, 'end' => $end];
        }
        JsonResponse::send(200, ['data' => [
            'serviceId' => (string) $service->getId(),
            'carId' => (string) $car->getId(),
            'service' => [
                'name' => $service->getName(),
                'description' => $service->getDescription(),
                'durationMinutes' => $service->getDurationMinutes(),
                'price' => $data['price'],
            ],
            'vehicleLabel' => $car->getMake() . ' ' . $car->getModel() . ' · ' . $car->getPlate(),
            'days' => $days,
            'day' => $data['day'],
            'times' => $times,
        ]]);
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

    public function store(): void
    {
        $this->session->verifyCsrfToken($_POST['csrfToken'] ?? null);
        $fields = array_intersect_key($_POST, array_flip(self::BOOKING_FIELDS));
        $accepted = ($_POST['termsAccepted'] ?? null) === '1';

        try {
            $request = $this->bookingRequest($fields, $accepted);
            $id = $this->book($request);
            $this->redirect('/reservation/' . $id);
        } catch (ClientRequestException $error) {
            if ($error->getCode() === 404) {
                $this->renderNotFound();

                return;
            }
            http_response_code($error->getCode());
            if ($error->getCode() === 409 && $request->getDescription() !== '') {
                $fields['retry'] = $this->session->rememberIssue(
                    $request->getCarId(), $request->getServiceId(), $request->getDescription(),
                );
            }
            $this->renderForm(
                array_filter($fields, 'is_string'),
                bookingErrors: $error->getErrors(),
                accepted: $accepted,
            );
        }
    }

    public function storeJson(): void
    {
        $this->session->verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        $raw = file_get_contents('php://input');
        try {
            $fields = JsonRequest::parse($_SERVER['CONTENT_TYPE'] ?? '', $raw === false ? '' : $raw);
        } catch (InvalidArgumentException $error) {
            JsonResponse::error($error->getCode());
            return;
        }

        if (array_diff_key($fields, array_flip(self::BOOKING_FIELDS))) {
            JsonResponse::error(422, ['form' => 'Żądanie zawiera niedozwolone pola.']);
            return;
        }
        try {
            $request = $this->bookingRequest($fields, ($fields['termsAccepted'] ?? null) === '1');
            $id = $this->book($request);
        } catch (ClientRequestException $error) {
            JsonResponse::error($error->getCode(), $error->getErrors());
            return;
        }

        header('Location: /reservation/' . $id, true, 201);
        JsonResponse::send(201, ['data' => [
            'orderId' => (string) $id,
            'number' => Order::numberFor($id),
        ]]);
    }

    private function book(ReservationRequest $request): int
    {
        $id = $this->booking->book($this->client, $request);
        $this->session->forgetIssue();

        return $id;
    }

    private function bookingRequest(array $fields, bool $accepted): ReservationRequest
    {
        $carId = $this->positiveId($fields['carId'] ?? null);
        $serviceId = $this->positiveId($fields['serviceId'] ?? null);
        $errors = [];
        if ($carId === null) {
            $errors['carId'] = 'Wybierz pojazd.';
        }
        if ($serviceId === null) {
            $errors['serviceId'] = 'Wybierz usługę.';
        }
        foreach (['day', 'time', 'description'] as $name) {
            if (array_key_exists($name, $fields) && !is_string($fields[$name])) {
                $errors[$name] = 'Podaj pojedynczą wartość.';
            }
        }
        if ($errors !== []) {
            throw new ClientRequestException(422, $errors);
        }

        return new ReservationRequest(
            $carId, $serviceId, $fields['day'] ?? '', $fields['time'] ?? '', $fields['description'] ?? '', $accepted,
        );
    }

    private function renderForm(
        array $query,
        array $values = [],
        array $errors = [],
        array $bookingErrors = [],
        bool $accepted = false,
    ): void {
        $data = $this->formData($query, $bookingErrors);
        $retry = $query['retry'] ?? null;
        $previousIssue = $data['service'] && $data['car'] && is_string($retry)
            ? $this->session->previousIssue($retry, $data['car']->getId(), $data['service']->getId()) : null;
        $this->render('reservation-form', [
            'pageTitle' => 'Rezerwacja wizyty',
            'activeNav' => 'board',
            'logoutToken' => $this->session->csrfToken(),
            'bookingErrors' => $bookingErrors,
            'retry' => $previousIssue !== null ? $retry : null,
            'description' => $bookingErrors ? ($query['description'] ?? '') : ($previousIssue ?? ''),
            'accepted' => $accepted,
            'carValues' => $values,
            'carErrors' => $errors,
        ] + $data);
    }

    private function formData(array $query, array $bookingErrors = [], bool $api = false): array
    {
        $now = ($this->clock)();
        $services = $this->services->findAll();
        $cars = $this->cars->findByOwnerId($this->client->getId());
        $service = $this->selection($services, $query, 'serviceId', $bookingErrors !== []);
        $car = $this->selection($cars, $query, 'carId', $bookingErrors !== []);
        $canChooseTime = $service !== null && $car !== null;
        $slots = $canChooseTime
            ? $this->availability->slots($service, $car->getId(), $now)
            : array_fill_keys(array_keys($this->availability->days($now)), []);

        if ($api && $slots === []) {
            unset($query['day']);
        }
        if ($bookingErrors !== []) {
            // Po odrzuceniu POST zachowujemy tylko wybory pasujące do aktualnej listy.
            if (!isset($slots[$query['day'] ?? ''])) {
                unset($query['day'], $query['time']);
            }
            if (isset($bookingErrors['time']) || !ReservationService::validTime($query['time'] ?? '')) {
                unset($query['time']);
            }
        }
        return [
            'services' => $services,
            'cars' => $cars,
            'service' => $service,
            'car' => $car,
            'price' => $service ? $this->formatMoney($service->getBasePriceInGrosze()) : null,
        ] + $this->schedule($slots, $query, $canChooseTime, $now);
    }

    /** @param list<Service>|list<Car> $items */
    private function selection(array $items, array $query, string $key, bool $recover): Service|Car|null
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

        if ($recover) {
            return $items[0] ?? null;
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
        if ($hint !== null && (!is_string($hint) || !ReservationService::validTime($hint))) {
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
