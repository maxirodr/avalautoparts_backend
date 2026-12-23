<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Resources;

use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos08\Application\Services\PlazosDel08;
use App\Modules\Casos08\Domain\Enums\ACargoDe;
use App\Modules\Casos08\Domain\Enums\Camino;
use App\Modules\Casos08\Domain\Enums\EntePatente;
use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use App\Modules\Casos08\Domain\Enums\MomentoImpositivo;
use App\Modules\Casos08\Domain\Enums\TipoCompra;
use App\Modules\Casos08\Domain\Enums\TipoExencion;
use App\Modules\Casos08\Domain\Enums\TipoImpositivo;
use App\Modules\Casos08\Domain\Enums\TipoTenencia;
use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Modules\Casos08\Domain\Models\ComprobanteCompra08;
use App\Modules\Casos08\Domain\Models\CuotaExenta;
use App\Modules\Casos08\Domain\Models\CuotaPatente;
use App\Modules\Casos08\Domain\Models\ExencionPatente;
use App\Modules\Casos08\Domain\Models\Multa;
use App\Modules\Casos08\Domain\Models\PasoExencion;
use App\Modules\Casos08\Domain\Models\SeguroFlota;
use App\Modules\Casos08\Domain\Models\Tenencia08;
use App\Modules\Casos08\Domain\Models\TramiteImpositivo;
use App\Modules\Casos08\Domain\Models\Transferencia08;
use App\Shared\Archivos\Archivo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** El expediente del 08 con los datos del vehículo, que los da Casos. Importes en centavos. */
final class Caso08Resource extends JsonResource
{
    public function __construct(private readonly Caso08 $e, private readonly CasoResumen $caso)
    {
        parent::__construct($e);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $e = $this->e;

        return [
            'caso' => [
                'uuid' => $this->caso->uuid, 'rp' => $this->caso->rp, 'dominio' => $this->caso->dominio, 'marca' => $this->caso->marca,
                'modelo' => $this->caso->modelo, 'anio' => $this->caso->anio, 'variante' => $this->caso->variante08, 'complicado' => $this->caso->complicado,
            ],
            'registro' => $e->radicacion_origen,
            'provincia_id' => $e->radicacion_provincia_id,
            'registro_actual' => $e->radicacion_actual,
            'provincia_actual_id' => $e->radicacion_actual_provincia_id,
            'ente' => self::opcion($e->patente_ente),
            'tipo_gestion' => $e->tipo_gestion,
            'lleva_factura' => $e->lleva_factura,
            'factura_determinada' => $e->factura_determinada,
            'deuda_patentes' => $e->deuda_patentes,
            'deuda_multas' => $e->deuda_multas,
            'camino' => self::opcion($e->camino),
            'espera_desde' => $e->espera_desde?->toDateString(),
            'espera_vence_el' => $e->espera_vence_at?->toDateString(),
            'a_autofacturar' => $e->a_autofacturar,
            'venta' => $e->venta_fecha === null ? null : ['comprador' => $e->venta_cliente, 'fecha' => $e->venta_fecha->toDateString(), 'comprobante' => self::url($e->archivoVenta)],
            'denuncia_requerida' => $e->denuncia_requerida,
            'denuncia' => $e->denuncia === null ? null : ['fecha' => $e->denuncia->fecha->toDateString(), 'comprobante' => self::url($e->denuncia->archivo)],
            'vuelve_a_la_baja' => $e->decidido_desarmar_at === null ? null : [
                'cuando' => $e->decidido_desarmar_at->toIso8601String(), 'motivo' => $e->decidido_desarmar_motivo, 'quien' => $e->decididoDesarmarPor?->name,
            ],
            'cerrado_at' => $e->cerrado_at?->toIso8601String(),
            'transferencias' => $e->transferencias->map(static fn (Transferencia08 $t): array => [
                'uuid' => $t->uuid, 'tipo' => self::opcion($t->tipo), 'fecha' => $t->fecha->toDateString(), 'comprador' => $t->cliente_nombre, 'titulo' => self::url($t->archivo),
            ])->all(),
            'compras' => $e->compras->map(static fn (ComprobanteCompra08 $c): array => [
                'uuid' => $c->uuid, 'tipo' => self::opcion($c->tipo), 'numero' => $c->numero, 'fecha' => $c->fecha->toDateString(), 'comprobante' => self::url($c->archivo),
            ])->all(),
            'tramites' => $e->tramites->map(static fn (TramiteImpositivo $t): array => [
                'uuid' => $t->uuid, 'momento' => self::opcion($t->momento), 'tipo' => self::opcion($t->tipo), 'ente' => $t->ente,
                'radicacion_anterior' => $t->radicacion_anterior, 'radicacion_nueva' => $t->radicacion_nueva,
                'pendiente' => $t->fecha === null, 'fecha' => $t->fecha?->toDateString(), 'comprobante' => self::url($t->archivo),
            ])->all(),
            'exencion' => $e->exencion === null ? null : self::exencion($e->exencion),
            'tenencias' => $e->tenencias->map(static fn (Tenencia08 $t): array => [
                'uuid' => $t->uuid, 'tipo' => self::opcion($t->tipo), 'desde' => $t->desde->toDateString(), 'hasta' => $t->hasta?->toDateString(),
                'seguros' => $t->seguros->map(static fn (SeguroFlota $s): array => [
                    'uuid' => $s->uuid, 'poliza' => $s->poliza, 'importe' => $s->importe_cuota, 'vence_el' => $s->vence_el?->toDateString(), 'comprobante' => self::url($s->archivo),
                ])->all(),
            ])->all(),
            'cuotas' => $e->cuotas->map(static fn (CuotaPatente $c): array => [
                'uuid' => $c->uuid, 'ente' => self::opcion($c->ente), 'periodo' => $c->periodo, 'importe' => $c->importe, 'vence_el' => $c->vence_el->toDateString(),
                'pagada' => $c->pagada_at !== null, 'pagada_el' => $c->pagada_at?->toDateString(), 'a_cargo_de' => self::opcion($c->a_cargo_de), 'comprobante' => self::url($c->archivoPago),
            ])->all(),
            'multas' => $e->multas->map(static fn (Multa $m): array => [
                'uuid' => $m->uuid, 'fecha' => $m->fecha->toDateString(), 'importe' => $m->importe, 'a_cargo_de' => self::opcion($m->a_cargo_de), 'comprobante' => self::url($m->archivo),
            ])->all(),
            // Sin vender, es el costo de tener el vehículo parado.
            'costo_mantenimiento' => ['de_la_empresa' => $e->costoDeMantenimiento(ACargoDe::Aval), 'del_cliente' => $e->costoDeMantenimiento(ACargoDe::Cliente)],
        ];
    }

