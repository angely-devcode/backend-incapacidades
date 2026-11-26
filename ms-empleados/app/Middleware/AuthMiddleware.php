<?php

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, RequestHandler $handler): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if ($authHeader === '') {
            $serverParams = $request->getServerParams();
            $authHeader = $serverParams['HTTP_AUTHORIZATION'] ?? '';
        }

        // Verificar que venga el formato "Bearer <token_hex_64_caracteres>"
        if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($authHeader), $matches)) {
            return $this->unauthorizedResponse('Acceso denegado. Token de sesión no proporcionado o inválido.');
        }

        // Adjuntar el token validado a la petición por si el controlador lo necesita
        $request = $request->withAttribute('token', $matches[1]);

        return $handler->handle($request);
    }

    private function unauthorizedResponse(string $mensaje): Response
    {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode([
            'mensaje' => $mensaje
        ]));

        return $response
            ->withStatus(401)
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Access-Control-Allow-Origin', '*');
    }
}