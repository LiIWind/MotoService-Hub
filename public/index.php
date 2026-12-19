<?php

declare(strict_types=1);

use App\Controller\ClientController;
use App\Controller\DefaultController;
use App\Controller\EstimateController;
use App\Controller\OrderController;
use App\Controller\ReservationController;
use App\Controller\SecurityController;
use App\Controller\VisitController;
use App\Controller\WorkshopController;
use App\Routing;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$routing = new Routing();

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
$routing->get('/revenue', WorkshopController::class, 'revenue');
$routing->get('/', DefaultController::class, 'index');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    (new DefaultController())->notFound();
}