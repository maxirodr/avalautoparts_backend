<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Models;

use App\Modules\Importacion\Domain\Enums\EstadoFila;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $importacion_id
 * @property int $numero_fila
 * @property array<string, string> $datos
 * @property array<string, scalar|list<string>|null>|null $normalizados
 * @property EstadoFila $estado
 * @property list<array{codigo: string, detalle: string}>|null $errores
 * @property list<array{codigo: string, detalle: string}>|null $avisos
 * @property string|null $entidad
 * @property int|null $entidad_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
final class ImportacionFila extends Model
{
    protected $table = 'importaciones_filas';

    protected $guarded = ['id'];

    /** @return BelongsTo<Importacion, $this> */
    public function importacion(): BelongsTo
    {
        return $this->belongsTo(Importacion::class);
    }

    protected function casts(): array
    {
        return [
            'numero_fila' => 'integer',
            'datos' => 'array',
            'normalizados' => 'array',
            'estado' => EstadoFila::class,
            'errores' => 'array',
            'avisos' => 'array',
            'entidad_id' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
