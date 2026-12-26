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

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Połączenie powstaje dopiero po dopasowaniu trasy korzystającej z bazy.
$routing = new Routing([
    DefaultController::class => static fn () => new DefaultController(
        new ServiceRepository((new Database())->connect()),
    ),
    OrderController::class => static fn () => new OrderController(
        new OrderRepository((new Database())->connect()),
    ),
    ClientController::class => static function (): ClientController {
        $pdo = (new Database())->connect();

        return new ClientController(new UserRepository($pdo), new CarRepository($pdo), new OrderRepository($pdo));
    },
    EstimateController::class => static function (): EstimateController {
        $pdo = (new Database())->connect();

        return new EstimateController(new OrderRepository($pdo), new EstimateRepository($pdo));
    },
    WorkshopController::class => static function (): WorkshopController {
        $pdo = (new Database())->connect();

        return new WorkshopController(
            new StationRepository($pdo),
            new OpeningHoursRepository($pdo),
            new OrderRepository($pdo),
            new EstimateRepository($pdo),
        );
    },
    RevenueController::class => static fn () => new RevenueController(
        new RevenueRepository((new Database())->connect()),
    ),
]);

$routing->get('/reservation', ReservationController::class, 'index');
$routing->get('/reservation/{id}', ReservationController::class, 'show');
$routing->get('/login', SecurityController::class, 'login');
$routing->get('/register', SecurityController::class, 'register');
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
    $routeFound = $routing->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
    );

    if (!$routeFound) {
        (new ErrorController())->notFound();
    }
} catch (DatabaseException $exception) {
    error_log($exception->getMessage() . ' ' . $exception->getPrevious()?->getMessage());
    (new ErrorController())->unavailable();
}
