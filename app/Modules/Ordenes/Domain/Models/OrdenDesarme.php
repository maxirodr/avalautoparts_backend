<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Models;

use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Enums\PrioridadOrden;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * La orden de desarme (§6.5): del vendedor al predio, encaminada sola por dónde está el vehículo y qué pieza es.
 *
 * @property int $id
 * @property string $uuid
 * @property int $pieza_id
 * @property int $caso_id
 * @property int|null $estructura_id
 * @property int $pieza_catalogo_id
 * @property int $vendedor_id
 * @property int|null $consulta_id
 * @property AreaDesarme $area
 * @property int $ubicacion_id
 * @property int|null $sucursal_retiro_id
 * @property string|null $cliente_nombre
 * @property int|null $dirigida_a
 * @property int|null $asignada_a
 * @property EstadoOrden $estado
 * @property PrioridadOrden $prioridad
 * @property int|null $autorizacion_prioridad_id
 * @property int|null $autorizacion_tramite_id
 * @property bool $seniada
 * @property string|null $nota
 * @property bool $aviso_stock_omitido
 * @property CarbonImmutable $pedida_at
 * @property CarbonImmutable|null $en_desarme_at
 * @property CarbonImmutable|null $lista_at
 * @property CarbonImmutable|null $llego_a_sucursal_at
 * @property CarbonImmutable|null $rechazada_at
 * @property CarbonImmutable|null $demora_avisada_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read RechazoOrden|null $rechazo
 */
final class OrdenDesarme extends Model
{
    use HasUuids;

    protected $table = 'ordenes_desarme';

    protected $guarded = ['id', 'abierta_clave'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<OrdenHistorial, $this> */
    public function historial(): HasMany
    {
        return $this->hasMany(OrdenHistorial::class, 'orden_id');
    }

    /** @return HasOne<RechazoOrden, $this> */
    public function rechazo(): HasOne
    {
        return $this->hasOne(RechazoOrden::class, 'orden_id');
    }

    protected function casts(): array
    {
        return [
            'area' => AreaDesarme::class,
            'estado' => EstadoOrden::class,
            'prioridad' => PrioridadOrden::class,
            'seniada' => 'boolean',
            'aviso_stock_omitido' => 'boolean',
            'pedida_at' => 'immutable_datetime',
            'en_desarme_at' => 'immutable_datetime',
            'lista_at' => 'immutable_datetime',
            'llego_a_sucursal_at' => 'immutable_datetime',
            'rechazada_at' => 'immutable_datetime',
            'demora_avisada_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
