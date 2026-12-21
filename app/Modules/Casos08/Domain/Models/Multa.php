<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\ACargoDe;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Una multa con su comprobante (§6.11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property Carbon $fecha
 * @property int $importe
 * @property int $archivo_id
 * @property ACargoDe $a_cargo_de
 * @property-read Archivo $archivo
 */
final class Multa extends Model
{
    use HasUuids;

    protected $table = 'multas';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'importe' => 'integer',
            'a_cargo_de' => ACargoDe::class,
        ];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_id');
    }
}
