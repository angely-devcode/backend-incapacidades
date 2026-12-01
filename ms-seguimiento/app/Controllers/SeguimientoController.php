<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Models\Seguimiento;
use DateTime;

class SeguimientoController
{
    private const ESTADOS_PERMITIDOS = [
        'registrada',
        'en_revision',
        'aprobada',
        'rechazada',
        'finalizada'
    ];

    public function listar(Request $request, Response $response): Response
    {
        $params        = $request->getQueryParams();
        $incapacidadId = (int) ($params['incapacidad_id'] ?? 0);
        $estado        = trim($params['estado'] ?? '');
        $buscar        = trim($params['buscar'] ?? '');

        $query = Seguimiento::query()
            ->orderBy('fecha', 'desc')
            ->orderBy('id', 'desc');

        if ($incapacidadId > 0) {
            $query->where('incapacidad_id', $incapacidadId);
        }

        if ($estado !== '' && in_array($estado, self::ESTADOS_PERMITIDOS, true)) {
            $query->where('estado', $estado);
        }

        if ($buscar !== '') {
            $query->where(function ($q) use ($buscar) {
                $q->where('comentario', 'LIKE', "%{$buscar}%")
                  ->orWhere('usuario_responsable', 'LIKE', "%{$buscar}%");
            });
        }

        $seguimientos = $query->get();

        return $this->jsonResponse($response, [
            'total'        => $seguimientos->count(),
            'seguimientos' => $seguimientos
        ], 200);
    }

    public function listarPorIncapacidad(Request $request, Response $response, array $args): Response
    {
        $incapacidadId = (int) ($args['incapacidad_id'] ?? 0);

        $seguimientos = Seguimiento::where('incapacidad_id', $incapacidadId)
            ->orderBy('fecha', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return $this->jsonResponse($response, [
            'incapacidad_id' => $incapacidadId,
            'total'          => $seguimientos->count(),
            'seguimientos'   => $seguimientos
        ], 200);
    }

    public function crear(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];

        $incapacidadId      = (int) ($datos['incapacidad_id'] ?? 0);
        $fecha              = trim($datos['fecha'] ?? date('Y-m-d'));
        $comentario         = trim($datos['comentario'] ?? '');
        $estado             = trim($datos['estado'] ?? '');
        $usuarioResponsable = trim($datos['usuario_responsable'] ?? '');

        if (
            $incapacidadId <= 0 ||
            $fecha === '' ||
            $comentario === '' ||
            $estado === '' ||
            $usuarioResponsable === ''
        ) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Los campos incapacidad_id, fecha, comentario, estado y usuario_responsable son obligatorios.'
            ], 400);
        }

        if (!in_array($estado, self::ESTADOS_PERMITIDOS, true)) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Estado no válido. Valores permitidos: ' . implode(', ', self::ESTADOS_PERMITIDOS) . '.'
            ], 400);
        }

        $dtFecha = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$dtFecha || $dtFecha->format('Y-m-d') !== $fecha) {
            return $this->jsonResponse($response, [
                'mensaje' => 'La fecha debe tener el formato válido YYYY-MM-DD.'
            ], 400);
        }

        $seguimiento = Seguimiento::create([
            'incapacidad_id'      => $incapacidadId,
            'fecha'               => $fecha,
            'comentario'          => $comentario,
            'estado'              => $estado,
            'usuario_responsable' => $usuarioResponsable
        ]);

        return $this->jsonResponse($response, [
            'mensaje'     => 'Registro de seguimiento guardado correctamente.',
            'seguimiento' => $seguimiento
        ], 201);
    }

    private function jsonResponse(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}