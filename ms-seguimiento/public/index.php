<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Factory\AppFactory;

//Cargar dependencias y conexión a base de datos
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Config/database.php';

$app = AppFactory::create();

//Middlewares base de Slim 4
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

//Habilitar peticiones de options para CORS
$app->options('/{routes:.+}', function (Request $request, Response $response) {
    return $response;
});

//Middleware global CORS
$app->add(function (Request $request, RequestHandler $handler): Response {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
});

//Ruta de verificacion del microservicio
$app->get('/ping', function (Request $request, Response $response) {
    $payload = json_encode([
        'status' => 'ok',
        'mensaje' => 'ms-seguimiento activo en puerto 8004'
    ]);
    $response->getBody()->write($payload);
    return $response->withHeader('Content-Type', 'application/json');
});

// Cargar rutas del módulo de seguimiento
$seguimientosRoutes = require __DIR__ . '/../app/Routes/seguimientos.php';
$seguimientosRoutes($app);

$app->run();
