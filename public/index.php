<?php

declare(strict_types=1);

use App\Controller\AdminUserController;
use App\Controller\ClientController;
use App\Controller\DefaultController;
use App\Controller\ErrorController;
use App\Controller\EstimateController;
use App\Controller\OrderController;
use App\Controller\ReservationController;
use App\Controller\RevenueController;
use App\Controller\SecurityController;
use App\Controller\UserApiController;
use App\Controller\VisitController;
use App\Controller\WorkshopController;
use App\Database;
use App\DatabaseException;
use App\JsonResponse;
use App\Model\Identity;
use App\Repository\CarRepository;
use App\Repository\EstimateRepository;
use App\Repository\OpeningHoursRepository;
use App\Repository\OrderRepository;
use App\Repository\RevenueRepository;
use App\Repository\ServiceRepository;
use App\Repository\StationRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\AccessDenied;
use App\Service\AccountService;
use App\Service\AuthService;
use App\Service\AuthorizationService;
use App\Service\AvailabilityService;
use App\Service\CarService;
use App\Service\EstimateDecisionService;
use App\Service\ReservationService;
use App\Service\SessionService;
use App\Transaction;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$isApi = $path === '/api' || str_starts_with($path, '/api/');

try {
    $session = new SessionService(($_SERVER['HTTPS'] ?? '') === 'on');
    // Tożsamość i dane strony korzystają z jednego połączenia, otwieranego na żądanie.
    $database = static function (): PDO {
        static $pdo;
        return $pdo ??= (new Database())->connect();
    };
    $auth = new AuthService(static fn () => new UserRepository($database()), $session);

    $authorization = new AuthorizationService();
    $access = static fn (string $area): Identity => $authorization->requireAccess($auth->currentUser(), $area);

    $routing = new Routing([
        SecurityController::class => static fn () => new SecurityController($auth, $session),
        AdminUserController::class => static fn () => new AdminUserController(
            $access('users'), $session->csrfToken(),
        ),
        UserApiController::class => static function () use ($access, $session, $database): UserApiController {
            $admin = $access('users');
            $pdo = $database();
            return new UserApiController(
                $admin, $session, new AccountService(new UserRepository($pdo), new Transaction($pdo)),
            );
        },
        DefaultController::class => static fn () => new DefaultController(
            new ServiceRepository($database()), $auth->currentUser(), $session->csrfToken(),
            new AvailabilityService(
                new OpeningHoursRepository($database()), new StationRepository($database()), new OrderRepository($database()),
            ),
            new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw')),
        ),
        VisitController::class => static function () use ($access, $session, $database): VisitController {
            $client = $access('client');
            $pdo = $database();

            $orders = new OrderRepository($pdo);
            $estimates = new EstimateRepository($pdo);

            return new VisitController(
                $client, $session, $orders, $estimates,
                new EstimateDecisionService(new Transaction($pdo), $orders, $estimates),
            );
        },
        ReservationController::class => static function () use ($access, $session, $database): ReservationController {
            $client = $access('client');
            $pdo = $database();

            $cars = new CarRepository($pdo);
            $orders = new OrderRepository($pdo);

            $services = new ServiceRepository($pdo);
            $availability = new AvailabilityService(
                new OpeningHoursRepository($pdo), new StationRepository($pdo), $orders,
            );
            $clock = static fn (): DateTimeImmutable => new DateTimeImmutable('now', new DateTimeZone('Europe/Warsaw'));
            $reservationService = new ReservationService(
                new Transaction($pdo), $cars, $services, $orders, $availability, $clock,
            );

            return new ReservationController(
                $client, $session, $orders, $services, $cars, new CarService($cars),
                $availability, $clock, $reservationService,
            );
        },
        OrderController::class => static fn () => new OrderController(
            $access('panel'), $session->csrfToken(),
            new OrderRepository($database()),
        ),
        ClientController::class => static fn () => new ClientController(
            $access('panel'), $session->csrfToken(),
            new UserRepository($database()), new CarRepository($database()), new OrderRepository($database()),
        ),
        EstimateController::class => static fn () => new EstimateController(
            $access('panel'), $session->csrfToken(),
            new OrderRepository($database()), new EstimateRepository($database()),
        ),
        WorkshopController::class => static fn () => new WorkshopController(
            $access('panel'), $session->csrfToken(),
            new StationRepository($database()), new OpeningHoursRepository($database()),
            new OrderRepository($database()), new EstimateRepository($database()),
        ),
        RevenueController::class => static fn () => new RevenueController(
            $access('revenue'), $session->csrfToken(),
            new RevenueRepository($database()),
        ),
    ]);

    $routing->get('/api/reservation/availability', ReservationController::class, 'availability');
    $routing->post('/api/reservation', ReservationController::class, 'storeJson');
    $routing->get('/admin/users', AdminUserController::class, 'index');
    $routing->get('/api/users', UserApiController::class, 'index');
    $routing->patch('/api/users/{id}/block', UserApiController::class, 'block');
    $routing->delete('/api/users/{id}', UserApiController::class, 'delete');
    $routing->get('/reservation', ReservationController::class, 'index');
    $routing->post('/reservation', ReservationController::class, 'store');
    $routing->post('/reservation/car', ReservationController::class, 'addCar');
    $routing->get('/reservation/{id}', ReservationController::class, 'show');
    $routing->get('/login', SecurityController::class, 'login');
    $routing->get('/register', SecurityController::class, 'register');
    $routing->post('/register', SecurityController::class, 'storeRegistration');
    $routing->post('/login', SecurityController::class, 'authenticate');
    $routing->post('/logout', SecurityController::class, 'logout');
    $routing->get('/visits', VisitController::class, 'index');
    $routing->post('/visits', VisitController::class, 'decide');
    $routing->get('/visits/{id}', VisitController::class, 'show');
    $routing->get('/board', WorkshopController::class, 'board');
    $routing->get('/orders', OrderController::class, 'index');
    $routing->get('/clients', ClientController::class, 'index');
    $routing->get('/clients/{id}', ClientController::class, 'show');
    $routing->get('/estimates', EstimateController::class, 'index');
    $routing->get('/estimates/{id}', EstimateController::class, 'show');
    $routing->get('/revenue', RevenueController::class, 'index');
    $routing->get('/', DefaultController::class, 'index');

    if (!$routing->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'])) {
        if ($isApi) {
            JsonResponse::error(404);
            return;
        }
        (new ErrorController())->notFound();
    }
} catch (AccessDenied $exception) {
    if ($isApi) {
        JsonResponse::error($exception->getCode());
        return;
    }
    (new ErrorController())->denied(
        $exception->getCode(),
        $session->userId() === null ? null : $session->csrfToken(),
    );
} catch (Throwable $exception) {
    $databaseError = $exception instanceof DatabaseException;
    $status = $databaseError ? 503 : 500;
    error_log($databaseError ? $exception->getMessage() : 'Błąd aplikacji: ' . $exception::class);
    if ($isApi) {
        JsonResponse::error($status);
        return;
    }
    (new ErrorController())->unavailable($status);
}
