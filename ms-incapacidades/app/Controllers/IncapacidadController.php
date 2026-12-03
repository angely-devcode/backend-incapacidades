<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Models\Incapacidad;
use DateTime;

//controlador encargado de la gestión de incapacidades médicas, validaciones de fechas y calculo automático de días
class IncapacidadController
{
    private const TIPOS_PERMITIDOS = [
        'enfermedad_general',
        'accidente_laboral',
        'licencia_medica',
        'incapacidad_temporal'
    ];

    private const ESTADOS_PERMITIDOS = [
        'registrada',
        'en_revision',
        'aprobada',
        'rechazada',
        'finalizada'
    ];

    //Listar incapacidades médicas con filtros por empleado, tipo, estado, fechas y búsqueda general
    public function listar(Request $request, Response $response): Response
    {
        $params     = $request->getQueryParams();
        $empleadoId = (int) ($params['empleado_id'] ?? 0);
        $tipo       = trim($params['tipo'] ?? '');
        $estado     = trim($params['estado'] ?? '');
        $buscar     = trim($params['buscar'] ?? '');
        $fecha       = trim($params['fecha'] ?? '');
        $fechaInicio = trim($params['fecha_inicio'] ?? '');
        $fechaFin    = trim($params['fecha_fin'] ?? '');

        $query = Incapacidad::query()->orderBy('id', 'desc');

        if ($empleadoId > 0) {
            $query->where('empleado_id', $empleadoId);
        }

        if ($tipo !== '' && in_array($tipo, self::TIPOS_PERMITIDOS, true)) {
            $query->where('tipo', $tipo);
        }

        if ($estado !== '' && in_array($estado, self::ESTADOS_PERMITIDOS, true)) {
            $query->where('estado', $estado);
        }

        // Filtrar incapacidades vigentes en una fecha puntual
        if ($fecha !== '') {
            $query->where('fecha_inicio', '<=', $fecha)
                ->where('fecha_fin', '>=', $fecha);
        }

        // Filtrar por rango de fecha de inicio y/o finalización
        if ($fechaInicio !== '') {
            $query->where('fecha_inicio', '>=', $fechaInicio);
        }

        if ($fechaFin !== '') {
            $query->where('fecha_fin', '<=', $fechaFin);
        }

        // Búsqueda por texto en diagnóstico, entidad médica u observaciones
        if ($buscar !== '') {
            $query->where(function ($q) use ($buscar) {
                $q->where('diagnostico_general', 'LIKE', "%{$buscar}%")
                    ->orWhere('entidad_medica', 'LIKE', "%{$buscar}%")
                    ->orWhere('observaciones', 'LIKE', "%{$buscar}%");
            });
        }

        $incapacidades = $query->get();

        return $this->jsonResponse($response, [
            'total'         => $incapacidades->count(),
            'incapacidades' => $incapacidades
        ], 200);
    }

