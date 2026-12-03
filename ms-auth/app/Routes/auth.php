<?php

use Slim\App;
use App\Controllers\AuthController;

//Definición de rutas públicas de autenticación para ms-auth
return function (App $app) {
    $app->post('/login', [AuthController::class, 'login']);
    $app->post('/logout', [AuthController::class, 'logout']);
    $app->get('/validar-sesion', [AuthController::class, 'validarSesion']);
};