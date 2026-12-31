<?php

declare(strict_types=1);

namespace Tests\Modules\Stock\Support;

use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoFormulario;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FormularioBaja;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Stock\Domain\Models\Compactacion;
use Tests\Modules\Ordenes\Support\Mundo;

/** Vehículos ficticios para compactar: parados en un predio, con su baja cargada o sin ella. */
final class Compactables
{
    /**
     * Un vehículo dado de baja parado en ese predio. Por omisión es un 04C, que no lleva trámite de piezas propio;
     * con `baja_04d` el trámite de sus piezas queda sin finalizar.
     */
    public static function dadoDeBaja(int $casoId, string $predio = 'La Loma', string $tipoCaso = 'baja_04c'): Caso
    {
        $caso = self::sinBaja($casoId, $predio, $tipoCaso);
        FormularioBaja::query()->create([
            'caso_id' => $casoId,
            'tipo' => $tipoCaso === 'baja_04d' ? TipoFormulario::F04d : TipoFormulario::F04,
            'parte' => ParteFormulario::Vehiculo,
            ...$tipoCaso === 'baja_04d' ? ['numero_certificado_baja' => "CB-FICT-{$casoId}"] : ['numero_formulario' => "F04-FICT-{$casoId}"],
        ]);

        return $caso;
    }

    public static function sinBaja(int $casoId, string $predio = 'La Loma', string $tipoCaso = 'baja_04c'): Caso
    {
        $caso = casoConId($casoId, 95000 + $casoId, tipoCaso: $tipoCaso);
        Mundo::vehiculoEn($casoId, $predio);

        return $caso;
    }

    public static function de(int $casoId): Compactacion
    {
        return Compactacion::query()->where('caso_id', $casoId)->latest('id')->firstOrFail();
    }

    public static function autorizacion(Compactacion $compactacion): Autorizacion
    {
        return Autorizacion::query()->where(['tipo' => 'compactar_con_pendientes', 'sujeto_tipo' => 'compactacion', 'sujeto_id' => $compactacion->id])->sole();
    }
}
