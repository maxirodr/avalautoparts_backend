<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\ACargoDe;
use App\Modules\Casos08\Domain\Enums\EntePatente;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Una cuota de patente. La da por pagada su comprobante de pago (§6.11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property EntePatente $ente
 * @property string $periodo
 * @property int $importe
 * @property Carbon $vence_el
 * @property Carbon|null $pagada_at
 * @property int|null $archivo_pago_id
 * @property ACargoDe $a_cargo_de
 * @property-read Archivo|null $archivoPago
 */
final class CuotaPatente extends Model
{
    use HasUuids;

    protected $table = 'cuotas_patente';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'ente' => EntePatente::class,
            'importe' => 'integer',
            'vence_el' => 'date',
            'pagada_at' => 'date',
            'a_cargo_de' => ACargoDe::class,
        ];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivoPago(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_pago_id');
    }
}
