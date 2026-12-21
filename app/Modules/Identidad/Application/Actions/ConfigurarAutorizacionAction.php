<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Application\Services\TiposDeAutorizacion;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

/** Qué acciones piden autorización (§6.4), para que al supervisor no le lleguen más avisos de los que puede atender. */
final readonly class ConfigurarAutorizacionAction
{
    public function __construct(
        private TiposDeAutorizacion $tipos,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(string $tipo, bool $requiere, Actor $actor): void
    {
        $manejador = $this->tipos->todos()[$tipo]
            ?? throw new ReglaDeNegocioException('tipo_inexistente', 'Esa acción ya no existe. Recargá la pantalla.');

        if (! $requiere && ! $manejador->sePuedeDesactivar()) {
            throw new ReglaDeNegocioException('autorizacion_obligatoria', "«{$manejador->nombre()}» siempre pide autorización.");
        }

        DB::transaction(function () use ($manejador, $tipo, $requiere, $actor): void {
            $antes = $this->tipos->requiere($manejador);
            if ($antes === $requiere) {
                return;
            }

            DB::table('autorizaciones_config')->updateOrInsert(
                ['tipo' => $tipo],
                ['requiere' => $requiere, 'updated_by' => $actor->userId(), 'updated_at' => now()],
            );
            $this->actividad->registrar('identidad.autorizaciones_configuradas', ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, detalle: [
                'accion' => $manejador->nombre(),
                'antes' => $antes ? 'Pide autorización' : 'No pide autorización',
                'despues' => $requiere ? 'Pide autorización' : 'No pide autorización',
            ]);
        });
    }
}
