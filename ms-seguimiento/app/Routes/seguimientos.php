<?php

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use App\Controllers\SeguimientoController;
use App\Middleware\AuthMiddleware;

return function (App $app) {
    $app->group('/seguimientos', function (RouteCollectorProxy $group) {
        $group->get('', [SeguimientoController::class, 'listar']);
        $group->get('/incapacidad/{incapacidad_id:[0-9]+}', [SeguimientoController::class, 'listarPorIncapacidad']);
        $group->post('', [SeguimientoController::class, 'crear']);
    })->add(new AuthMiddleware());
};