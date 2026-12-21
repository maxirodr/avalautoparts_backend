<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Events\CasoRegistrado;
use App\Shared\Borradores\Borrador;
use App\Shared\Secuencias\Secuencias;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Carbon;

/**
 * El RP (§6.1, invariante 1): sale de la secuencia `rp` dentro de la transacción del alta, con `FOR UPDATE`. El
 * borrador del alta no lo consume: se muestra el propuesto y se fija al confirmar (DM-04).
 */
final readonly class RpDelCaso
{
    public const string SECUENCIA = 'rp';

    public const string BORRADOR_ALTA = 'alta_caso';

    public function __construct(
        private Secuencias $secuencias,
        private Dispatcher $eventos,
    ) {}

    public function siguiente(): int
    {
        return $this->secuencias->siguiente(self::SECUENCIA);
    }

    public function propuesto(): int
    {
        return $this->secuencias->proximo(self::SECUENCIA);
    }

    public static function hoy(): Carbon
    {
        return Carbon::parse(now('America/Argentina/Buenos_Aires')->toDateString());
    }

    /** Cierra el alta: borra el borrador de quien la cargó y publica `CasoRegistrado` (sync, en la transacción). */
    public function registrado(Caso $caso, FichaCasoData $data, ?int $actorId): void
    {
        if ($data->borradorClave !== null && $actorId !== null) {
            Borrador::query()->where(['user_id' => $actorId, 'tipo' => self::BORRADOR_ALTA, 'clave' => $data->borradorClave])->delete();
        }

        $this->eventos->dispatch(new CasoRegistrado(
            casoId: $caso->id,
            casoUuid: $caso->uuid,
            rp: (int) $caso->rp,
            tipoCaso: $data->tipoCaso->value,
            variante08: $data->variante08?->value,
            companiaId: $caso->compania_id,
            piezasPedidas: $data->piezasPedidas,
            actorId: $actorId,
        ));
    }
}
