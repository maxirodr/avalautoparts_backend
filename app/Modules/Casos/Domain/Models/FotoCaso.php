<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Modules\Casos\Domain\Enums\OrigenFoto;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Una foto del vehículo en 3×2 (§6.1). La original se guarda un tiempo para volver a encuadrarla (DM-19).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int $archivo_id
 * @property int|null $archivo_original_id
 * @property OrigenFoto $origen
 * @property int $orden
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property-read Archivo $archivo
 * @property-read Archivo|null $archivoOriginal
 */
final class FotoCaso extends Model
{
    use HasUuids;

    protected $table = 'fotos_caso';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['origen' => OrigenFoto::class, 'orden' => 'integer'];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivoOriginal(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_original_id');
    }
}
