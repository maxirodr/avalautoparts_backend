<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\TipoTenencia;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * El vehículo a nombre de Aval en estadía o en flota (§6.11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property TipoTenencia $tipo
 * @property Carbon $desde
 * @property int $desde_archivo_id
 * @property Carbon|null $hasta
 * @property int|null $hasta_archivo_id
 * @property-read Collection<int, SeguroFlota> $seguros
 */
final class Tenencia08 extends Model
{
    use HasUuids;

    protected $table = 'tenencias_08';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'tipo' => TipoTenencia::class,
            'desde' => 'date',
            'hasta' => 'date',
        ];
    }

    /** @return HasMany<SeguroFlota, $this> */
    public function seguros(): HasMany
    {
        return $this->hasMany(SeguroFlota::class, 'tenencia_08_id')->orderBy('id');
    }
}
