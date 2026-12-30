<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Contracts\SujetoDeAutorizacion;
use App\Modules\Ordenes\Application\Services\FotosDeOrdenes;
use App\Modules\Ordenes\Application\Services\HistoriaDeLaOrden;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Contracts\PiezasParaDesarmar;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\MotivoRechazo;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Domain\Models\RechazoOrden;
use App\Modules\Ordenes\Events\OrdenRechazada;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Parametros\Parametros;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * El rechazo con motivo (§6.5, C.5): la orden no se puede cumplir y el vendedor se entera de por qué. Si la pieza estaba
 * rota o no está en el vehículo, el stock queda por corregir: lo aprueba un superior (Stock lo aplica al aprobarse).
 */
final readonly class RechazarOrdenAction
{
    /** El tipo lo maneja Stock (AjusteDeStockPorRechazo): el contrato es este texto. */
    public const string TIPO_AJUSTE = 'ajuste_stock_rechazo';

    public function __construct(
        private HistoriaDeLaOrden $historia,
        private Parametros $parametros,
        private FotosDeOrdenes $fotos,
        private Autorizaciones $autorizaciones,
        private PiezasParaDesarmar $piezas,
    ) {}

    public function execute(OrdenDesarme $orden, MotivoRechazo $motivo, ?string $comentario, ?UploadedFile $foto, Actor $actor): OrdenDesarme
    {
        $comentario = $comentario === null || trim($comentario) === '' ? null : trim($comentario);

        match (true) {
            $motivo === MotivoRechazo::Otro && $comentario === null => throw new ReglaDeNegocioException('rechazo_sin_motivo', 'Contá el motivo del rechazo.'),
            $foto === null && $this->parametros->booleano(OrdenesParametro::RechazoFotoObligatoria) => throw new ReglaDeNegocioException('rechazo_sin_foto', 'Sacale una foto para mostrar el motivo.'),
            default => null,
        };

        return DB::transaction(function () use ($orden, $motivo, $comentario, $foto, $actor): OrdenDesarme {
            $orden = OrdenDesarme::query()->whereKey($orden->id)->lockForUpdate()->firstOrFail();

            if ($orden->estado === EstadoOrden::Rechazada) {
                return $orden;
            }
            $this->sePuedeRechazar($orden, $actor);

            $archivoId = $foto === null ? null : $this->fotos->guardar($foto, 'foto_rechazo', 'orden_desarme', $orden->uuid, $actor->userId());
            $this->historia->pasar($orden, EstadoOrden::Rechazada, $actor->userId(), [
                'rechazada_at' => CarbonImmutable::now(),
                'asignada_a' => $orden->asignada_a ?? $actor->userId(),
            ], $motivo->etiqueta());

            RechazoOrden::query()->create([
                'orden_id' => $orden->id,
                'motivo' => $motivo,
                'comentario' => $comentario,
                'archivo_id' => $archivoId,
                'corrige_stock' => $motivo->corrigeElStock(),
                'autorizacion_uuid' => $motivo->corrigeElStock() ? $this->pedirAjuste($orden, $motivo, $comentario, $actor) : null,
                'created_at' => CarbonImmutable::now(),
                'created_by' => $actor->userId(),
            ]);

            event(new OrdenRechazada($orden->id, $orden->uuid, $orden->caso_id, $orden->pieza_id, $orden->ubicacion_id, $actor->userId()));

            return $orden->refresh();
        });
    }

    private function sePuedeRechazar(OrdenDesarme $orden, Actor $actor): void
    {
        $tomarPrimero = $this->parametros->booleano(OrdenesParametro::RechazoRequiereTomar);

        match (true) {
            ! $orden->estado->abierta() => throw new ReglaDeNegocioException('orden_cerrada', 'Esa orden ya está cerrada.'),
            $orden->estado === EstadoOrden::EsperandoAutorizacion => throw new ReglaDeNegocioException('orden_esperando_autorizacion', 'Esa orden espera la autorización del supervisor.'),
            $orden->estado === EstadoOrden::EnDesarme && $orden->asignada_a !== $actor->userId() => throw new ReglaDeNegocioException('orden_de_otro', 'Esa orden la está haciendo otra persona.'),
            $orden->estado !== EstadoOrden::EnDesarme && $tomarPrimero => throw new ReglaDeNegocioException('orden_sin_tomar', 'Primero tomá la orden y fijate en el vehículo: el rechazo va con la razón.'),
            default => null,
        };
    }

    private function pedirAjuste(OrdenDesarme $orden, MotivoRechazo $motivo, ?string $comentario, Actor $actor): ?string
    {
        $texto = $motivo->etiqueta().($comentario === null ? '' : ": {$comentario}");

        return $this->autorizaciones->solicitar(new SolicitudDeAutorizacion(
            tipo: self::TIPO_AJUSTE,
            sujeto: new SujetoDeAutorizacion('pieza', $orden->pieza_id, $this->piezas->porIds([$orden->pieza_id])[$orden->pieza_id]->uuid),
            resumen: 'Sacar del stock una pieza que no se pudo desarmar',
            motivo: mb_substr($texto, 0, SolicitudDeAutorizacion::TEXTO_MAX),
            actor: $actor,
            datos: ['orden_uuid' => $orden->uuid],
        ))->autorizacionUuid;
    }
}
