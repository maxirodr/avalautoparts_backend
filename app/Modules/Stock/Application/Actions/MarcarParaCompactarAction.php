<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Casos\Contracts\CasoBloqueos;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Modules\Predio\Contracts\UbicacionDeEstructuras;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Stock\Application\Data\ControlDeCompactacion;
use App\Modules\Stock\Application\Services\ControlesDeCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\EstadoEstructura;
use App\Modules\Stock\Domain\Enums\ViaCompactacion;
use App\Modules\Stock\Domain\Models\Compactacion;
use App\Modules\Stock\Domain\Models\EstructuraVehiculo;
use App\Modules\Stock\Domain\Rules\CompactacionPermitida;
use App\Modules\Stock\Events\VehiculoMarcadoParaCompactar;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Marca un vehículo «listo para compactar» (§6.4, D-150, D-308), entero o por parte si está partido. Solo uno dado de
 * baja; con el trámite sin finalizar, piezas puestas señadas o comprometidas u órdenes abiertas queda esperando a un
 * superior. Marcar **no libera su lugar**: no toca la ubicación. Marcarlo dos veces devuelve la misma marca.
 */
final readonly class MarcarParaCompactarAction
{
    public const string SUJETO = 'compactacion';

    public const string TIPO = 'compactar_con_pendientes';

    public function __construct(
        private ControlesDeCompactacion $controles,
        private CasoBloqueos $bloqueos,
        private CasoLookup $casos,
        private UbicacionDeVehiculos $vehiculos,
        private UbicacionDeEstructuras $estructuras,
        private Autorizaciones $autorizaciones,
    ) {}

    public function execute(int $casoId, ?string $estructuraUuid, ViaCompactacion $via, ?string $motivo, bool $confirmada, Actor $actor): Compactacion
    {
        $motivo = $motivo === null || trim($motivo) === '' ? null : trim($motivo);

        try {
            return DB::transaction(fn (): Compactacion => $this->marcar($casoId, $estructuraUuid, $via, $motivo, $confirmada, $actor));
        } catch (UniqueConstraintViolationException) {
            // Dos personas lo marcaron a la vez: gana la primera y la segunda ve esa marca (uk_compactaciones_vigente).
            return Compactacion::query()->where('caso_id', $casoId)->whereIn('estado', EstadoCompactacion::vigentes())->latest('id')->firstOrFail();
        }
    }

    private function marcar(int $casoId, ?string $estructuraUuid, ViaCompactacion $via, ?string $motivo, bool $confirmada, Actor $actor): Compactacion
    {
        $parte = $this->parte($casoId, $estructuraUuid);
        $vigente = Compactacion::query()->where('caso_id', $casoId)->where('estructura_id', $parte?->id)
            ->whereIn('estado', EstadoCompactacion::vigentes())->lockForUpdate()->first();
        if ($vigente !== null) {
            return $vigente;
        }

        $this->queSePuedaCompactar($casoId, $parte);
        $control = $this->controles->de($casoId, $parte?->id, bloquear: true);
        if (! $control->dadoDeBaja) {
            throw new ReglaDeNegocioException('vehiculo_sin_baja', 'Solo se compacta un vehículo dado de baja: este todavía no tiene cargada su baja (el certificado de baja, el trámite del IPV o el formulario 04).');
        }
        if (CompactacionPermitida::exigeConfirmacionYMotivo($via, $control->puestas->count())) {
            match (true) {
                ! $confirmada => throw new ReglaDeNegocioException('falta_confirmar', 'Compactar no tiene vuelta atrás: confirmá que estás seguro.'),
                $motivo === null => throw new ReglaDeNegocioException('falta_el_motivo', 'Decí por qué se compacta: el motivo queda registrado con tu nombre.'),
                default => null,
            };
        }

        $pendientes = $control->pendientes();
        $ahora = CarbonImmutable::now();
        $compactacion = Compactacion::query()->create([
            'caso_id' => $casoId,
            'estructura_id' => $parte?->id,
            'estado' => $pendientes === [] ? EstadoCompactacion::Marcada : EstadoCompactacion::EsperandoAutorizacion,
            'via' => $via,
            'motivo' => $motivo,
            'confirmada' => $confirmada,
            'dado_de_baja' => true,
            'tramite_finalizado' => $control->tramiteFinalizado,
            'piezas_puestas' => $control->puestas->count(),
            'piezas_comprometidas' => $control->comprometidas->count(),
            'ordenes_abiertas' => count($control->conOrdenAbierta),
            'marcada_at' => $pendientes === [] ? $ahora : null,
            'marcada_por' => $pendientes === [] ? $actor->userId() : null,
            'created_by' => $actor->userId(),
            'updated_by' => $actor->userId(),
        ]);

        if ($pendientes === []) {
            event(new VehiculoMarcadoParaCompactar($compactacion->id, $compactacion->uuid, $casoId, $parte?->id, $actor->userId()));

            return $compactacion;
        }

        return $this->pedirAutorizacion($compactacion, $parte, $control, $pendientes, $actor);
    }

    private function parte(int $casoId, ?string $estructuraUuid): ?EstructuraVehiculo
    {
        $partes = EstructuraVehiculo::query()->where('caso_id', $casoId)->lockForUpdate()->get();
        if ($estructuraUuid === null) {
            return $partes->isEmpty() ? null
                : throw new ReglaDeNegocioException('vehiculo_partido', 'Ese vehículo está partido: se compacta cada parte por separado. Elegí el chasis o la cabina.');
        }

        $parte = $partes->firstWhere('uuid', $estructuraUuid)
            ?? throw new ReglaDeNegocioException('estructura_de_otro_vehiculo', 'Esa parte no es de ese vehículo. Volvé a abrir la pantalla.');
        if ($parte->estado !== EstadoEstructura::Guardada) {
            throw new ReglaDeNegocioException('estructura_ya_no_esta', "{$parte->tipo->nombre()}: ya no está guardada (se compactó o se vendió).");
        }

        return $parte;
    }

    private function queSePuedaCompactar(int $casoId, ?EstructuraVehiculo $parte): void
    {
        $lugar = $parte === null ? $this->vehiculos->actual($casoId) : ($this->estructuras->actuales([$parte->id])[$parte->id] ?? null);

        match (true) {
            $this->bloqueos->estaAnulado($casoId) => throw new ReglaDeNegocioException('caso_anulado', 'El caso de ese vehículo está anulado: no se compacta.'),
            $this->bloqueos->estaComplicado($casoId) => throw new ReglaDeNegocioException('caso_complicado', 'El vehículo es un Caso Complicado: no se compacta hasta que se levante la marca.'),
            ! $this->bloqueos->seDesarma($casoId) => throw new ReglaDeNegocioException('no_se_compacta', 'Ese vehículo es un 08 que no volvió al circuito de baja: no se desarma ni se compacta.'),
            $lugar === null || $lugar->ubicacionId === null => throw new ReglaDeNegocioException('vehiculo_sin_recibir', 'Ese vehículo no está parado en ningún lugar (viaja, no se recibió o ya se lo llevaron): no hay nada para compactar.'),
            default => null,
        };
    }

    /** @param  array<string, string>  $pendientes */
    private function pedirAutorizacion(Compactacion $compactacion, ?EstructuraVehiculo $parte, ControlDeCompactacion $control, array $pendientes, Actor $actor): Compactacion
    {
        $caso = $this->casos->porId($compactacion->caso_id);
        $que = $parte === null ? "el RP {$caso?->rp}" : "{$parte->tipo->enDonde()} del RP {$caso?->rp}";

        $resultado = $this->autorizaciones->solicitar(new SolicitudDeAutorizacion(
            tipo: self::TIPO,
            sujeto: new SujetoDeAutorizacion(self::SUJETO, $compactacion->id, $compactacion->uuid),
            resumen: "Compactar {$que} con algo pendiente",
            motivo: $compactacion->motivo ?? 'Marcarlo listo para compactar',
            actor: $actor,
            // El enlace al vehículo y la foto de lo pendiente, para quien autoriza (§6.5 «las excepciones dejan huella»).
            datos: [
                'compactacion_uuid' => $compactacion->uuid,
                'caso_uuid' => $caso?->uuid,
                'rp' => $caso?->rp,
                'parte' => $parte?->tipo->value,
                'pendientes' => array_values($pendientes),
                'piezas_comprometidas' => $control->comprometidas->pluck('uuid')->all(),
            ],
        ));
        $compactacion->forceFill(['autorizacion_uuid' => $resultado->autorizacionUuid])->save();

        return $compactacion->refresh();
    }
}
