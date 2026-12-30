<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Tramites\Application\Services\CambioDeEstadoTramite;
use App\Modules\Tramites\Application\Services\FinDelTramite;
use App\Modules\Tramites\Contracts\RegistroTramitesMigrados;
use App\Modules\Tramites\Domain\Enums\CircuitoBaja;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * El trámite de un caso que llega del sistema anterior a mitad de camino (modelo de datos §16.1): nace en el estado
 * en que estaba, sin lista de piezas (no se migra) y sin avisar a nadie. No publica `TramiteEnviado` ni
 * `TramiteFinalizado`: lo que ya pasó no vuelve a anotar hitos, habilitar piezas ni responder pedidos.
 */
final readonly class RegistroTramitesMigradosPorEloquent implements RegistroTramitesMigrados
{
    public const string MOTIVO = 'Migrado del sistema anterior';

    public function __construct(
        private CambioDeEstadoTramite $estados,
        private FinDelTramite $fin,
    ) {}

    public function registrar(int $casoId, string $tipoCaso, string $estado, ?string $desde, ?int $actorId): ?int
    {
        $paso = match ($estado) {
            self::ARMANDO => TramiteEstado::Armando,
            self::ENVIADO => TramiteEstado::Enviado,
            self::FINALIZADO => TramiteEstado::Finalizado,
            default => throw new InvalidArgumentException("Estado de trámite migrado desconocido: {$estado}."),
        };
        $dia = $desde === null ? null : self::dia($desde);

        // El mismo criterio que el alta (OpenTramiteAction): solo el 04D y el IPV llevan trámite.
        $circuito = CircuitoBaja::delTipoDeCaso($tipoCaso);
        if ($circuito === null) {
            return null;
        }

        return DB::transaction(function () use ($casoId, $circuito, $paso, $dia, $actorId): int {
            $existente = Tramite::query()->where('caso_id', $casoId)->lockForUpdate()->first();
            if ($existente !== null) {
                return $existente->id;
            }

            $desdeAt = $dia?->utc() ?? CarbonImmutable::now();
            $tramite = Tramite::query()->create([
                'caso_id' => $casoId,
                'circuito' => $circuito,
                'estado' => $paso,
                'estado_desde_at' => $desdeAt,
                'enviado_at' => $paso === TramiteEstado::Enviado ? $desdeAt : null,
                'finalizado_at' => $paso === TramiteEstado::Finalizado ? $desdeAt : null,
                ...($paso === TramiteEstado::Finalizado && $dia !== null ? $this->fin->columnas($dia) : []),
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ])->refresh();
            $this->estados->nacio($tramite, $actorId, self::MOTIVO);

            return $tramite->id;
        });
    }

    /** AAAA-MM-DD, el día en Argentina. */
    private static function dia(string $desde): CarbonImmutable
    {
        $dia = CarbonImmutable::createFromFormat('!Y-m-d', $desde, CalendarioHabil::ZONA_HORARIA);
        if ($dia === null || $dia->format('Y-m-d') !== $desde) {
            throw new InvalidArgumentException("Fecha de trámite migrado inválida: {$desde}; se espera AAAA-MM-DD.");
        }

        return $dia;
    }
}
