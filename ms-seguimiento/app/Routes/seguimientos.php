<?php

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use App\Controllers\SeguimientoController;
use App\Middleware\AuthMiddleware;

// Definición de rutas protegidas para la trazabilidad y seguimiento en ms-seguimiento
return function (App $app) {
    $app->group('/seguimientos', function (RouteCollectorProxy $group) {
        $group->get('', [SeguimientoController::class, 'listar']);
        $group->get('/incapacidad/{incapacidad_id:[0-9]+}', [SeguimientoController::class, 'listarPorIncapacidad']);
        $group->post('', [SeguimientoController::class, 'crear']);
    })->add(new AuthMiddleware());
};
