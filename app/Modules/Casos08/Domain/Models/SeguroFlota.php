<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lo que se va pagando del seguro de un vehículo de flota (§6.11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $tenencia_08_id
 * @property string $poliza
 * @property Carbon|null $vence_el
 * @property int $importe_cuota
 * @property int $archivo_id
 * @property-read Archivo $archivo
 */
final class SeguroFlota extends Model
{
    use HasUuids;

    protected $table = 'seguros_flota';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'vence_el' => 'date',
            'importe_cuota' => 'integer',
        ];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_id');
    }
}
