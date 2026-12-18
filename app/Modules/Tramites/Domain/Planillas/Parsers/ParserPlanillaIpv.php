<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Parsers;

use App\Modules\Tramites\Domain\Planillas\DatosAutomotorPlanilla;
use App\Modules\Tramites\Domain\Planillas\EncabezadoPlanilla;
use App\Modules\Tramites\Domain\Planillas\Pdf\PaginaPdf;
use App\Modules\Tramites\Domain\Planillas\TipoPlanillaEnte;

/**
 * Baja digital: "Listado de piezas recuperadas". Encabezado con el trámite, la fecha, el dominio
 * y los datos del automotor ("ETIQUETA: valor"); tabla a dos columnas que se lee
 * número (2 letras + 8 dígitos) → descripción.
 */
final class ParserPlanillaIpv extends ParserPorGrilla
{
    protected function tipo(): TipoPlanillaEnte
    {
        return TipoPlanillaEnte::Ipv;
    }

    protected function frasesQueLaIdentifican(): array
    {
        return ['LISTADO DE PIEZAS RECUPERADAS', 'NUMERO DE SERIE'];
    }

    protected function palabrasDelEncabezadoDeLaTabla(): array
    {
        return ['SERIE', 'DESCRIPCION'];
    }

    protected function descripcionAntesDelNumero(): bool
    {
        return false;
    }

    protected function leerEncabezado(PaginaPdf $primeraHoja, array $arribaDeLaTabla): EncabezadoPlanilla
    {
        $pares = EtiquetasDeEncabezado::enLinea($primeraHoja->renglones($arribaDeLaTabla), $primeraHoja->altoDeRenglon());
        $valor = static fn (string $etiqueta): ?string => self::valorONull($pares[$etiqueta] ?? null);

        return new EncabezadoPlanilla(
            dominio: $valor('DOMINIO'),
            numeroTramite: $valor('TRAMITE'),
            fecha: $valor('FECHA'),
            automotor: new DatosAutomotorPlanilla(
                marca: $valor('MARCA'),
                tipo: $valor('TIPO'),
                modelo: $valor('MODELO'),
                anio: $valor('ANO'),
                marcaMotor: $valor('MARCA MOTOR'),
                numeroMotor: $valor('N MOTOR'),
                marcaChasis: $valor('MARCA CHASIS'),
                numeroChasis: $valor('N CHASIS'),
            ),
        );
    }
}
