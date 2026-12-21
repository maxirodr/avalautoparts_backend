<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoVigencia;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;

/** El catálogo entero con lo que Aval pide hoy y lo que tiene programado (§6.3). Entra en una pantalla: sin paginar. */
final readonly class CatalogoConVigenciasQuery
{
    /** @return array<string, mixed> */
    public function listar(): array
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString();
        $abiertas = PiezaCatalogoVigencia::query()->whereNull('hasta')->get()->keyBy('pieza_catalogo_id');
        $piezas = PiezaCatalogo::query()->orderByRaw('codigo_oficial IS NULL')->orderBy('codigo_oficial')->orderBy('descripcion')->get();

        return [
            'pedidas' => $piezas->where('activo', true)->count(),
            'piezas' => array_values($piezas->map(static function (PiezaCatalogo $p) use ($abiertas, $hoy): array {
                $ultima = $abiertas->get($p->id);
                $programada = $ultima !== null && $ultima->desde->toDateString() > $hoy;

                return [
                    'uuid' => $p->uuid,
                    'codigo' => $p->codigo_oficial,
                    'descripcion' => $p->descripcion,
                    'clase' => $p->clase?->value,
                    'requiere_ingeniero' => $p->requiere_ingeniero,
                    'condicion_entrega' => $p->condicion_entrega,
                    'pedida' => $p->activo,
                    'desde' => $programada ? null : $ultima?->desde->toDateString(),
                    'cambio_programado' => $programada ? ['pedida' => $ultima->pedida, 'desde' => $ultima->desde->toDateString()] : null,
                ];
            })->all()),
        ];
    }
}
