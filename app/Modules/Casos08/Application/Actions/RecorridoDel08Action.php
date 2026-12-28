<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Actions;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos08\Application\Data\Comprobante;
use App\Modules\Casos08\Application\Data\DatosDeEntrada;
use App\Modules\Casos08\Application\Data\Radicacion;
use App\Modules\Casos08\Application\Services\Expediente08;
use App\Modules\Casos08\Application\Services\PlazosDel08;
use App\Modules\Casos08\Contracts\Casos08Parametro;
use App\Modules\Casos08\Domain\Enums\Camino;
use App\Modules\Casos08\Domain\Enums\EntePatente;
use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use App\Modules\Casos08\Domain\Enums\MomentoImpositivo;
use App\Modules\Casos08\Domain\Enums\TipoCompra;
use App\Modules\Casos08\Domain\Enums\TipoImpositivo;
use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Modules\Casos08\Domain\Models\ExencionPatente;
use App\Modules\Casos08\Domain\Models\TramiteImpositivo;
use App\Modules\Casos08\Domain\Rules\RecorridoDel08;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/** El recorrido del 08 (§6.11): si lleva factura, la espera, el camino corto, el largo y sus trámites impositivos. */
final readonly class RecorridoDel08Action
{
    public function __construct(
        private Expediente08 $expedientes,
        private CasoLookup $casos,
        private PlazosDel08 $plazos,
    ) {}

    public function guardarDatos(string $casoUuid, DatosDeEntrada $datos, int $actorId): void
    {
        $variante = $this->casos->porUuid($casoUuid)?->variante08;

        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($datos, $variante, $actorId): void {
            $transferido = $e->transferencias()->exists();

            if ($transferido && ($e->lleva_factura !== $datos->llevaFactura || $e->factura_determinada !== $datos->facturaDeterminada)) {
                throw new ReglaDeNegocioException('expediente_en_marcha', 'Ya hay una transferencia registrada: no se puede cambiar si lleva factura.');
            }

            $e->fill([
                'radicacion_origen' => $datos->radicacionOrigen,
                'radicacion_provincia_id' => $datos->radicacionProvinciaId,
                'patente_ente' => $datos->patenteEnte,
                'tipo_gestion' => $datos->tipoGestion,
                'lleva_factura' => $datos->llevaFactura,
                'factura_determinada' => $datos->facturaDeterminada,
                'deuda_patentes' => $datos->deudaPatentes,
                'deuda_multas' => $datos->deudaMultas,
                'updated_by' => $actorId,
            ]);

            // Con una transferencia hecha o la espera vencida, corregir otro dato no cambia el camino.
            if (! $transferido && ! $e->a_autofacturar) {
                $this->tomarCamino($e, RecorridoDel08::camino($variante, $datos->llevaFactura, $datos->facturaDeterminada));
            }

            $e->save();
        });
    }

    public function registrarCompra(string $casoUuid, TipoCompra $tipo, string $numero, CarbonImmutable $fecha, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $tipo, $numero, $fecha, $comprobante, $actorId): void {
            $e->compras()->updateOrCreate(['tipo' => $tipo, 'numero' => $numero], [
                'fecha' => $fecha,
                'archivo_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId),
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
        });
    }

    /** A quién se le vendió y cuándo: sin esto no hay demora que vigilar ni a quién cobrarle el mantenimiento. */
    public function registrarVenta(string $casoUuid, string $cliente, CarbonImmutable $fecha, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $cliente, $fecha, $comprobante, $actorId): void {
            $e->update([
                'venta_cliente' => $cliente,
                'venta_fecha' => $fecha,
                'venta_archivo_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId),
                'updated_by' => $actorId,
            ]);
        });
    }

    public function transferir(string $casoUuid, TipoTransferencia $tipo, CarbonImmutable $fecha, ?string $cliente, Radicacion $nueva, Comprobante $titulo, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $tipo, $fecha, $cliente, $nueva, $titulo, $actorId): void {
            $this->exigirQueCorresponda($e, $tipo);
            $anterior = $e->radicacion_actual_provincia_id ?? $e->radicacion_provincia_id
                ?? throw new ReglaDeNegocioException('falta_radicacion', 'Cargá dónde está radicado el vehículo: define los trámites impositivos.');
            $archivoId = $this->expedientes->guardar($casoUuid, $titulo, $actorId);

            $e->transferencias()->create([
                'tipo' => $tipo,
                'fecha' => $fecha,
                'cliente_nombre' => $tipo === TipoTransferencia::AAval ? null : ($cliente ?? $e->venta_cliente),
                'archivo_id' => $archivoId,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $cambia = $anterior !== $nueva->provinciaId;
            $textoAnterior = $e->radicacion_actual ?? $e->radicacion_origen;

            if ($tipo === TipoTransferencia::AAval) {
                $this->proponerTramites($e, MomentoImpositivo::Entrada, RecorridoDel08::tramitesDeEntrada($cambia), $textoAnterior, $nueva->registro, $actorId);
                $e->a_autofacturar = $e->a_autofacturar || $e->camino === Camino::Espera;
                $e->camino = Camino::Largo;
                $e->patente_ente = $nueva->ente;
                $this->abrirExencion($e, $nueva->ente, $actorId);
            } else {
                $this->proponerTramites($e, MomentoImpositivo::Salida, [RecorridoDel08::tramiteDeSalida($cambia)], $textoAnterior, $nueva->registro, $actorId);
                if ($tipo === TipoTransferencia::DirectaComprador) {
                    // Con la espera vencida igual se puede vender directo (DN-55): ya no hay nada que autofacturar.
                    $e->camino = Camino::Corto;
                    $e->a_autofacturar = false;
                }
                // El mantenimiento se corta solo el día que deja de estar a nombre de Aval.
                $e->tenencias()->whereNull('hasta')->update(['hasta' => $fecha->toDateString(), 'hasta_archivo_id' => $archivoId, 'updated_by' => $actorId]);
            }

            $e->radicacion_actual = $nueva->registro;
            $e->radicacion_actual_provincia_id = $nueva->provinciaId;
            $e->updated_by = $actorId;
            $e->save();
        });
    }

    /** `$tipo`: lo propone el sistema; administración lo puede corregir al cargar la gestión hecha. */
    public function completarTramite(string $casoUuid, string $tramiteUuid, TipoImpositivo $tipo, string $ente, CarbonImmutable $fecha, Comprobante $comprobante, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $tramiteUuid, $tipo, $ente, $fecha, $comprobante, $actorId): void {
            $e->tramites()->where('uuid', $tramiteUuid)->firstOrFail()->update([
                'tipo' => $tipo,
                'ente' => $ente,
                'fecha' => $fecha,
                'archivo_id' => $this->expedientes->guardar($casoUuid, $comprobante, $actorId),
                'updated_by' => $actorId,
            ]);

            $this->expedientes->cerrarSiTermino($e, $actorId);
        });
    }

    private function tomarCamino(Caso08 $e, ?Camino $camino): void
    {
        $e->camino = $camino;

        if ($camino !== Camino::Espera) {
            $e->espera_desde = null;
            $e->espera_vence_at = null;

            return;
        }

        $desde = $e->espera_desde ?? Carbon::now(CalendarioHabil::ZONA_HORARIA)->startOfDay();
        $dias = $this->plazos->dias(Casos08Parametro::EsperaDias);
        $e->espera_desde = $desde;
        $e->espera_vence_at ??= $dias === null ? null : $desde->copy()->addDays($dias);
    }

    private function exigirQueCorresponda(Caso08 $e, TipoTransferencia $tipo): void
    {
        $hechas = $e->transferencias()->pluck('tipo')->map(static fn (mixed $t): string => $t instanceof TipoTransferencia ? $t->value : (string) $t)->all();
        $deAval = in_array(TipoTransferencia::AAval->value, $hechas, true);

        $falla = match (true) {
            in_array($tipo->value, $hechas, true) => 'Esa transferencia ya está registrada.',
            $e->camino === null => 'Primero determiná si lleva factura.',
            $tipo === TipoTransferencia::DirectaComprador && $deAval => 'El vehículo ya está a nombre de Aval.',
            $tipo === TipoTransferencia::DirectaComprador && $e->camino === Camino::Largo && ! $e->a_autofacturar => 'Este vehículo lleva factura: primero se transfiere a nombre de Aval.',
            $tipo === TipoTransferencia::AAval && $e->camino === Camino::Corto => 'Este vehículo ya se transfirió directo al comprador.',
            $tipo === TipoTransferencia::ACliente && ! $deAval => 'Primero registrá la transferencia a nombre de Aval.',
            $tipo === TipoTransferencia::ACliente && $e->venta_fecha === null => 'Primero registrá a quién se le vendió.',
            default => null,
        };

        if ($falla !== null) {
            throw new ReglaDeNegocioException('transferencia_no_corresponde', $falla);
        }
    }

    /** @param  non-empty-list<TipoImpositivo>  $tipos */
    private function proponerTramites(Caso08 $e, MomentoImpositivo $momento, array $tipos, ?string $anterior, string $nueva, int $actorId): void
    {
        foreach ($tipos as $tipo) {
            TramiteImpositivo::query()->create([
                'caso_id' => $e->caso_id, 'momento' => $momento, 'tipo' => $tipo, 'radicacion_anterior' => $anterior, 'radicacion_nueva' => $nueva,
                'created_by' => $actorId, 'updated_by' => $actorId,
            ]);
        }
    }

    /** Solo el ente provincial da el beneficio (§6.11). Nace "todavía no solicitada". */
    private function abrirExencion(Caso08 $e, EntePatente $ente, int $actorId): void
    {
        if ($ente === EntePatente::Provincia) {
            ExencionPatente::query()->firstOrCreate(['caso_id' => $e->caso_id], [
                'estado' => EstadoExencion::PorSolicitar, 'created_by' => $actorId, 'updated_by' => $actorId,
            ]);
        }
    }
}
