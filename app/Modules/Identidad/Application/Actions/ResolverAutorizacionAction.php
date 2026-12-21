<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Application\Services\TiposDeAutorizacion;
use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\EstadoAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Identidad\Events\AutorizacionFueResuelta;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Un superior aprueba o rechaza (§6.5). Aprobar y aplicar la acción van en una sola transacción: o quedan las dos
 * o ninguna, y el pedido se consume una vez. Quien pide no se autoriza a sí mismo (seguridad §2).
 */
final readonly class ResolverAutorizacionAction
{
    private const int INTENTOS_POR_BLOQUEO = 3;

    public function __construct(
        private TiposDeAutorizacion $tipos,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(string $uuid, bool $aprobar, ?string $motivo, Actor $actor): Autorizacion
    {
        return DB::transaction(function () use ($uuid, $aprobar, $motivo, $actor): Autorizacion {
            $autorizacion = Autorizacion::query()->where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if (! $this->tipos->puedeAutorizar($actor->userId(), $autorizacion->tipo)) {
                throw new AuthorizationException('No tenés permiso para resolver este pedido.');
            }
            if ($autorizacion->solicitada_por === $actor->userId()) {
                throw new AuthorizationException('No podés autorizar tu propio pedido: lo tiene que resolver otra persona.');
            }
            if ($autorizacion->estado !== EstadoAutorizacion::Pendiente) {
                throw new ReglaDeNegocioException('autorizacion_ya_resuelta', 'Este pedido ya lo resolvió '.($autorizacion->superior->name ?? 'otra persona').'.');
            }

            $autorizacion->update([
                'estado' => $aprobar ? EstadoAutorizacion::Aprobada : EstadoAutorizacion::Rechazada,
                'resuelta_por' => $actor->userId(),
                'resuelta_at' => now(),
                'motivo_resolucion' => $motivo,
            ]);

            $resuelta = $this->resuelta($autorizacion, $actor);
            $manejador = $this->tipos->de($autorizacion->tipo);

            if ($aprobar) {
                $manejador->alAprobar($resuelta);
                $autorizacion->update(['estado' => EstadoAutorizacion::Consumida, 'consumida_at' => now()]);
            } else {
                $manejador->alRechazar($resuelta);
            }

            $this->dejarHuella($autorizacion, $aprobar, $actor);

            return $autorizacion->refresh();
        }, self::INTENTOS_POR_BLOQUEO);
    }

    private function resuelta(Autorizacion $autorizacion, Actor $actor): AutorizacionResuelta
    {
        return new AutorizacionResuelta(
            id: $autorizacion->id,
            tipo: $autorizacion->tipo,
            sujeto: new SujetoDeAutorizacion($autorizacion->sujeto_tipo, $autorizacion->sujeto_id, $autorizacion->sujeto_uuid),
            datos: $autorizacion->datos,
            motivoSolicitud: $autorizacion->motivo_solicitud,
            solicitadaPor: $autorizacion->solicitada_por,
            actor: $actor,
            motivoResolucion: $autorizacion->motivo_resolucion,
        );
    }

    private function dejarHuella(Autorizacion $autorizacion, bool $aprobada, Actor $actor): void
    {
        $this->actividad->registrar(
            $aprobada ? 'identidad.autorizacion_aprobada' : 'identidad.autorizacion_rechazada',
            ResultadoActividad::Ok,
            $actor->userId(),
            $actor->origen,
            $actor->sucursalId,
            $autorizacion->sujeto_tipo,
            $autorizacion->sujeto_uuid,
            [
                'descripcion' => ($aprobada ? 'Autorizó: ' : 'Rechazó el pedido: ').$autorizacion->resumen,
                'solicitada_por' => $autorizacion->solicitante->name,
                $aprobada ? 'autorizada_por' : 'rechazada_por' => $actor->user->name,
                'motivo_del_pedido' => $autorizacion->motivo_solicitud,
                'motivo' => $autorizacion->motivo_resolucion,
            ],
            excepcion: true,
        );

        event(new AutorizacionFueResuelta(
            $autorizacion->uuid,
            $aprobada,
            $autorizacion->resumen,
            $autorizacion->solicitada_por,
            $actor->user->name,
            $autorizacion->motivo_resolucion,
        ));
    }
}
