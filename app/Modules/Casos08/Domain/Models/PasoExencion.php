<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un paso de la exención con su fecha y el correo del ente (§6.11).
 *
 * @property int $id
 * @property int $exencion_id
 * @property EstadoExencion $paso
 * @property Carbon $fecha
 * @property int $archivo_id
 * @property-read Archivo $archivo
 */
final class PasoExencion extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'exenciones_pasos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'paso' => EstadoExencion::class,
            'fecha' => 'date',
        ];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_id');
    }
}
