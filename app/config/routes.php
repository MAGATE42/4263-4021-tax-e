<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ClientController;
use App\Controller\HomeController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [ClientController::class, 'index']);

    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/clients', [ClientController::class, 'index']);
        $router->get('/clients/new', [ClientController::class, 'create']);
        $router->post('/clients', [ClientController::class, 'store']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'show']);
        $router->get('/clients/@id:[0-9]+/edit', [ClientController::class, 'edit']);
        $router->post('/clients/@id:[0-9]+', [ClientController::class, 'update']);
        $router->post('/clients/@id:[0-9]+/delete', [ClientController::class, 'delete']);
    }
}, [SecurityHeadersMiddleware::class]);