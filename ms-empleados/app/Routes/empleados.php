<?php

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use App\Controllers\EmpleadoController;
use App\Middleware\AuthMiddleware;

//Definición de rutas protegidas para la gestión de empleados ms-empleados
return function (App $app) {
    $app->group('/empleados', function (RouteCollectorProxy $group) {
        $group->get('', [EmpleadoController::class, 'listar']);
        $group->get('/{id:[0-9]+}', [EmpleadoController::class, 'obtenerPorId']);
        $group->post('', [EmpleadoController::class, 'crear']);
        $group->put('/{id:[0-9]+}', [EmpleadoController::class, 'actualizar']);
        $group->patch('/{id:[0-9]+}/estado', [EmpleadoController::class, 'cambiarEstado']);
    })->add(new AuthMiddleware());
};
