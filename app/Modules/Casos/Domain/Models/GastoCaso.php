<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Modules\Casos\Domain\Enums\TipoGasto;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un gasto del vehículo (§6.1). Lo que cuesta cada tramo de un traslado ya está en el traslado: no se repite acá.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property TipoGasto $tipo
 * @property string $concepto
 * @property int $importe
 * @property string $moneda
 * @property Carbon $fecha
 * @property int|null $archivo_id
 * @property-read Archivo|null $archivo
 */
final class GastoCaso extends Model
{
    use HasUuids;

    protected $table = 'gastos_caso';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['tipo' => TipoGasto::class, 'importe' => 'integer', 'fecha' => 'date'];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }
}
