<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Models;

use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * La exención de patentes del ente provincial, un trámite por vehículo (§6.11).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property EstadoExencion $estado
 * @property string|null $numero_tramite
 * @property Carbon|null $fecha_estimada_respuesta
 * @property string|null $expediente
 * @property int|null $avisa_hasta_centesimas
 * @property int $suma_centesimas
 * @property bool|null $cierra
 * @property-read Collection<int, PasoExencion> $pasos
 * @property-read Collection<int, CuotaExenta> $cuotas
 */
final class ExencionPatente extends Model
{
    use HasUuids;

    protected $table = 'exenciones_patentes';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'estado' => EstadoExencion::class,
            'fecha_estimada_respuesta' => 'date',
            'avisa_hasta_centesimas' => 'integer',
            'suma_centesimas' => 'integer',
            'cierra' => 'boolean',
        ];
    }

    /** @return HasMany<PasoExencion, $this> */
    public function pasos(): HasMany
    {
        return $this->hasMany(PasoExencion::class, 'exencion_id')->orderBy('id');
    }

    /** @return HasMany<CuotaExenta, $this> */
    public function cuotas(): HasMany
    {
        return $this->hasMany(CuotaExenta::class, 'exencion_id')->orderBy('id');
    }
}
