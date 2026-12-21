<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Una transferencia con su título (§6.11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property TipoTransferencia $tipo
 * @property Carbon $fecha
 * @property string|null $cliente_nombre
 * @property int $archivo_id
 * @property-read Archivo $archivo
 */
final class Transferencia08 extends Model
{
    use HasUuids;

    protected $table = 'transferencias_08';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoTransferencia::class,
            'fecha' => 'date',
        ];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_id');
    }
}
