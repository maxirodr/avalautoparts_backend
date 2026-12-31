<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Queries;

use App\Models\User;
use App\Modules\Stock\Application\Services\FilasDelDeposito;
use App\Modules\Stock\Contracts\StockParametro;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Shared\Archivos\Archivo;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** El control de faltantes (C.4): las diferencias con su motivo, la foto, quién las cargó y qué se hizo. */
final readonly class FaltantesQuery
{
    public function __construct(
        private FilasDelDeposito $filas,
        private Parametros $parametros,
    ) {}

    /** @return array{dias: int, registradas: int, esperando_aprobacion: int, resueltas: int, con_foto: int} */
    public function resumen(): array
    {
        $dias = $this->parametros->entero(StockParametro::FaltantesResumenDias);
        $desde = CarbonImmutable::now()->subDays($dias);
        $recientes = Faltante::query()->where('created_at', '>=', $desde);

        return [
            'dias' => $dias,
            'registradas' => (clone $recientes)->count(),
            'esperando_aprobacion' => Faltante::query()->where('estado', EstadoFaltante::EsperandoAprobacion)->count(),
            'resueltas' => (clone $recientes)->where('estado', EstadoFaltante::Resuelto)->count(),
            'con_foto' => (clone $recientes)->whereNotNull('archivo_id')->count(),
        ];
    }

    /**
     * `$apruebaAjustes`: quien mira tiene el casillero que aprueba los ajustes de stock. Con eso y el pedido de cada
     * diferencia la pantalla ofrece «Aprobar el ajuste / Rechazarlo» (C.4), que se resuelve en las autorizaciones.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function listado(bool $resueltos, int $porPagina, int $userId, bool $apruebaAjustes): LengthAwarePaginator
    {
        $pagina = Faltante::query()->with('pieza.estanteria')
            ->when($resueltos, fn (Builder $q): Builder => $q->where('estado', EstadoFaltante::Resuelto),
                fn (Builder $q): Builder => $q->where('estado', '!=', EstadoFaltante::Resuelto))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate($porPagina);

        $faltantes = $pagina->getCollection();
        $piezas = collect($this->filas->de($faltantes->map(fn (Faltante $f) => $f->pieza)->unique('id')->values()))->keyBy('uuid');
        $personas = User::query()->whereKey($faltantes->pluck('created_by')->merge($faltantes->pluck('resuelto_por'))->filter()->unique()->all())->pluck('name', 'id');
        $fotos = Archivo::query()->whereKey($faltantes->pluck('archivo_id')->filter()->all())->pluck('uuid', 'id');

        return $pagina->setCollection($faltantes->map(fn (Faltante $f): array => $this->fila(
            $f,
            $piezas->get($f->pieza->uuid) ?? [],
            $f->archivo_id === null ? null : ($fotos[$f->archivo_id] ?? null),
            $personas->all(),
            $userId,
            $apruebaAjustes,
        )));
    }

    /** El pedido de aprobación que espera esa diferencia; null si no nació de un rechazo o ya se resolvió. */
    private function autorizacionPendiente(Faltante $f): ?string
    {
        return $f->origen === OrigenFaltante::RechazoOrden && $f->estado === EstadoFaltante::EsperandoAprobacion
            ? $f->autorizacion_uuid
            : null;
    }

    /**
     * @param  array<string, mixed>  $pieza
     * @param  array<array-key, mixed>  $personas
     * @return array<string, mixed>
     */
    private function fila(Faltante $f, array $pieza, mixed $foto, array $personas, int $userId, bool $apruebaAjustes): array
    {
        $autorizacion = $this->autorizacionPendiente($f);

        return [
            'uuid' => $f->uuid,
            'cuando' => $f->created_at->toIso8601String(),
            'pieza' => [
                'uuid' => $f->pieza->uuid,
                'nombre' => $pieza['nombre'] ?? 'Pieza',
                'identificacion' => $pieza['identificacion'] ?? $f->pieza->identificacionSinOblea(),
                'rp' => $f->pieza->rp,
                'vehiculo' => $pieza['vehiculo'] ?? null,
                'donde' => $pieza['donde'] ?? null,
                'situacion' => $f->pieza->situacion->value,
            ],
            'el_sistema_decia' => $f->el_sistema_decia,
            'motivo' => $f->motivo,
            'foto_url' => $foto === null ? null : route('archivos.show', $foto, absolute: false),
            'registrado_por' => $personas[$f->created_by] ?? 'Sin nombre',
            'origen' => $f->origen->value,
            'estado' => $f->estado->value,
            'resolucion' => $f->resolucion?->value,
            'nota' => $f->nota,
            'resuelto_por' => $f->resuelto_por === null ? null : ($personas[$f->resuelto_por] ?? null),
            'resuelto_at' => $f->resuelto_at?->toIso8601String(),
            'autorizacion_uuid' => $autorizacion,
            // Quien pidió el ajuste no lo aprueba: es la misma regla del mecanismo de autorizaciones (seguridad §2).
            'puede_resolver_ajuste' => $autorizacion !== null && $apruebaAjustes && $f->created_by !== $userId,
        ];
    }
}
