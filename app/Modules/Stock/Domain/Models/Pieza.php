<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Enums\EstadoComercialPieza;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Enums\HabilitacionPieza;
use App\Modules\Stock\Domain\Enums\OrigenPieza;
use App\Modules\Stock\Domain\Enums\SituacionPieza;
use App\Modules\Stock\Domain\Exceptions\PiezaInmutableException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una pieza concreta de un vehículo concreto (§6.2, §6.4). Dos poblaciones: con documentación (su oblea, o el
 * documento propio del motor del 04CAM) y sin documentación, identificada por el RP del vehículo del que salió.
 * El caso y el RP son una copia inmutable (invariante 3). La única sin caso es la migrada con código interno (DM-06).
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $caso_id
 * @property int|null $rp
 * @property int $pieza_catalogo_id
 * @property bool $con_documentacion
 * @property int|null $documento_caso_id
 * @property ConfirmacionPieza $confirmacion
 * @property HabilitacionPieza $habilitacion
 * @property SituacionPieza $situacion
 * @property EstadoComercialPieza $estado_comercial
 * @property int|null $estructura_id
 * @property int|null $estanteria_id
 * @property int|null $ubicacion_id
 * @property EstadoConservacion|null $estado_conservacion
 * @property string|null $observacion
 * @property string|null $numero_grabado
 * @property bool $solo_venta_directa
 * @property OrigenPieza $origen
 * @property string|null $codigo_interno_legado
 * @property string|null $codigo_interno_auto_legado
 * @property string|null $recepcion_uuid
 * @property CarbonImmutable|null $confirmada_at
 * @property int|null $confirmada_por
 * @property CarbonImmutable|null $stockeada_at
 * @property int|null $stockeada_por
 * @property CarbonImmutable|null $recibida_at
 * @property int|null $recibida_por
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Estanteria|null $estanteria
 * @property-read EstructuraVehiculo|null $estructura
 * @property-read Collection<int, PiezaHistorial> $historial
 */
final class Pieza extends Model
{
    use HasUuids;

    protected $table = 'piezas';

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        self::updating(function (Pieza $pieza): void {
            foreach (['caso_id', 'rp'] as $copia) {
                if ($pieza->isDirty($copia) && $pieza->getOriginal($copia) !== null) {
                    throw new PiezaInmutableException("La pieza {$pieza->uuid} no puede cambiar de vehículo.");
                }
            }
        });
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Estanteria, $this> */
    public function estanteria(): BelongsTo
    {
        return $this->belongsTo(Estanteria::class);
    }

    /**
     * La parte del vehículo partido donde sigue puesta (§6.4). NULL = suelta o en el vehículo entero.
     *
     * @return BelongsTo<EstructuraVehiculo, $this>
     */
    public function estructura(): BelongsTo
    {
        return $this->belongsTo(EstructuraVehiculo::class, 'estructura_id');
    }

    /** @return HasMany<FotoPieza, $this> */
    public function fotos(): HasMany
    {
        return $this->hasMany(FotoPieza::class)->orderBy('orden');
    }

    /** @return HasMany<PiezaHistorial, $this> */
    public function historial(): HasMany
    {
        return $this->hasMany(PiezaHistorial::class);
    }

    /**
     * Cómo se identifica (§6.4): la sin documentación, por el RP de su vehículo; la migrada sin caso,
     * por su código interno. La oblea la aporta Tramites.
     */
    public function identificacionSinOblea(): string
    {
        return $this->rp !== null ? "RP {$this->rp}" : "Código {$this->codigo_interno_legado}";
    }

    protected function casts(): array
    {
        return [
            'con_documentacion' => 'boolean',
            'confirmacion' => ConfirmacionPieza::class,
            'habilitacion' => HabilitacionPieza::class,
            'situacion' => SituacionPieza::class,
            'estado_comercial' => EstadoComercialPieza::class,
            'estado_conservacion' => EstadoConservacion::class,
            'origen' => OrigenPieza::class,
            'solo_venta_directa' => 'boolean',
            'rp' => 'integer',
            'confirmada_at' => 'immutable_datetime',
            'stockeada_at' => 'immutable_datetime',
            'recibida_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
