<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\TipoCompra;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * La factura o la autofactura con la que entra el vehículo (§6.11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property TipoCompra $tipo
 * @property string $numero
 * @property Carbon $fecha
 * @property int $archivo_id
 * @property-read Archivo $archivo
 */
final class ComprobanteCompra08 extends Model
{
    use HasUuids;

    protected $table = 'comprobantes_compra_08';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoCompra::class,
            'fecha' => 'date',
        ];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_id');
    }
}
