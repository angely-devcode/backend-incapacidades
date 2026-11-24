<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Models\Usuario;

class AuthController
{
    public function login(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];

        $identificador = trim($datos['identificador'] ?? '');
        $contrasena = $datos['contrasena'] ?? '';

        // 1. Validar que los campos obligatorios no vengan vacíos
        if ($identificador === '' || $contrasena === '') {
            return $this->jsonResponse($response, [
                'mensaje' => 'Debe ingresar su usuario o correo y su contraseña.'
            ], 400);
        }

        // 2. Buscar el usuario por nombre de usuario o por correo electrónico
        $usuario = Usuario::where('usuario', $identificador)
            ->orWhere('correo', $identificador)
            ->first();

        // 3. Verificar existencia y contraseña
        if (!$usuario || $usuario->contrasena !== $contrasena) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Usuario, correo o contraseña incorrectos.'
            ], 401);
        }

        // 4. Verificar que el usuario esté activo en el sistema
        if ($usuario->estado !== 'activo') {
            return $this->jsonResponse($response, [
                'mensaje' => 'Este usuario se encuentra inactivo. Contacte al administrador.'
            ], 403);
        }

        // 5. Generar token simple y actualizar estado de sesión en MySQL
        $token = bin2hex(random_bytes(32));
        $usuario->token = $token;
        $usuario->sesion_activa = true;
        $usuario->save();

        // 6. Retornar token e información básica del usuario al frontend
        return $this->jsonResponse($response, [
            'mensaje' => 'Inicio de sesión exitoso.',
            'token' => $token,
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'usuario' => $usuario->usuario,
                'rol' => $usuario->rol
            ]
        ], 200);
    }

    private function jsonResponse(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}