    /** @return array<string, mixed> */
    private static function exencion(ExencionPatente $x): array
    {
        return [
            'estado' => self::opcion($x->estado),
            'numero_tramite' => $x->numero_tramite,
            'fecha_estimada' => $x->fecha_estimada_respuesta?->toDateString(),
            'expediente' => $x->expediente,
            // El propio del vehículo o, si no tiene, el general de los parámetros. null = sin definir.
            'avisa_hasta_centesimas' => $x->avisa_hasta_centesimas ?? app(PlazosDel08::class)->exencionAvisaHasta(),
            'avisa_hasta_propio' => $x->avisa_hasta_centesimas !== null,
            'suma_centesimas' => $x->suma_centesimas,
            'cierra' => $x->cierra,
            'pasos' => $x->pasos->map(static fn (PasoExencion $p): array => ['paso' => self::opcion($p->paso), 'fecha' => $p->fecha->toDateString(), 'correo' => self::url($p->archivo)])->all(),
            'cuotas' => $x->cuotas->map(static fn (CuotaExenta $c): array => ['cuota' => $c->cuota, 'tipo' => self::opcion($c->tipo), 'centesimas' => $c->centesimas])->all(),
        ];
    }

    /** @return array{valor: string, etiqueta: string}|null */
    private static function opcion(ACargoDe|Camino|EntePatente|EstadoExencion|MomentoImpositivo|TipoCompra|TipoImpositivo|TipoTenencia|TipoTransferencia|TipoExencion|null $enum): ?array
    {
        return $enum === null ? null : ['valor' => $enum->value, 'etiqueta' => $enum->etiqueta()];
    }

    private static function url(?Archivo $archivo): ?string
    {
        return $archivo === null ? null : route('archivos.show', $archivo->uuid, false);
    }
}