    //Consulta una incapacidad médica específica por su ID.
    public function obtenerPorId(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $incapacidad = Incapacidad::find($id);

        if (!$incapacidad) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Incapacidad médica no encontrada.'
            ], 404);
        }

        return $this->jsonResponse($response, [
            'incapacidad' => $incapacidad
        ], 200);
    }

    //Registrar nueva incapacidad médica, calcula días automáticamente, evita cruces con fechas de otras incapacidades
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

        //Validar campos obligatorios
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

        //Validar que el tipo de incapacidad sea uno de los permitidos
        if (!in_array($tipo, self::TIPOS_PERMITIDOS, true)) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Tipo de incapacidad no válido.'
            ], 400);
        }

        //Validar fechas y obtener calculo de días 
        $validacionFechas = $this->validarYCalcularFechas($fechaInicio, $fechaFin);
        if (isset($validacionFechas['error'])) {
            return $this->jsonResponse($response, ['mensaje' => $validacionFechas['error']], 400);
        }

        //Evitar duplicidad de fechas para el mismo empleado
        $traslape = $this->buscarTraslape($empleadoId, $fechaInicio, $fechaFin);
        if ($traslape) {
            return $this->jsonResponse($response, [
                'mensaje' => "El empleado ya tiene una incapacidad activa (#{$traslape->id}) que se cruza entre {$traslape->fecha_inicio} y {$traslape->fecha_fin}."
            ], 409);
        }

        $incapacidad = Incapacidad::create([
            'empleado_id'         => $empleadoId,
            'fecha_inicio'        => $fechaInicio,
            'fecha_fin'           => $fechaFin,
            'tipo'                => $tipo,
            'diagnostico_general' => $diagnosticoGeneral,
            'entidad_medica'      => $entidadMedica,
            'observaciones'       => $observaciones !== '' ? $observaciones : null,
            'dias_incapacidad'    => $validacionFechas['dias'],
            'estado'              => 'registrada'
        ]);

        return $this->jsonResponse($response, [
            'mensaje'     => 'Incapacidad médica registrada exitosamente.',
            'incapacidad' => $incapacidad
        ], 201);
    }

    //Actualiza los datos y fechas de una incapacidad existente recalculando los días totales
    public function actualizar(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $incapacidad = Incapacidad::find($id);

        if (!$incapacidad) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Incapacidad médica no encontrada.'
            ], 404);
        }

        $datos = $request->getParsedBody() ?? [];

        $empleadoId         = (int) ($datos['empleado_id'] ?? $incapacidad->empleado_id);
        $fechaInicio        = trim($datos['fecha_inicio'] ?? '');
        $fechaFin           = trim($datos['fecha_fin'] ?? '');
        $tipo               = trim($datos['tipo'] ?? '');
        $diagnosticoGeneral = trim($datos['diagnostico_general'] ?? '');
        $entidadMedica      = trim($datos['entidad_medica'] ?? '');
        $observaciones      = trim($datos['observaciones'] ?? '');

        if (
            $empleadoId <= 0 ||
            $fechaInicio === '' ||
            $fechaFin === '' ||
            $tipo === '' ||
            $diagnosticoGeneral === '' ||
            $entidadMedica === ''
        ) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Todos los campos obligatorios deben completarse.'
            ], 400);
        }

        if (!in_array($tipo, self::TIPOS_PERMITIDOS, true)) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Tipo de incapacidad no válido.'
            ], 400);
        }

        $validacionFechas = $this->validarYCalcularFechas($fechaInicio, $fechaFin);
        if (isset($validacionFechas['error'])) {
            return $this->jsonResponse($response, ['mensaje' => $validacionFechas['error']], 400);
        }

        //Verificar traslapes excluyendo el registro actual
        $traslape = $this->buscarTraslape($empleadoId, $fechaInicio, $fechaFin, $id);
        if ($traslape) {
            return $this->jsonResponse($response, [
                'mensaje' => "Las fechas se cruzan con otra incapacidad activa (#{$traslape->id}) del empleado."
            ], 409);
        }

        $incapacidad->update([
            'empleado_id'         => $empleadoId,
            'fecha_inicio'        => $fechaInicio,
            'fecha_fin'           => $fechaFin,
            'tipo'                => $tipo,
            'diagnostico_general' => $diagnosticoGeneral,
            'entidad_medica'      => $entidadMedica,
            'observaciones'       => $observaciones !== '' ? $observaciones : null,
            'dias_incapacidad'    => $validacionFechas['dias']
        ]);

        return $this->jsonResponse($response, [
            'mensaje'     => 'Incapacidad médica actualizada correctamente.',
            'incapacidad' => $incapacidad
        ], 200);
    }

    //Cambia el estado administrativo de la incapacidad
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $incapacidad = Incapacidad::find($id);

        if (!$incapacidad) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Incapacidad médica no encontrada.'
            ], 404);
        }

        $datos = $request->getParsedBody() ?? [];
        $nuevoEstado = trim($datos['estado'] ?? '');

        if (!in_array($nuevoEstado, self::ESTADOS_PERMITIDOS, true)) {
            return $this->jsonResponse($response, [
                'mensaje' => 'Estado no válido. Valores permitidos: ' . implode(', ', self::ESTADOS_PERMITIDOS) . '.'
            ], 400);
        }

        $incapacidad->estado = $nuevoEstado;
        $incapacidad->save();

        return $this->jsonResponse($response, [
            'mensaje'     => "Estado de la incapacidad actualizado a '{$nuevoEstado}'.",
            'incapacidad' => $incapacidad
        ], 200);
    }

    //Validar formato de fecha, que la fecha fin sea >= que la fecha inicio y calcular cantidad de días
    private function validarYCalcularFechas(string $fechaInicio, string $fechaFin): array
    {
        $dtInicio = DateTime::createFromFormat('Y-m-d', $fechaInicio);
        $dtFin    = DateTime::createFromFormat('Y-m-d', $fechaFin);

        if (!$dtInicio || $dtInicio->format('Y-m-d') !== $fechaInicio || !$dtFin || $dtFin->format('Y-m-d') !== $fechaFin) {
            return ['error' => 'Las fechas deben tener el formato válido YYYY-MM-DD.'];
        }

        if ($dtFin < $dtInicio) {
            return ['error' => 'La fecha de finalización no puede ser anterior a la fecha de inicio.'];
        }

        return [
            'dias' => (int) $dtInicio->diff($dtFin)->days + 1
        ];
    }

    //Verifica si el empleado tiene otra incapacidad activa que solape con el rango indicado
    private function buscarTraslape(int $empleadoId, string $fechaInicio, string $fechaFin, ?int $excluirId = null): ?Incapacidad
    {
        $query = Incapacidad::where('empleado_id', $empleadoId)
            ->whereIn('estado', ['registrada', 'en_revision', 'aprobada'])
            ->where(function ($q) use ($fechaInicio, $fechaFin) {
                $q->where('fecha_inicio', '<=', $fechaFin)
                    ->where('fecha_fin', '>=', $fechaInicio);
            });

        if ($excluirId !== null) {
            $query->where('id', '!=', $excluirId);
        }

        return $query->first();
    }

    //Retorna una respuesta HTTP estándar en formato JSON.
    private function jsonResponse(Response $response, array $payload, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($payload));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
