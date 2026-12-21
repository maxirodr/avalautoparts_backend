<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\MomentoImpositivo;
use App\Modules\Casos08\Domain\Enums\TipoImpositivo;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Baja, alta o cambio en el ente impositivo (§6.11). Sin fecha, está pendiente.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property MomentoImpositivo $momento
 * @property TipoImpositivo $tipo
 * @property string|null $ente
 * @property string|null $radicacion_anterior
 * @property string|null $radicacion_nueva
 * @property Carbon|null $fecha
 * @property int|null $archivo_id
 * @property-read Archivo|null $archivo
 */
final class TramiteImpositivo extends Model
{
    use HasUuids;

    protected $table = 'tramites_impositivos';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'momento' => MomentoImpositivo::class,
            'tipo' => TipoImpositivo::class,
            'fecha' => 'date',
        ];
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class, 'archivo_id');
    }
}
