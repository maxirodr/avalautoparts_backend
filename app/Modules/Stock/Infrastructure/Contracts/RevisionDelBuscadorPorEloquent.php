<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Contracts;

use App\Modules\Stock\Application\Actions\ConfirmarPiezasAction;
use App\Modules\Stock\Application\Data\RevisionDePieza;
use App\Modules\Stock\Contracts\PiezasRevisadas;
use App\Modules\Stock\Contracts\RevisionDelBuscador;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Support\Facades\DB;

final readonly class RevisionDelBuscadorPorEloquent implements RevisionDelBuscador
{
    /** Para la historia de la pieza: de dónde salió la confirmación. */
    public const string REFERENCIA = 'planilla_buscador';

    public function __construct(private ConfirmarPiezasAction $confirmar) {}

    public function anotar(int $casoId, int $piezaCatalogoId, ?int $cuantasEstan, ?string $estadoConservacion, ?string $observacion, ?int $actorId, string $referencia): PiezasRevisadas
    {
        $estado = $estadoConservacion === null ? null : (EstadoConservacion::tryFrom($estadoConservacion)
            ?? throw new ReglaDeNegocioException('conservacion_desconocida', 'El estado de conservación no es uno de los que usa el sistema.'));

        return DB::transaction(function () use ($casoId, $piezaCatalogoId, $cuantasEstan, $estado, $observacion, $actorId, $referencia): PiezasRevisadas {
            // Primero las que ya se confirmaron y al final las que ya se descartaron: así el renglón nunca pide pisar
            // lo que otra persona vio, y repetirlo encuentra las piezas en el mismo orden.
            $puestas = Pieza::query()
                ->where(['caso_id' => $casoId, 'pieza_catalogo_id' => $piezaCatalogoId, 'situacion' => SituacionPieza::Puesta])
                ->orderByRaw('FIELD(confirmacion, ?, ?, ?)', [ConfirmacionPieza::Confirmada->value, ConfirmacionPieza::Sugerida->value, ConfirmacionPieza::Descartada->value])
                ->orderBy('id')->lockForUpdate()->get();
            if ($puestas->isEmpty()) {
                throw new ReglaDeNegocioException('pieza_no_cargada', 'Ese vehículo no tiene esa pieza cargada como puesta: si está, se da de alta desde el depósito.');
            }

            $estan = $cuantasEstan ?? $puestas->count();
            $revisiones = [];
            $conteo = [ConfirmacionPieza::Confirmada->value => 0, ConfirmacionPieza::Descartada->value => 0];
            $sinCambio = 0;
            $yaRevisadas = 0;
            foreach ($puestas->values() as $i => $pieza) {
                $resultado = $i < $estan ? ConfirmacionPieza::Confirmada : ConfirmacionPieza::Descartada;
                if ($pieza->confirmacion === $resultado) {
                    $sinCambio++;
                } elseif ($pieza->confirmacion !== ConfirmacionPieza::Sugerida) {
                    $yaRevisadas++;
                } else {
                    $revisiones[] = new RevisionDePieza($pieza->uuid, $resultado, $resultado === ConfirmacionPieza::Confirmada ? $estado : null, $observacion);
                    $conteo[$resultado->value]++;
                }
            }
            $this->confirmar->execute($casoId, $revisiones, $actorId, self::REFERENCIA, $referencia);

            return new PiezasRevisadas(
                piezaId: $puestas->first()->id,
                confirmadas: $conteo[ConfirmacionPieza::Confirmada->value],
                descartadas: $conteo[ConfirmacionPieza::Descartada->value],
                sinCambio: $sinCambio,
                yaRevisadas: $yaRevisadas,
                sinCargar: max($estan - $puestas->count(), 0),
            );
        }, attempts: 3);
    }
}
