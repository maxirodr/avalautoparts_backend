<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\HitoCaso;
use App\Modules\Casos\Events\HitoRegistrado;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Registra un movimiento del caso dentro de la transacción de quien llama y actualiza el último movimiento que
 * muestra la bandeja (§6.1). Lo usan la ficha, los traslados, los pagos y la anulación.
 */
final readonly class HitosDelCaso
{
    public function __construct(private Dispatcher $eventos) {}

    public function registrar(Caso $caso, TipoHito $tipo, ?CarbonImmutable $ocurridoAt, ?string $comentario, ?int $actorId, ?int $archivoId = null, bool $avisar = true): HitoCaso
    {
        if (! $caso->estado->esDeTrabajo() && $tipo !== TipoHito::Anulacion) {
            throw new ReglaDeNegocioException('caso_cerrado', 'El caso ya no está en curso: no se le registran movimientos.');
        }

        // Se guarda en UTC, venga con la zona que venga.
        $cuando = ($ocurridoAt ?? CarbonImmutable::now())->utc();

        $hito = HitoCaso::query()->create([
            'caso_id' => $caso->id,
            'tipo' => $tipo,
            'ocurrido_at' => $cuando,
            'comentario' => $comentario,
            'archivo_id' => $archivoId,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        if ($caso->ultimo_hito_at === null || $cuando->greaterThanOrEqualTo($caso->ultimo_hito_at)) {
            $caso->ultimo_hito = $tipo->value;
            $caso->ultimo_hito_at = $hito->ocurrido_at;
            $caso->save();
        }

        $this->eventos->dispatch(new HitoRegistrado($caso->id, $caso->uuid, $hito->uuid, $tipo->value, $actorId, $avisar));

        return $hito;
    }
}
