<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Queries;

use App\Models\User;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Modules\Ordenes\Application\Services\AvisoDeStock;
use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Application\Services\LugarDeLasPartes;
use App\Modules\Ordenes\Application\Services\Prioridad;
use App\Modules\Ordenes\Application\Services\ReglasDelPedido;
use App\Modules\Ordenes\Contracts\OrdenesPermiso;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Predio\Contracts\FuncionUbicacion;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\UbicacionResumen;
use App\Modules\Stock\Contracts\PiezaParaDesarmar;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;

/**
 * Lo que necesita el formulario del pedido (C.5): las piezas puestas del vehículo que todavía se pueden pedir, adónde
 * llegaría cada una, el límite de «cliente esperando» que le queda al vendedor y a quién se le puede dirigir.
 */
final readonly class OpcionesDelPedido
{
    public function __construct(
        private CasoLookup $casos,
        private ReglasDelPedido $reglas,
        private PiezasParaDesarmar $piezas,
        private CatalogoPiezas $catalogo,
        private Encaminamiento $encaminamiento,
        private UbicacionDeVehiculos $dondeEstan,
        private LugarDeLasPartes $partes,
        private Ubicaciones $ubicaciones,
        private Prioridad $prioridad,
        private DirectorioDePersonas $directorio,
        private AvisoDeStock $avisoDeStock,
    ) {}

    /** @return array<string, mixed> */
    public function para(string $casoUuid, Actor $actor): array
    {
        $caso = $this->casos->porUuid($casoUuid) ?? throw new ReglaDeNegocioException('caso_inexistente', 'No encontramos ese vehículo.');
        $donde = $this->dondeEstan->actual($caso->id);
        $puestas = $this->piezas->puestasDelVehiculo($caso->id);
        $catalogo = $this->catalogo->porIds(array_values(array_unique(array_map(fn (PiezaParaDesarmar $p): int => $p->piezaCatalogoId, $puestas))));
        $pedidas = OrdenDesarme::query()->where('caso_id', $caso->id)->whereIn('estado', EstadoOrden::abiertas())->pluck('pieza_id')->all();
        $limite = $this->prioridad->limite();
        $enDeposito = $this->avisoDeStock->para(array_map(fn (PiezaParaDesarmar $p): int => $p->id, $puestas));
        // Del vehículo partido cada pieza está donde está su parte (§6.4, D-281): ahí llega la orden.
        $lugares = $this->partes->enLote(array_map(fn (PiezaParaDesarmar $p): array => [$caso->id, $p->estructuraId], $puestas));

        return [
            'vehiculo' => ['caso_uuid' => $caso->uuid, 'rp' => $caso->rp, 'marca' => $caso->marca, 'modelo' => $caso->modelo, 'anio' => $caso->anio],
            'donde_esta' => $donde?->etiqueta,
            'ubicacion' => $donde?->ubicacionNombre,
            'bloqueo' => $this->bloqueo($caso->id, $donde?->ubicacionId),
            // Qué puede hacer esta persona con las piezas de la lista: consultar al buscador, pedir el desarme o las dos.
            'puede' => [
                'consultar' => $actor->user->can(OrdenesPermiso::Consultar->value),
                'pedir' => $actor->user->can(OrdenesPermiso::Crear->value),
            ],
            'piezas' => array_map(function (PiezaParaDesarmar $pieza) use ($caso, $catalogo, $pedidas, $lugares, $enDeposito): array {
                $area = $this->encaminamiento->area($pieza->piezaCatalogoId);
                $datos = $catalogo[$pieza->piezaCatalogoId] ?? null;
                $yaPedida = in_array($pieza->id, $pedidas, true);
                $motivo = $this->reglas->motivoParaNoPedir($pieza, $yaPedida);
                $lugar = $lugares[LugarDeLasPartes::clave($caso->id, $pieza->estructuraId)] ?? null;

                return [
                    'uuid' => $pieza->uuid,
                    'catalogo_uuid' => $datos?->uuid,
                    'codigo' => $datos?->codigoOficial,
                    'descripcion' => $datos?->descripcion,
                    'condicion_entrega' => $datos?->condicionEntrega,
                    'area' => $area->value,
                    'area_etiqueta' => $area->etiqueta(),
                    'se_desarma_ahi' => $lugar?->ubicacionId !== null && $this->encaminamiento->seDesarmaAhi($lugar->ubicacionId, $area),
                    // Solo en el vehículo partido: en qué parte está puesta (`chasis` / `cabina`) y dónde está esa parte.
                    'parte' => $pieza->estructuraId === null ? null : $lugar?->parte,
                    'donde_esta' => $lugar?->etiqueta,
                    'a_confirmar' => $pieza->estaAConfirmar(),
                    'con_documentacion' => $pieza->conDocumentacion,
                    'necesita_autorizacion' => $pieza->conDocumentacion && ! $pieza->habilitada,
                    'ya_pedida' => $yaPedida,
                    'ajuste_pendiente' => $pieza->esperaAjusteDeStock(),
                    'pedible' => $motivo === null,
                    'motivo_no_pedible' => $motivo,
                    // El aviso de stock existente (§6.5): no bloquea; para pedirla igual se manda `seguir_igual`.
                    'stock_existente' => $enDeposito[$pieza->id] ?? null,
                ];
            }, $puestas),
            'cliente_esperando' => ['usadas' => $this->prioridad->usadas($actor->userId()), 'limite' => $limite],
            'sucursales_retiro' => array_map(fn (UbicacionResumen $u): array => ['uuid' => $u->uuid, 'nombre' => $u->nombre], $this->ubicaciones->conFuncion(FuncionUbicacion::Vende)),
            'sucursal_retiro_uuid' => $actor->sucursalId === null ? null : $this->ubicaciones->porId($actor->sucursalId)?->uuid,
            'personas' => $donde?->ubicacionId === null ? [] : $this->quienesDesarman(),
        ];
    }

    private function bloqueo(int $casoId, ?int $ubicacionId): ?string
    {
        return $this->reglas->bloqueo($casoId)[1]
            ?? ($ubicacionId === null ? 'El vehículo todavía no está en ningún lugar (viaja o no se recibió): pedilo cuando llegue.' : null);
    }

    /** @return list<array{uuid: string, nombre: string}> */
    public function quienesDesarman(): array
    {
        return array_values(User::query()->whereIn('id', $this->directorio->conPermiso(OrdenesPermiso::Trabajar->value))->orderBy('name')->get(['id', 'uuid', 'name'])
            ->map(fn (User $u): array => ['uuid' => $u->uuid, 'nombre' => $u->name])->values()->all());
    }
}
