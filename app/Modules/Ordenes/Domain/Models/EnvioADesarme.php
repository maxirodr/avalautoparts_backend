<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Models;

use App\Modules\Ordenes\Domain\Enums\EstadoEnvioADesarme;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * La decisión de logística de mandar un vehículo —o una parte del partido— al desarme de interior (§6.1, D-305), con
 * quién la tomó y cuándo. Mientras espera, sostiene el pedido a las grúas.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int|null $estructura_id
 * @property EstadoEnvioADesarme $estado
 * @property int $origen_ubicacion_id
 * @property int|null $destino_ubicacion_id
 * @property string|null $nota
 * @property int $created_by
 * @property CarbonImmutable|null $cerrado_at
 * @property int|null $cerrado_por
 * @property CarbonImmutable $created_at
 */
final class EnvioADesarme extends Model
{
    use HasUuids;

    protected $table = 'envios_a_desarme';

    protected $guarded = ['id', 'abierto_clave'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'estado' => EstadoEnvioADesarme::class,
            'cerrado_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
