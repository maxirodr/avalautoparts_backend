<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\FilaRechazadaException;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;
use App\Modules\Importacion\Domain\Rules\Texto;
use App\Modules\Stock\Contracts\RevisionDelBuscador;
use App\Modules\Tramites\Contracts\PiezaDelCatalogoPorNombre;

/**
 * E2-IMP-01: lo que el buscador tiene anotado pasa a las piezas del vehículo (Stock). Las sugeridas quedan
 * confirmadas o descartadas, como en una tanda (§10); lo que una persona ya revisó en el sistema no se pisa y queda
 * avisado. No da de alta piezas ni toca ubicaciones. El mismo renglón, en este archivo o en otro, deja lo mismo.
 */
final class PlanillaBuscadorDestino extends DestinoConMapeoLegado
{
    public function __construct(
        MapeoLegadoRepository $mapeo,
        private readonly CasoLookup $casos,
        private readonly PiezaDelCatalogoPorNombre $catalogo,
        private readonly RevisionDelBuscador $revision,
    ) {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $caso = $this->casos->porRp(self::entero($normalizados, 'rp') ?? 0)
            ?? throw new FilaRechazadaException(new Motivo('caso_inexistente', 'Ese RP no está cargado: importar primero los casos.'));
        $pieza = $this->catalogo->porNombre(self::textoRequerido($normalizados, 'pieza'))
            ?? throw new FilaRechazadaException(new Motivo('pieza_sin_equivalencia', 'La pieza no coincide con una sola del catálogo: hay que sumar su equivalencia.'));

        $resultado = self::rechazandoReglas(fn () => $this->revision->anotar(
            $caso->id,
            $pieza->id,
            self::siNo($normalizados, 'esta') === false ? 0 : self::entero($normalizados, 'cantidad'),
            self::texto($normalizados, 'conservacion'),
            self::texto($normalizados, 'observacion'),
            $corrida->actorId,
            (string) $corrida->importacionId,
        ));

        $avisos = [];
        if ($resultado->yaRevisadas > 0) {
            $avisos[] = new Motivo('ya_revisada', 'Una persona ya había revisado esa pieza en el sistema con otro resultado: no se cambió.');
        }
        if ($resultado->sinCargar > 0) {
            $avisos[] = new Motivo('piezas_sin_cargar', 'La planilla dice más unidades de las que el vehículo tiene cargadas: las que faltan se dan de alta desde el depósito.');
        }
        $dominio = self::texto($normalizados, 'dominio');
        if ($dominio !== null && $caso->dominio !== null && self::sinSeparadores($dominio) !== self::sinSeparadores($caso->dominio)) {
            $avisos[] = new Motivo('dominio_distinto', 'El dominio de la planilla no coincide con el del caso de ese RP.');
        }

        return new EntidadAplicada('piezas', $resultado->piezaId, $avisos);
    }

    private static function sinSeparadores(string $dominio): string
    {
        return str_replace(' ', '', Texto::claveNombre($dominio));
    }
}
