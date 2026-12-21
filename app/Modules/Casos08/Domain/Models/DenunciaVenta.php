<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * La denuncia de venta con su comprobante (§6.11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property Carbon $fecha
 * @property int $archivo_id
 * @property-read Archivo $archivo
 */
final class DenunciaVenta extends Model
{
    use HasUuids;

    protected $table = 'denuncias_venta';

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
        ];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_id');
    }
}
