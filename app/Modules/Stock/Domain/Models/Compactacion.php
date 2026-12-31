<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Modules\Stock\Domain\Enums\EstadoCompactacion;
use App\Modules\Stock\Domain\Enums\ViaCompactacion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La marca «listo para compactar» de un vehículo o de una parte del vehículo partido (§6.4), con lo que el sistema
 * controló al marcarlo. No libera el lugar: eso pasa cuando se registra que se lo llevaron.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int|null $estructura_id
 * @property EstadoCompactacion $estado
 * @property ViaCompactacion $via
 * @property string|null $motivo
 * @property bool $confirmada
 * @property bool $dado_de_baja
 * @property bool $tramite_finalizado
 * @property int $piezas_puestas
 * @property int $piezas_comprometidas
 * @property int $ordenes_abiertas
 * @property int|null $autorizacion_id
 * @property string|null $autorizacion_uuid
 * @property string|null $motivo_no_autorizada
 * @property CarbonImmutable|null $marcada_at
 * @property int|null $marcada_por
 * @property CarbonImmutable|null $retirado_at
 * @property int|null $retirado_por
 * @property CarbonImmutable $created_at
 * @property int $created_by
 * @property-read EstructuraVehiculo|null $estructura
 */
final class Compactacion extends Model
{
    use HasUuids;

    protected $table = 'compactaciones';

    protected $guarded = ['id', 'vigente_clave'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<EstructuraVehiculo, $this> */
    public function estructura(): BelongsTo
    {
        return $this->belongsTo(EstructuraVehiculo::class, 'estructura_id');
    }

    protected function casts(): array
    {
        return [
            'estado' => EstadoCompactacion::class,
            'via' => ViaCompactacion::class,
            'confirmada' => 'boolean',
            'dado_de_baja' => 'boolean',
            'tramite_finalizado' => 'boolean',
            'marcada_at' => 'immutable_datetime',
            'retirado_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
