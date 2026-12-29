<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Models;

use App\Modules\Importacion\Domain\Enums\EstadoImportacion;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una corrida de importación de un archivo (registro de corridas).
 *
 * @property int $id
 * @property string $uuid
 * @property TipoImportacion $tipo
 * @property int|null $archivo_id
 * @property string $archivo_nombre
 * @property string $archivo_sha256
 * @property string|null $hoja
 * @property int|null $ubicacion_id
 * @property EstadoImportacion $estado
 * @property int $filas_total
 * @property int $filas_ok
 * @property int $filas_error
 * @property int $filas_omitidas
 * @property int $filas_con_aviso
 * @property CarbonImmutable|null $desde
 * @property CarbonImmutable|null $aplicada_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 */
final class Importacion extends Model
{
    use HasUuids;

    protected $table = 'importaciones';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<ImportacionFila, $this> */
    public function filas(): HasMany
    {
        return $this->hasMany(ImportacionFila::class);
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoImportacion::class,
            'estado' => EstadoImportacion::class,
            'filas_total' => 'integer',
            'filas_ok' => 'integer',
            'filas_error' => 'integer',
            'filas_omitidas' => 'integer',
            'filas_con_aviso' => 'integer',
            'desde' => 'immutable_date',
            'aplicada_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
