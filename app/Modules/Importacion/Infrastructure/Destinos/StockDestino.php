<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\FilaRechazadaException;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;
use App\Modules\Importacion\Domain\Rules\Texto;
use App\Modules\Stock\Contracts\PiezaMigrada;
use App\Modules\Stock\Contracts\RegistroPiezasMigradas;
use App\Modules\Stock\Contracts\VentasDelSistemaViejo;
use App\Modules\Tramites\Contracts\PiezaDelCatalogoPorNombre;
use App\Modules\Tramites\Contracts\RegistroObleasMigradas;

/**
 * E1-IMP-04: la pieza en su estantería (Stock) con su oblea tal como vino (Tramites). La oblea que ya es de otra
 * pieza no se carga: va al informe para que decida el cliente. «Con documentación» sale de tener oblea; el
 * `Tipo Stock` del sistema actual solo avisa cuando la contradice.
 */
final class StockDestino extends DestinoConMapeoLegado
{
    public function __construct(
        MapeoLegadoRepository $mapeo,
        private readonly RegistroPiezasMigradas $piezas,
        private readonly RegistroObleasMigradas $obleas,
        private readonly PiezaDelCatalogoPorNombre $catalogo,
        private readonly CasoLookup $casos,
        private readonly VentasDelSistemaViejo $stock,
    ) {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $deposito = $corrida->ubicacionId ?? throw new FilaRechazadaException(new Motivo('falta_deposito', 'La corrida no dice en qué depósito están las piezas.'));
        $pieza = $this->catalogo->porNombre(self::textoRequerido($normalizados, 'pieza'))
            ?? throw new FilaRechazadaException(new Motivo('pieza_sin_equivalencia', 'La pieza no coincide con una sola del catálogo: hay que sumar su equivalencia.'));
        $rp = self::entero($normalizados, 'rp');
        $caso = $rp === null ? null : ($this->casos->porRp($rp)
            ?? throw new FilaRechazadaException(new Motivo('caso_inexistente', 'Ese RP no está cargado: importar primero los casos.')));
        $oblea = self::texto($normalizados, 'oblea');
        $identidad = self::texto($normalizados, 'oblea_identidad');
        $avisos = $this->avisos($normalizados, $caso, $oblea !== null);
        $this->rechazarSiLaObleaEsDeOtraPieza($identidad, $pieza->id, $caso?->rp);

        $id = $this->conMapeo(
            $identidad ?? self::texto($normalizados, 'codigo_interno'),
            $identidad !== null ? 'pieza_oblea' : 'pieza_codigo_interno',
            'piezas',
            $corrida->importacionId,
            fn (): int => self::rechazandoReglas(function () use ($pieza, $deposito, $caso, $normalizados, $oblea, $corrida): int {
                $id = $this->piezas->registrar(new PiezaMigrada(
                    piezaCatalogoId: $pieza->id,
                    ubicacionId: $deposito,
                    casoId: $caso?->id,
                    estanteria: self::texto($normalizados, 'ubicacion'),
                    conDocumentacion: $oblea !== null,
                    codigoInternoLegado: self::texto($normalizados, 'codigo_interno'),
                    codigoInternoAutoLegado: self::texto($normalizados, 'codigo_interno_auto'),
                    numeroGrabado: self::texto($normalizados, 'numero_motor'),
                ), $corrida->actorId);

                if ($oblea !== null) {
                    $this->obleas->asignar($id, $oblea, $corrida->actorId);
                }

                return $id;
            }),
        );

        return new EntidadAplicada('piezas', $id, $avisos);
    }

    /**
     * La misma oblea (sin ceros) ya cargada en otro archivo es la misma pieza solo si es la misma pieza del mismo RP:
     * si no, es un conflicto que no se carga y va al informe (E1-IMP-04 crit. 2).
     */
    private function rechazarSiLaObleaEsDeOtraPieza(?string $identidad, int $piezaCatalogoId, ?int $rp): void
    {
        $existente = $identidad === null ? null : $this->mapeo->idDestino('pieza_oblea', $identidad);
        $cargada = $existente === null ? null : $this->stock->pieza($existente);

        if ($cargada !== null && ($cargada->piezaCatalogoId !== $piezaCatalogoId || $cargada->rp !== $rp)) {
            throw new FilaRechazadaException(new Motivo('oblea_de_otra_pieza', 'Esa oblea ya es de otra pieza: no se carga. Lo decide el cliente.'));
        }
    }

    /**
     * @param  array<string, scalar|list<string>|null>  $normalizados
     * @return list<Motivo>
     */
    private function avisos(array $normalizados, ?CasoResumen $caso, bool $conOblea): array
    {
        $avisos = [];
        $tipoStock = Texto::claveNombre(self::texto($normalizados, 'tipo_stock') ?? '');
        $diceSin = str_contains($tipoStock, 'sin');
        $diceCon = ! $diceSin && ($tipoStock !== '' && (str_contains($tipoStock, 'con') || str_contains($tipoStock, 'rudac')));

        if (($conOblea && $diceSin) || (! $conOblea && $diceCon)) {
            $avisos[] = new Motivo('tipo_stock_distinto', 'El tipo de stock del sistema anterior no coincide con tener o no oblea: entró según la oblea.');
        }

        if (self::texto($normalizados, 'ubicacion') === null) {
            $avisos[] = new Motivo('sin_ubicacion', 'La pieza no tenía ubicación: entró sin estantería.');
        }

        $marca = self::texto($normalizados, 'marca');
        $modelo = self::texto($normalizados, 'modelo');

        if ($caso !== null && (self::distinto($marca, $caso->marca) || self::distinto($modelo, $caso->modelo))) {
            $avisos[] = new Motivo('vehiculo_distinto', 'La marca o el modelo no coinciden con los del vehículo de ese RP.');
        }

        return $avisos;
    }

    private static function distinto(?string $planilla, ?string $caso): bool
    {
        return $planilla !== null && $caso !== null && Texto::claveNombre($planilla) !== Texto::claveNombre($caso);
    }
}
