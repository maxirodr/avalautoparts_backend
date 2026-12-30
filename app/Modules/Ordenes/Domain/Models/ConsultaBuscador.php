<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Models;

use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * La consulta al buscador (§6.5, C.5): el ida y vuelta del desarme fino, que antes iba por WhatsApp, registrado.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int $pieza_catalogo_id
 * @property int|null $pieza_id
 * @property int $vendedor_id
 * @property int $ubicacion_id
 * @property int|null $buscador_id
 * @property EstadoConsulta $estado
 * @property CarbonImmutable|null $respondida_at
 * @property CarbonImmutable|null $cerrada_at
 * @property int|null $orden_id
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, MensajeConsulta> $mensajes
 */
final class ConsultaBuscador extends Model
{
    use HasUuids;

    protected $table = 'consultas_buscador';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return HasMany<MensajeConsulta, $this> */
    public function mensajes(): HasMany
    {
        return $this->hasMany(MensajeConsulta::class, 'consulta_id')->orderBy('created_at')->orderBy('id');
    }

    /** Minutos desde la pregunta hasta la primera respuesta del buscador (C.5 «respondida en 26 min»). */
    public function minutosDeRespuesta(): ?int
    {
        return $this->respondida_at === null ? null : (int) $this->created_at->diffInMinutes($this->respondida_at);
    }

    protected function casts(): array
    {
        return [
            'estado' => EstadoConsulta::class,
            'respondida_at' => 'immutable_datetime',
            'cerrada_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
