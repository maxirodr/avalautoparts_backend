<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Id del sistema actual → id nuevo (re-ejecución segura de la migración).
 *
 * @property int $id
 * @property string $sistema
 * @property string $entidad_origen
 * @property string $id_origen
 * @property string $entidad_destino
 * @property int $id_destino
 * @property int $importacion_id
 * @property CarbonImmutable|null $created_at
 */
final class MapeoLegado extends Model
{
    public const string SISTEMA_ACTUAL = 'cero4d';

    public const null UPDATED_AT = null;

    protected $table = 'mapeo_legado';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'id_destino' => 'integer',
            'importacion_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
