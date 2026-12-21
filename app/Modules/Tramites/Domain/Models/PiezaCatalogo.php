<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Database\Factories\PiezaCatalogoFactory;
use App\Modules\Tramites\Domain\Enums\ClasePiezaCatalogo;
use App\Modules\Tramites\Domain\Enums\OrigenPiezaCatalogo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una pieza del catálogo oficial del ente (o propia). `activo` = si Aval la pide hoy.
 * Nunca se borra: la FK de las piezas de stock lo impide.
 *
 * @property int $id
 * @property string $uuid
 * @property string|null $codigo_oficial
 * @property string $descripcion
 * @property ClasePiezaCatalogo|null $clase
 * @property bool $aplica_auto
 * @property bool $aplica_camioneta
 * @property bool $aplica_camion
 * @property bool $requiere_ingeniero
 * @property bool $tiene_numero_grabado
 * @property string|null $condicion_entrega
 * @property OrigenPiezaCatalogo $origen
 * @property bool $stockeable_no_recuperable
 * @property string|null $estructura_sugerida
 * @property bool $activo
 * @property string|null $rubro
 */
final class PiezaCatalogo extends Model
{
    /** @use HasFactory<PiezaCatalogoFactory> */
    use HasFactory;

    use HasUuids;

    protected $table = 'piezas_catalogo';

    /** @var list<string> */
    protected $fillable = [
        'codigo_oficial', 'descripcion', 'clase', 'aplica_auto', 'aplica_camioneta', 'aplica_camion',
        'requiere_ingeniero', 'tiene_numero_grabado', 'condicion_entrega', 'origen',
        'stockeable_no_recuperable', 'estructura_sugerida', 'activo', 'rubro',
    ];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<PiezaCatalogoAlias, $this> */
    public function alias(): HasMany
    {
        return $this->hasMany(PiezaCatalogoAlias::class);
    }

    /** De qué lugar de la ficha sale su número grabado: del chasis o, si no, del motor (§6.3). */
    public function esDelChasis(): bool
    {
        return str_contains(mb_strtoupper($this->descripcion), 'CHASIS');
    }

    protected static function newFactory(): PiezaCatalogoFactory
    {
        return PiezaCatalogoFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'clase' => ClasePiezaCatalogo::class,
            'origen' => OrigenPiezaCatalogo::class,
            'aplica_auto' => 'boolean',
            'aplica_camioneta' => 'boolean',
            'aplica_camion' => 'boolean',
            'requiere_ingeniero' => 'boolean',
            'tiene_numero_grabado' => 'boolean',
            'stockeable_no_recuperable' => 'boolean',
            'activo' => 'boolean',
        ];
    }
}
