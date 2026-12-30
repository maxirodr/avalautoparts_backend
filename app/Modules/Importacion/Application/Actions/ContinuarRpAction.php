<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Actions;

use App\Modules\Casos\Contracts\NumeracionDelRp;
use App\Modules\Identidad\Contracts\HechoDeActividad;
use App\Modules\Identidad\Contracts\RegistradorDeActividad;
use App\Shared\Auth\Actor;
use Illuminate\Support\Facades\DB;

/**
 * El día del cambio (E1-IMP-08 crit. 1): desde qué número sigue el RP. Un número menor o igual al mayor RP cargado
 * se rechaza, porque ningún RP se renumera ni se reutiliza (E1-IMP-03 crit. 3). Queda en la actividad quién, cuándo,
 * y el número de antes y el de después.
 */
final readonly class ContinuarRpAction
{
    public function __construct(
        private NumeracionDelRp $numeracion,
        private RegistradorDeActividad $actividad,
    ) {}

    public function execute(int $numero, Actor $actor): void
    {
        DB::transaction(function () use ($numero, $actor): void {
            $antes = $this->numeracion->siguiente();
            $this->numeracion->continuarDesde($numero);

            $this->actividad->registrar(new HechoDeActividad(
                accion: 'importacion.rp_continuado',
                descripcion: "Fijó que el RP sigue desde el {$numero} (antes seguía desde el {$antes}).",
                actor: $actor,
                entidad: 'rp',
                detalle: ['antes' => $antes, 'despues' => $numero, 'mayor_cargado' => $this->numeracion->mayorCargado()],
            ));
        });
    }
}
