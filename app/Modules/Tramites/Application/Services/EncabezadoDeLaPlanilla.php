<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Casos\Contracts\DatosDeLaPlanilla;
use App\Modules\Tramites\Domain\Planillas\EncabezadoPlanilla;

/** El encabezado de la planilla, para guardarlo y para llevarlo a la ficha del vehículo. */
final class EncabezadoDeLaPlanilla
{
    /** @return array<string, string|null> */
    public static function paraGuardar(EncabezadoPlanilla $encabezado): array
    {
        return [
            'dominio' => $encabezado->dominio,
            'certificado_baja' => $encabezado->certificadoBaja,
            'numero_control' => $encabezado->controlFormulario04d,
            'numero_tramite' => $encabezado->numeroTramite,
            'fecha' => $encabezado->fecha,
            'anio' => $encabezado->automotor?->anio,
            'marca_motor' => $encabezado->automotor?->marcaMotor,
            'numero_motor' => $encabezado->automotor?->numeroMotor,
            'marca_chasis' => $encabezado->automotor?->marcaChasis,
            'numero_chasis' => $encabezado->automotor?->numeroChasis,
        ];
    }

    /** @param  array<string, string|null>  $guardado */
    public static function paraLaFicha(array $guardado): DatosDeLaPlanilla
    {
        return new DatosDeLaPlanilla(
            certificadoBaja: $guardado['certificado_baja'] ?? null,
            numeroControl: $guardado['numero_control'] ?? null,
            numeroTramite: $guardado['numero_tramite'] ?? null,
            anio: $guardado['anio'] ?? null,
            marcaMotor: $guardado['marca_motor'] ?? null,
            numeroMotor: $guardado['numero_motor'] ?? null,
            marcaChasis: $guardado['marca_chasis'] ?? null,
            numeroChasis: $guardado['numero_chasis'] ?? null,
        );
    }
}
