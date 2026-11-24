<?php

use Slim\App;
use App\Controllers\AuthController;

return function (App $app) {
    $app->post('/login', [AuthController::class, 'login']);
    $app->post('/logout', [AuthController::class, 'logout']);
    $app->get('/validar-sesion', [AuthController::class, 'validarSesion']);
};