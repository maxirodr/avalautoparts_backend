<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos\Contracts\DatosDeVehiculos;
use App\Modules\Casos\Contracts\DatosVehiculo;
use App\Modules\Tramites\Contracts\TramitesParametro;
use App\Modules\Tramites\Domain\Enums\ColaDeTramites;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Etiquetas\EtiquetasEstado;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * La bandeja del trámite (§6.3, C.2): en qué paso está cada baja y cuánto hace. Un trámite por vencer está en esa
 * cola aunque el vehículo ya haya llegado: es lo que no puede esperar. El finalizado y el del caso anulado, no están.
 */
final readonly class BandejaDeTramitesQuery
{
    public function __construct(
        private Parametros $parametros,
        private DatosDeVehiculos $vehiculos,
        private CasoLookup $casos,
        private EtiquetasEstado $etiquetas,
    ) {}

    /** @return array<string, mixed> */
    public function totales(): array
    {
        $cuantos = [];
        foreach (ColaDeTramites::cases() as $cola) {
            $cuantos[$cola->value] = $this->cola(Tramite::query(), $cola)->count();
        }

        return [
            'colas' => $cuantos,
            'reiterativos' => Tramite::query()->sinFinalizar()->conReenvioPropuesto()->count(),
            // "Si están al día, con tres alcanza": cuántos conviene tener resueltos antes de que lleguen.
            'en_camino_alcanza_con' => $this->parametros->entero(TramitesParametro::BandejaEnCaminoMax),
        ];
    }

    /** @return LengthAwarePaginator<int, Tramite> con `urgente`; las filas que se muestran las arma `filas()` */
    public function listar(ColaDeTramites $cola, ?string $buscar, int $porPagina): LengthAwarePaginator
    {
        $consulta = $this->cola(Tramite::query(), $cola)->withExists(['pedidosUrgentes as urgente' => static fn (Builder $q): Builder => $q->whereNull('resuelto_at')]);
        if ($buscar !== null) {
            $consulta->whereIn('caso_id', $this->casosDe($buscar));
        }

        return $consulta->orderByDesc('urgente')
            ->when($cola === ColaDeTramites::PorVencer, static fn (Builder $q): Builder => $q->orderBy('vence_tramite_at'))
            ->when($cola === ColaDeTramites::Finalizadas, static fn (Builder $q): Builder => $q->orderByDesc('finalizado_at'))
            ->orderBy('estado_desde_at')->orderBy('id')->paginate($porPagina);
    }

    /**
     * @param  array<int, Tramite>  $tramites
     * @return list<array<string, mixed>>
     */
    public function filas(array $tramites): array
    {
        $vehiculos = $this->vehiculos->de(array_values(array_map(static fn (Tramite $t): int => $t->caso_id, $tramites)));

        return array_values(array_map(fn (Tramite $t): array => [
            'uuid' => $t->uuid,
            'vehiculo' => self::vehiculo($vehiculos[$t->caso_id] ?? null),
            'circuito' => $t->circuito->value,
            'estado' => $t->estado->value,
            'estado_etiqueta' => $this->etiquetas->de($t->estado)['etiqueta'],
            'semaforo' => $t->semaforo->value,
            'semaforo_etiqueta' => $this->etiquetas->de($t->semaforo)['etiqueta'],
            'desde' => $t->estado_desde_at->toIso8601String(),
            'dias_en_el_estado' => (int) $t->estado_desde_at->diffInDays(CarbonImmutable::now()),
            'documentacion_en_bahia' => $t->documentacion_en_bahia_at !== null,
            'en_deposito' => $t->vehiculo_recibido_at !== null,
            'en_camino' => $t->vehiculo_recibido_at === null && $t->en_camino_at !== null,
            'fecha_fin_tramite' => $t->fecha_fin_tramite?->toDateString(),
            'dias_para_vencer' => $t->diasParaVencer(),
            'reenvios' => $t->reenvios,
            'urgente' => (bool) $t->getAttribute('urgente'),
        ], $tramites));
    }

    /**
     * @param  Builder<Tramite>  $consulta
     * @return Builder<Tramite>
     */
    private function cola(Builder $consulta, ColaDeTramites $cola): Builder
    {
        if ($cola === ColaDeTramites::Finalizadas) {
            return $consulta->where('estado', TramiteEstado::Finalizado)->whereNull('caso_anulado_at');
        }

        $consulta->sinFinalizar();
        if ($cola === ColaDeTramites::EsperandoAprobacion) {
            return $consulta->where('estado', TramiteEstado::Enviado);
        }
        if ($cola === ColaDeTramites::PorEnviar) {
            return $consulta->where('estado', '<>', TramiteEstado::Enviado);
        }

        $limite = CarbonImmutable::now()->addDays($this->diasPorVencer());
        if ($cola === ColaDeTramites::PorVencer) {
            return $consulta->where('vence_tramite_at', '<=', $limite);
        }

        $consulta->where(static fn (Builder $q): Builder => $q->whereNull('vence_tramite_at')->orWhere('vence_tramite_at', '>', $limite));

        return match ($cola) {
            ColaDeTramites::Finalizar => $consulta->whereNotNull('vehiculo_recibido_at'),
            ColaDeTramites::EnCamino => $consulta->whereNull('vehiculo_recibido_at')->whereNotNull('en_camino_at'),
            ColaDeTramites::PuedeEsperar => $consulta->whereNull('vehiculo_recibido_at')->whereNull('en_camino_at'),
        };
    }

    /** El primero de los avisos es también cuándo pasa a "por vencer". */
    private function diasPorVencer(): int
    {
        $avisos = array_map('intval', $this->parametros->lista(TramitesParametro::Alarma365DiasAviso));

        return $avisos === [] ? 0 : max($avisos);
    }

    /** @return list<int> */
    private function casosDe(string $buscar): array
    {
        $porRp = ctype_digit($buscar) ? $this->casos->porRp((int) $buscar) : null;

        return array_values(array_unique([
            ...($porRp === null ? [] : [$porRp->id]),
            ...array_map(static fn (CasoResumen $c): int => $c->id, $this->casos->porDominio($buscar)),
        ]));
    }

    /** @return array<string, mixed>|null */
    private static function vehiculo(?DatosVehiculo $v): ?array
    {
        return $v === null ? null : [
            'caso_uuid' => $v->casoUuid,
            'rp' => $v->rp,
            'dominio' => $v->dominio,
            'marca' => $v->marca,
            'modelo' => $v->modelo,
            'anio' => $v->anio,
        ];
    }
}
