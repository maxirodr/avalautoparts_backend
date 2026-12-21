<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain\Models;

use App\Models\User;
use App\Modules\Identidad\Contracts\EstadoAutorizacion;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property string $tipo
 * @property EstadoAutorizacion $estado
 * @property string $sujeto_tipo
 * @property int $sujeto_id
 * @property string $sujeto_uuid
 * @property string $resumen
 * @property int $solicitada_por
 * @property string $motivo_solicitud
 * @property array<string, mixed> $datos
 * @property int|null $resuelta_por
 * @property Carbon|null $resuelta_at
 * @property Carbon|null $consumida_at
 * @property string|null $motivo_resolucion
 * @property Carbon $created_at
 * @property-read User $solicitante
 * @property-read User|null $superior
 */
final class Autorizacion extends Model
{
    use HasUuids;

    protected $table = 'autorizaciones';

    protected $guarded = ['id', 'pendiente_clave'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'estado' => EstadoAutorizacion::class,
            'datos' => 'array',
            'resuelta_at' => 'datetime',
            'consumida_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitada_por');
    }

    /** @return BelongsTo<User, $this> */
    public function superior(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelta_por');
    }
}
