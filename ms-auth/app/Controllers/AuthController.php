<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Models\Usuario;

//Controlador encargado de gestionar el inicio, validación y cierre de sesión
class AuthController
{
    //Autentica el usuario mediente su usuario/correo y contraseña
    //Genera un token aleatorio de sesion y activa el estado en la base de datos
    public function login(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];

        $identificador = trim($datos['identificador'] ?? '');
        $contrasena = $datos['contrasena'] ?? '';

        //Validar que se hayan enviado ambos campos
        if ($identificador === '' || $contrasena === '') {
            return $this->jsonResponse($response, [
                'mensaje' => 'Debe ingresar su usuario o correo y su contraseña.'
            ], 400);
        }

        //Buscar al usuario por su nombre de usuario o correo electronico
        $usuario = Usuario::where('usuario', $identificador)
            ->orWhere('correo', $identificador)
            ->first();

        // Verificar existencia y coincidencia de contraseña
        if (!$usuario || $usuario->contrasena !== $contrasena) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Usuario, correo o contraseña incorrectos.'
            ], 401);
        }

        // Impedir el acceso si la cuenta se encuentra inactiva
        if ($usuario->estado !== 'activo') {
            return $this->jsonResponse($response, [
                'mensaje' => 'Este usuario se encuentra inactivo. Contacte al administrador.'
            ], 403);
        }

        // Generar token simple seguro de 64 caracteres hexadecimales y registrar sesión activa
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

    //Verifica si el token enviado en la cabecera Authorization corresponde a una sesión activa
    public function validarSesion(Request $request, Response $response): Response
    {
        $token = $this->extraerToken($request);

        if (!$token) {
            return $this->jsonResponse($response, [
                'valida' => false,
                'mensaje' => 'Token de sesión no proporcionado.'
            ], 401);
        }

        // Consultar el usuario asociado al token que tenga sesión activa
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

    //Invalida el token en la base de datos y marca la sesión como inactiva.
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

    //Extrae el token Bearer del encabezado HTTP Authorization.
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

    //Construye y retorna una respuesta HTTP estándar en formato JSON.
    private function jsonResponse(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
