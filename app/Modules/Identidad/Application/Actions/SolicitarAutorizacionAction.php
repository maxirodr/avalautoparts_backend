<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Actions;

use App\Modules\Identidad\Application\Services\RegistroDeActividad;
use App\Modules\Identidad\Application\Services\TiposDeAutorizacion;
use App\Modules\Identidad\Contracts\AutorizacionResuelta;
use App\Modules\Identidad\Contracts\EstadoAutorizacion;
use App\Modules\Identidad\Contracts\ManejadorDeAutorizacion;
use App\Modules\Identidad\Contracts\ResultadoDeSolicitud;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Domain\Enums\ResultadoActividad;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Identidad\Events\AutorizacionSolicitada;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** La acción queda pendiente hasta que un superior la resuelve; si no pide autorización, se aplica y queda la huella. */
final readonly class SolicitarAutorizacionAction
{
    public function __construct(
        private TiposDeAutorizacion $tipos,
        private RegistroDeActividad $actividad,
    ) {}

    public function execute(SolicitudDeAutorizacion $solicitud): ResultadoDeSolicitud
    {
        $manejador = $this->tipos->de($solicitud->tipo);

        return DB::transaction(function () use ($solicitud, $manejador): ResultadoDeSolicitud {
            $existente = $this->pendiente($solicitud->tipo, $solicitud->sujeto->tipo, $solicitud->sujeto->id);
            if ($existente !== null) {
                return ResultadoDeSolicitud::pendiente($existente->uuid, yaEstabaPedida: true);
            }

            if (! $this->tipos->requiere($manejador)) {
                $this->aplicarSinAutorizacion($solicitud, $manejador);

                return ResultadoDeSolicitud::aplicada();
            }

            try {
                $autorizacion = DB::transaction(fn (): Autorizacion => $this->crear($solicitud));
            } catch (UniqueConstraintViolationException $e) {
                // Otro pedido igual entró al mismo tiempo: es ese.
                $existente = $this->pendiente($solicitud->tipo, $solicitud->sujeto->tipo, $solicitud->sujeto->id, bloquear: true) ?? throw $e;

                return ResultadoDeSolicitud::pendiente($existente->uuid, yaEstabaPedida: true);
            }

            $this->registrar('identidad.autorizacion_pedida', $solicitud, "Pidió autorización: {$autorizacion->resumen}");
            event(new AutorizacionSolicitada(
                $autorizacion->uuid,
                $this->tipos->permiso($manejador),
                $autorizacion->resumen,
                $autorizacion->motivo_solicitud,
                $solicitud->actor->userId(),
                $solicitud->actor->user->name,
            ));

            return ResultadoDeSolicitud::pendiente($autorizacion->uuid);
        });
    }

    public function pendiente(string $tipo, string $sujetoTipo, int $sujetoId, bool $bloquear = false): ?Autorizacion
    {
        $pedido = Autorizacion::query()->where('pendiente_clave', "{$tipo}:{$sujetoTipo}:{$sujetoId}");

        return $bloquear ? $pedido->lockForUpdate()->first() : $pedido->first();
    }

    private function crear(SolicitudDeAutorizacion $solicitud): Autorizacion
    {
        return Autorizacion::query()->create([
            'tipo' => $solicitud->tipo,
            'estado' => EstadoAutorizacion::Pendiente,
            'sujeto_tipo' => $solicitud->sujeto->tipo,
            'sujeto_id' => $solicitud->sujeto->id,
            'sujeto_uuid' => $solicitud->sujeto->uuid,
            'resumen' => trim($solicitud->resumen),
            'solicitada_por' => $solicitud->actor->userId(),
            'motivo_solicitud' => trim($solicitud->motivo),
            'datos' => $solicitud->datos,
        ]);
    }

    private function aplicarSinAutorizacion(SolicitudDeAutorizacion $solicitud, ManejadorDeAutorizacion $manejador): void
    {
        $manejador->alAprobar(new AutorizacionResuelta(
            id: null,
            tipo: $solicitud->tipo,
            sujeto: $solicitud->sujeto,
            datos: $solicitud->datos,
            motivoSolicitud: trim($solicitud->motivo),
            solicitadaPor: $solicitud->actor->userId(),
            actor: $solicitud->actor,
        ));
        $this->registrar('identidad.autorizacion_no_requerida', $solicitud, trim($solicitud->resumen).' (hoy no pide autorización)');
    }

    private function registrar(string $accion, SolicitudDeAutorizacion $solicitud, string $descripcion): void
    {
        $actor = $solicitud->actor;

        $this->actividad->registrar($accion, ResultadoActividad::Ok, $actor->userId(), $actor->origen, $actor->sucursalId, $solicitud->sujeto->tipo, $solicitud->sujeto->uuid, [
            'descripcion' => $descripcion,
            'solicitada_por' => $actor->user->name,
            'motivo' => trim($solicitud->motivo),
        ], excepcion: true);
    }
}
