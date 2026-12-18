<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Models;

use App\Shared\Permisos\TipoPermiso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un casillero de la matriz. Se siembra desde los enums de cada módulo; nunca se borra uno asignado.
 *
 * @property int $id
 * @property string $clave
 * @property int $area_id
 * @property TipoPermiso $tipo
 * @property bool $protegido
 * @property bool $obsoleto
 * @property string $descripcion
 * @property-read Area $area
 */
final class Permiso extends Model
{
    protected $table = 'permisos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tipo' => TipoPermiso::class, 'protegido' => 'boolean', 'obsoleto' => 'boolean'];
    }

    /** @return BelongsTo<Area, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** Los de administración de personas y permisos: el colaborador externo nunca los tiene (ADR-004 §3). */
    public function esDeAdministracion(): bool
    {
        return str_starts_with($this->clave, 'identidad.');
    }
}
