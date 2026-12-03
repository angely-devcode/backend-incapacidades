<?php

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use App\Controllers\IncapacidadController;
use App\Middleware\AuthMiddleware;

//Definición de rutas protegidas para la gestión de incapacidades médicas en ms-incapacidades
return function (App $app) {
    $app->group('/incapacidades', function (RouteCollectorProxy $group) {
        $group->get('', [IncapacidadController::class, 'listar']);
        $group->get('/{id:[0-9]+}', [IncapacidadController::class, 'obtenerPorId']);
        $group->post('', [IncapacidadController::class, 'crear']);
        $group->put('/{id:[0-9]+}', [IncapacidadController::class, 'actualizar']);
        $group->patch('/{id:[0-9]+}/estado', [IncapacidadController::class, 'cambiarEstado']);
    })->add(new AuthMiddleware());
};
