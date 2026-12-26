<?php

declare(strict_types=1);

use App\Controller\ClientController;
use App\Controller\DefaultController;
use App\Controller\ErrorController;
use App\Controller\EstimateController;
use App\Controller\OrderController;
use App\Controller\ReservationController;
use App\Controller\RevenueController;
use App\Controller\SecurityController;
use App\Controller\VisitController;
use App\Controller\WorkshopController;
use App\Database;
use App\DatabaseException;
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
use App\Service\AuthService;
use App\Service\SessionService;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$session = new SessionService(($_SERVER['HTTPS'] ?? '') === 'on');
// Tożsamość i dane strony korzystają z jednego połączenia, otwieranego na żądanie.
$database = static function (): PDO {
    static $pdo;
    return $pdo ??= (new Database())->connect();
};
$auth = new AuthService(static fn () => new UserRepository($database()), $session);

$logoutToken = static fn (): ?string => $auth->currentUser() === null ? null : $session->csrfToken();

$routing = new Routing([
    VisitController::class => static fn () => new VisitController($logoutToken()),
    SecurityController::class => static fn () => new SecurityController($auth, $session),
    DefaultController::class => static fn () => new DefaultController(
        new ServiceRepository($database()),
    ),
    OrderController::class => static fn () => new OrderController(
        new OrderRepository($database()),
    ),
    ClientController::class => static function () use ($database): ClientController {
        $pdo = $database();

        return new ClientController(new UserRepository($pdo), new CarRepository($pdo), new OrderRepository($pdo));
    },
    EstimateController::class => static function () use ($database): EstimateController {
        $pdo = $database();

        return new EstimateController(new OrderRepository($pdo), new EstimateRepository($pdo));
    },
    WorkshopController::class => static function () use ($database, $logoutToken): WorkshopController {
        $pdo = $database();

        return new WorkshopController(
            new StationRepository($pdo),
            new OpeningHoursRepository($pdo),
            new OrderRepository($pdo),
            new EstimateRepository($pdo),
            $logoutToken(),
        );
    },
    RevenueController::class => static fn () => new RevenueController(
        new RevenueRepository($database()),
        $logoutToken(),
    ),
]);

$routing->get('/reservation', ReservationController::class, 'index');
$routing->get('/reservation/{id}', ReservationController::class, 'show');
$routing->get('/login', SecurityController::class, 'login');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'storeRegistration');
$routing->post('/login', SecurityController::class, 'authenticate');
$routing->post('/logout', SecurityController::class, 'logout');
$routing->get('/visits', VisitController::class, 'index');
$routing->get('/board', WorkshopController::class, 'board');
$routing->get('/orders', OrderController::class, 'index');
$routing->get('/clients', ClientController::class, 'index');
$routing->get('/clients/{id}', ClientController::class, 'show');
$routing->get('/estimates', EstimateController::class, 'index');
$routing->get('/estimates/{id}', EstimateController::class, 'show');
$routing->get('/revenue', RevenueController::class, 'index');
$routing->get('/', DefaultController::class, 'index');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $auth->currentUser();
    }
    $routeFound = $routing->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
    );

    if (!$routeFound) {
        (new ErrorController())->notFound();
    }
} catch (AccessDenied $exception) {
    (new ErrorController())->denied($exception->getCode());
} catch (DatabaseException $exception) {
    error_log($exception->getMessage());
    (new ErrorController())->unavailable();
}
