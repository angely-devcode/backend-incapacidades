<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Models\Incapacidad;
use DateTime;

class IncapacidadController
{
    private const TIPOS_PERMITIDOS = [
        'enfermedad_general',
        'accidente_laboral',
        'licencia_medica',
        'incapacidad_temporal'
    ];

    public function crear(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];

        $empleadoId         = (int) ($datos['empleado_id'] ?? 0);
        $fechaInicio        = trim($datos['fecha_inicio'] ?? '');
        $fechaFin           = trim($datos['fecha_fin'] ?? '');
        $tipo               = trim($datos['tipo'] ?? '');
        $diagnosticoGeneral = trim($datos['diagnostico_general'] ?? '');
        $entidadMedica      = trim($datos['entidad_medica'] ?? '');
        $observaciones      = trim($datos['observaciones'] ?? '');

        // 1. Validar campos obligatorios
        if (
            $empleadoId <= 0 ||
            $fechaInicio === '' ||
            $fechaFin === '' ||
            $tipo === '' ||
            $diagnosticoGeneral === '' ||
            $entidadMedica === ''
        ) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Los campos empleado_id, fecha_inicio, fecha_fin, tipo, diagnostico_general y entidad_medica son obligatorios.'
            ], 400);
        }

        // 2. Validar tipo de incapacidad según ENUM de la tabla
        if (!in_array($tipo, self::TIPOS_PERMITIDOS, true)) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Tipo de incapacidad no válido. Valores permitidos: ' . implode(', ', self::TIPOS_PERMITIDOS) . '.'
            ], 400);
        }

        // 3. Validar formato y coherencia de fechas
        $dtInicio = DateTime::createFromFormat('Y-m-d', $fechaInicio);
        $dtFin    = DateTime::createFromFormat('Y-m-d', $fechaFin);

        if (!$dtInicio || $dtInicio->format('Y-m-d') !== $fechaInicio || !$dtFin || $dtFin->format('Y-m-d') !== $fechaFin) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Las fechas deben tener el formato válido YYYY-MM-DD.'
            ], 400);
        }

        if ($dtFin < $dtInicio) {
            return $this->jsonResponse($response, [
                'mensaje' => 'La fecha de finalización no puede ser anterior a la fecha de inicio.'
            ], 400);
        }

        // 4. Calcular días de incapacidad (inclusivo)
        $diasIncapacidad = (int) $dtInicio->diff($dtFin)->days + 1;

        // 5. Verificar que el empleado no tenga otra incapacidad vigente cruzada en esas fechas
        $traslape = Incapacidad::where('empleado_id', $empleadoId)
            ->whereIn('estado', ['registrada', 'en_revision', 'aprobada'])
            ->where(function ($q) use ($fechaInicio, $fechaFin) {
                $q->where('fecha_inicio', '<=', $fechaFin)
                  ->where('fecha_fin', '>=', $fechaInicio);
            })
            ->first();

        if ($traslape) {
            return $this->jsonResponse($response, [
                'mensaje' => "El empleado ya tiene una incapacidad activa (#{$traslape->id}) que se cruza entre {$traslape->fecha_inicio} y {$traslape->fecha_fin}."
            ], 409);
        }

        // 6. Registrar incapacidad en db_incapacidades
        $incapacidad = Incapacidad::create([
            'empleado_id'         => $empleadoId,
            'fecha_inicio'        => $fechaInicio,
            'fecha_fin'           => $fechaFin,
            'tipo'                => $tipo,
            'diagnostico_general' => $diagnosticoGeneral,
            'entidad_medica'      => $entidadMedica,
            'observaciones'       => $observaciones !== '' ? $observaciones : null,
            'dias_incapacidad'    => $diasIncapacidad,
            'estado'              => 'registrada'
        ]);

        return $this->jsonResponse($response, [
            'mensaje'     => 'Incapacidad médica registrada exitosamente.',
            'incapacidad' => $incapacidad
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