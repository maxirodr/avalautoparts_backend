<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\ObleaEstado;
use App\Modules\Tramites\Domain\Enums\OrigenOblea;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una oblea, un número único del ente (§6.3). Es de una sola pieza para siempre: no hay caso de uso que la cambie, y
 * la base lo impide (triggers `trg_obleas_bu` y `trg_obleas_bd`). El estado lo cambia solo `MovimientosDeObleas`.
 *
 * @property int $id
 * @property string $uuid
 * @property string $numero con sus ceros, para mostrar e imprimir
 * @property-read string $numero_sin_ceros la identidad (columna generada)
 * @property string $numero_leido
 * @property string|null $codigo_escaneado
 * @property string $formato
 * @property TipoOblea $tipo
 * @property OrigenOblea $origen
 * @property ObleaEstado $estado
 * @property int|null $compra_obleas_id
 * @property int|null $tramite_id
 * @property int|null $pieza_id
 * @property int|null $reemplazada_por_id
 * @property-read int|null $pieza_vigente_id
 * @property CarbonImmutable|null $asignada_at
 * @property int|null $asignada_por
 * @property CarbonImmutable|null $pegada_at
 * @property CarbonImmutable|null $perdida_at
 * @property string|null $baja_motivo
 * @property int|null $denuncia_archivo_id
 * @property CarbonImmutable $created_at
 */
final class Oblea extends Model
{
    use HasUuids;

    protected $table = 'obleas';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<ObleaHistorial, $this> */
    public function historial(): HasMany
    {
        return $this->hasMany(ObleaHistorial::class);
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoOblea::class,
            'origen' => OrigenOblea::class,
            'estado' => ObleaEstado::class,
            'asignada_at' => 'immutable_datetime',
            'pegada_at' => 'immutable_datetime',
            'perdida_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
