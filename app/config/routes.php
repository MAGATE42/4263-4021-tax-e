<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AdminUserController;
use App\Controller\AuthController;
use App\Controller\ClientController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Controller\LigneController;
use App\Controller\ProfilController;
use App\Controller\ReservationController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/login', [AuthController::class, 'loginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'registerForm']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->post('/logout', [AuthController::class, 'logout']);

    if (DatabaseFactory::isEnabled($config)) {
        // Clients
        $router->get('/clients', [ClientController::class, 'index']);
        $router->get('/clients/new', [ClientController::class, 'create']);
        $router->post('/clients', [ClientController::class, 'store']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'show']);
        $router->get('/clients/@id:[0-9]+/edit', [ClientController::class, 'edit']);
        $router->post('/clients/@id:[0-9]+', [ClientController::class, 'update']);
        $router->post('/clients/@id:[0-9]+/delete', [ClientController::class, 'delete']);

        // Lignes
        $router->get('/lignes', [LigneController::class, 'index']);
        $router->get('/lignes/new', [LigneController::class, 'create']);
        $router->post('/lignes', [LigneController::class, 'store']);
        $router->get('/lignes/@id:[0-9]+/edit', [LigneController::class, 'edit']);
        $router->post('/lignes/@id:[0-9]+', [LigneController::class, 'update']);
        $router->post('/lignes/@id:[0-9]+/delete', [LigneController::class, 'delete']);

        // Réservations
        $router->get('/reservations', [ReservationController::class, 'index']);
        $router->get('/reservations/new', [ReservationController::class, 'create']);
        $router->post('/reservations', [ReservationController::class, 'store']);
        $router->get('/reservations/@id:[0-9]+', [ReservationController::class, 'show']);
        $router->get('/reservations/@id:[0-9]+/edit', [ReservationController::class, 'edit']);
        $router->post('/reservations/@id:[0-9]+', [ReservationController::class, 'update']);
        $router->post('/reservations/@id:[0-9]+/delete', [ReservationController::class, 'delete']);

        // Dashboard
        $router->get('/dashboard', [DashboardController::class, 'index']);

        // Profil
        $router->get('/profil', [ProfilController::class, 'index']);
        $router->post('/profil/infos', [ProfilController::class, 'updateInfos']);
        $router->post('/profil/password', [ProfilController::class, 'updatePassword']);

        // Admin
        $router->get('/admin/utilisateurs', [AdminUserController::class, 'index']);
        $router->post('/admin/utilisateurs/@id:[0-9]+/role', [AdminUserController::class, 'updateRole']);
        $router->post('/admin/utilisateurs/@id:[0-9]+/delete', [AdminUserController::class, 'moveToTrash']);
        $router->get('/admin/corbeille', [AdminUserController::class, 'trash']);
        $router->post('/admin/corbeille/@id:[0-9]+/restore', [AdminUserController::class, 'restore']);
        $router->post('/admin/corbeille/@id:[0-9]+/delete', [AdminUserController::class, 'forceDelete']);
    }
}, [SecurityHeadersMiddleware::class]);