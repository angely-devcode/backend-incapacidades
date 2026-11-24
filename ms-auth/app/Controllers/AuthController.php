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

        if ($identificador === '' || $contrasena === '') {
            return $this->jsonResponse($response, [
                'mensaje' => 'Debe ingresar su usuario o correo y su contraseña.'
            ], 400);
        }

        $usuario = Usuario::where('usuario', $identificador)
            ->orWhere('correo', $identificador)
            ->first();

        if (!$usuario || $usuario->contrasena !== $contrasena) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Usuario, correo o contraseña incorrectos.'
            ], 401);
        }

        if ($usuario->estado !== 'activo') {
            return $this->jsonResponse($response, [
                'mensaje' => 'Este usuario se encuentra inactivo. Contacte al administrador.'
            ], 403);
        }

        $token = bin2hex(random_bytes(32));
        $usuario->token = $token;
        $usuario->sesion_activa = true;
        $usuario->save();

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

    public function validarSesion(Request $request, Response $response): Response
    {
        $token = $this->extraerToken($request);

        if (!$token) {
            return $this->jsonResponse($response, [
                'valida' => false,
                'mensaje' => 'Token de sesión no proporcionado.'
            ], 401);
        }

        $usuario = Usuario::where('token', $token)
            ->where('sesion_activa', true)
            ->first();

        if (!$usuario || $usuario->estado !== 'activo') {
            return $this->jsonResponse($response, [
                'valida' => false,
                'mensaje' => 'Sesión inválida o expirada.'
            ], 401);
        }

        return $this->jsonResponse($response, [
            'valida' => true,
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'usuario' => $usuario->usuario,
                'rol' => $usuario->rol
            ]
        ], 200);
    }

    public function logout(Request $request, Response $response): Response
    {
        $token = $this->extraerToken($request);

        if (!$token) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Token no proporcionado para cerrar sesión.'
            ], 400);
        }

        $usuario = Usuario::where('token', $token)->first();

        if ($usuario) {
            $usuario->token = null;
            $usuario->sesion_activa = false;
            $usuario->save();
        }

        return $this->jsonResponse($response, [
            'mensaje' => 'Sesión cerrada correctamente.'
        ], 200);
    }

    private function extraerToken(Request $request): ?string
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if ($authHeader === '') {
            $serverParams = $request->getServerParams();
            $authHeader = $serverParams['HTTP_AUTHORIZATION'] ?? '';
        }

        if (preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    private function jsonResponse(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}