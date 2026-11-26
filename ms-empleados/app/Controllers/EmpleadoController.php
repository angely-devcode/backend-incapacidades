<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Models\Empleado;

class EmpleadoController
{
    public function listar(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $buscar = trim($params['buscar'] ?? '');
        $estado = trim($params['estado'] ?? '');

        $query = Empleado::query()->orderBy('id', 'desc');

        if ($estado !== '' && in_array($estado, ['activo', 'inactivo'], true)) {
            $query->where('estado', $estado);
        }

        if ($buscar !== '') {
            $query->where(function ($q) use ($buscar) {
                $q->where('nombres', 'LIKE', "%{$buscar}%")
                  ->orWhere('apellidos', 'LIKE', "%{$buscar}%")
                  ->orWhere('documento', 'LIKE', "%{$buscar}%")
                  ->orWhere('correo', 'LIKE', "%{$buscar}%")
                  ->orWhere('cargo', 'LIKE', "%{$buscar}%")
                  ->orWhere('area', 'LIKE', "%{$buscar}%");
            });
        }

        $empleados = $query->get();

        return $this->jsonResponse($response, [
            'total'     => $empleados->count(),
            'empleados' => $empleados
        ], 200);
    }

    public function obtenerPorId(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $empleado = Empleado::find($id);

        if (!$empleado) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Empleado no encontrado.'
            ], 404);
        }

        return $this->jsonResponse($response, [
            'empleado' => $empleado
        ], 200);
    }

    public function crear(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];

        $nombres      = trim($datos['nombres'] ?? '');
        $apellidos    = trim($datos['apellidos'] ?? '');
        $documento    = trim($datos['documento'] ?? '');
        $correo       = trim($datos['correo'] ?? '');
        $telefono     = trim($datos['telefono'] ?? '');
        $cargo        = trim($datos['cargo'] ?? '');
        $area         = trim($datos['area'] ?? '');
        $fechaIngreso = trim($datos['fecha_ingreso'] ?? '');

        if (
            $nombres === '' ||
            $apellidos === '' ||
            $documento === '' ||
            $correo === '' ||
            $telefono === '' ||
            $cargo === '' ||
            $area === '' ||
            $fechaIngreso === ''
        ) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Todos los campos (nombres, apellidos, documento, correo, telefono, cargo, area y fecha_ingreso) son obligatorios.'
            ], 400);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonResponse($response, [
                'mensaje' => 'El formato del correo electrónico no es válido.'
            ], 400);
        }

        $duplicado = Empleado::where('documento', $documento)
            ->orWhere('correo', $correo)
            ->first();

        if ($duplicado) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Ya existe un empleado registrado con ese documento o correo electrónico.'
            ], 409);
        }

        $empleado = Empleado::create([
            'nombres'       => $nombres,
            'apellidos'     => $apellidos,
            'documento'     => $documento,
            'correo'        => $correo,
            'telefono'      => $telefono,
            'cargo'         => $cargo,
            'area'          => $area,
            'fecha_ingreso' => $fechaIngreso,
            'estado'        => 'activo'
        ]);

        return $this->jsonResponse($response, [
            'mensaje'  => 'Empleado registrado exitosamente.',
            'empleado' => $empleado
        ], 201);
    }

    public function actualizar(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $empleado = Empleado::find($id);

        if (!$empleado) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Empleado no encontrado.'
            ], 404);
        }

        $datos = $request->getParsedBody() ?? [];

        $nombres      = trim($datos['nombres'] ?? '');
        $apellidos    = trim($datos['apellidos'] ?? '');
        $documento    = trim($datos['documento'] ?? '');
        $correo       = trim($datos['correo'] ?? '');
        $telefono     = trim($datos['telefono'] ?? '');
        $cargo        = trim($datos['cargo'] ?? '');
        $area         = trim($datos['area'] ?? '');
        $fechaIngreso = trim($datos['fecha_ingreso'] ?? '');

        if (
            $nombres === '' ||
            $apellidos === '' ||
            $documento === '' ||
            $correo === '' ||
            $telefono === '' ||
            $cargo === '' ||
            $area === '' ||
            $fechaIngreso === ''
        ) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Todos los campos (nombres, apellidos, documento, correo, telefono, cargo, area y fecha_ingreso) son obligatorios.'
            ], 400);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return $this->jsonResponse($response, [
                'mensaje' => 'El formato del correo electrónico no es válido.'
            ], 400);
        }

        // Validar duplicados excluyendo al empleado actual
        $duplicado = Empleado::where('id', '!=', $id)
            ->where(function ($q) use ($documento, $correo) {
                $q->where('documento', $documento)
                  ->orWhere('correo', $correo);
            })
            ->first();

        if ($duplicado) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Otro empleado ya tiene registrado ese documento o correo electrónico.'
            ], 409);
        }

        $empleado->update([
            'nombres'       => $nombres,
            'apellidos'     => $apellidos,
            'documento'     => $documento,
            'correo'        => $correo,
            'telefono'      => $telefono,
            'cargo'         => $cargo,
            'area'          => $area,
            'fecha_ingreso' => $fechaIngreso
        ]);

        return $this->jsonResponse($response, [
            'mensaje'  => 'Datos del empleado actualizados correctamente.',
            'empleado' => $empleado
        ], 200);
    }

    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $empleado = Empleado::find($id);

        if (!$empleado) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Empleado no encontrado.'
            ], 404);
        }

        $datos = $request->getParsedBody() ?? [];
        $nuevoEstado = trim($datos['estado'] ?? '');

        if ($nuevoEstado !== '' && in_array($nuevoEstado, ['activo', 'inactivo'], true)) {
            $empleado->estado = $nuevoEstado;
        } else {
            // Si no se especifica estado en el body, alterna automáticamente
            $empleado->estado = ($empleado->estado === 'activo') ? 'inactivo' : 'activo';
        }

        $empleado->save();

        return $this->jsonResponse($response, [
            'mensaje'  => "Estado del empleado actualizado a '{$empleado->estado}'.",
            'empleado' => $empleado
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