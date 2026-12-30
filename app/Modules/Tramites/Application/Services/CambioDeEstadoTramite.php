<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Services;

use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramiteEstadoHistorial;
use App\Modules\Tramites\Events\TramiteCambioDePaso;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;

/**
 * Cambia el estado del trámite dentro de la transacción de quien llama (con la fila ya bloqueada): valida la
 * transición y deja el paso en la historia, con quién, cuándo y por qué.
 */
final class CambioDeEstadoTramite
{
    public function aplicar(Tramite $tramite, TramiteEstado $hacia, ?int $actorId, ?string $motivo = null): void
    {
        $desde = $tramite->estado;

        if (! $desde->puedePasarA($hacia)) {
            throw new ReglaDeNegocioException('tramite_transicion_invalida', $this->porQueNo($desde));
        }

        $tramite->forceFill(['estado' => $hacia, 'estado_desde_at' => CarbonImmutable::now(), 'updated_by' => $actorId])->save();
        $this->anotar($tramite, $desde, $hacia, $actorId, $motivo);
        $tramite->refresh();
    }

    public function nacio(Tramite $tramite, ?int $actorId, ?string $motivo = null): void
    {
        $this->anotar($tramite, null, $tramite->estado, $actorId, $motivo);
    }

    private function anotar(Tramite $tramite, ?TramiteEstado $desde, TramiteEstado $hacia, ?int $actorId, ?string $motivo): void
    {
        TramiteEstadoHistorial::query()->create([
            'tramite_id' => $tramite->id,
            'estado_desde' => $desde,
            'estado_hacia' => $hacia,
            'motivo' => $motivo,
            'created_by' => $actorId,
        ]);
        event(new TramiteCambioDePaso($tramite->caso_id));
    }

    private function porQueNo(TramiteEstado $desde): string
    {
        return match ($desde) {
            TramiteEstado::Armando => 'El trámite todavía no se presentó: la lista de piezas está sin cerrar.',
            TramiteEstado::ListaCongelada => 'El trámite todavía no se envió al ente.',
            TramiteEstado::Enviado => 'El trámite ya está en el ente, esperando la aprobación.',
            TramiteEstado::Finalizado => 'El trámite ya está finalizado.',
            TramiteEstado::Rechazado => 'El ente rechazó el trámite: primero hay que rehacerlo.',
        };
    }
}
