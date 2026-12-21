<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Http\Controllers;

use App\Modules\Identidad\Application\Queries\ActividadQuery;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Modules\Identidad\Domain\Ports\Planilla;
use App\Modules\Identidad\Http\Requests\FiltrosDeActividadRequest;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Http\Responses\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** El registro de actividad (§5.2, C.11): consultar, filtrar por persona y exportar a Excel. */
final readonly class ActividadController
{
    private const array RESULTADOS = ['ok' => 'Hecho', 'denegado' => 'Denegado', 'error' => 'Con error'];

    public function __construct(private ActividadQuery $actividad) {}

    public function index(FiltrosDeActividadRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->actividad->pagina($request->filtros(), ApiResponse::perPage($request)));
    }

    public function acciones(): JsonResponse
    {
        return ApiResponse::success($this->actividad->acciones());
    }

    public function personas(): JsonResponse
    {
        return ApiResponse::success($this->actividad->personas());
    }

    public function exportar(FiltrosDeActividadRequest $request, Planilla $planilla): StreamedResponse
    {
        $filtros = $request->filtros();
        $archivo = 'registro-de-actividad-'.CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->format('Y-m-d-His').'.xlsx';

        return new StreamedResponse(function () use ($filtros, $planilla): void {
            $planilla->escribir('php://output', [
                'Fecha y hora', 'Persona', 'Qué pasó', 'Resultado', 'Excepción', 'Sucursal', 'IP', 'Dispositivo',
            ], $this->filas($filtros));
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$archivo.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @param  array{persona: string|null, accion: string|null, resultado: string|null, desde: string|null, hasta: string|null, categoria: string|null}  $filtros
     * @return iterable<list<string|null>>
     */
    private function filas(array $filtros): iterable
    {
        foreach ($this->actividad->consulta($filtros)->lazy(500) as $registro) {
            /** @var RegistroActividad $registro */
            $r = $this->actividad->renglon($registro);

            yield [
                CarbonImmutable::parse((string) $r['fecha'])->setTimezone(CalendarioHabil::ZONA_HORARIA)->format('d/m/Y H:i:s'),
                is_array($r['persona']) ? (string) $r['persona']['nombre'] : null,
                (string) $r['descripcion'],
                self::RESULTADOS[(string) $r['resultado']] ?? null,
                $r['excepcion'] === true ? 'Sí' : 'No',
                $r['desde']['sucursal'] ?? null,
                $r['desde']['ip'] ?? null,
                $r['desde']['dispositivo'] ?? null,
            ];
        }
    }
}
