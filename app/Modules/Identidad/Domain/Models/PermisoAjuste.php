<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Models;

use App\Modules\Identidad\Domain\Enums\EfectoAjuste;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ajuste por persona (§5.2). "Quita" se aplica último y gana sobre cualquier rol (ADR-004 §3).
 *
 * @property int $user_id
 * @property int $permiso_id
 * @property EfectoAjuste $efecto
 * @property string $motivo
 * @property int $otorgado_por
 * @property-read Permiso $permiso
 */
final class PermisoAjuste extends Model
{
    public const null UPDATED_AT = null;

    public $incrementing = false;

    protected $table = 'user_permiso_ajuste';

    protected $primaryKey = 'user_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['efecto' => EfectoAjuste::class];
    }

    /** @return BelongsTo<Permiso, $this> */
    public function permiso(): BelongsTo
    {
        return $this->belongsTo(Permiso::class);
    }
}
