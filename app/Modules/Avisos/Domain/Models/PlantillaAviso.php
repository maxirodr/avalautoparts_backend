<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Models;

use App\Modules\Avisos\Domain\Enums\Canal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Texto ya armado de un tipo de aviso (§6.1, DN-05). Arrancan con la grilla de mensajes del tracking
 * del sistema actual, migrada; el administrador los edita como las palabras de los estados.
 * `nombre` es el movimiento tal como lo ve el cliente ("Vehículo retirado"); `tipo_aviso` es la clave interna.
 * Una plantilla inactiva no sale.
 *
 * @property int $id
 * @property string $uuid
 * @property string $tipo_aviso
 * @property string $destinatario tramitador|ente
 * @property string $nombre
 * @property Canal $canal
 * @property string $asunto
 * @property string $cuerpo
 * @property bool $activo
 * @property int|null $updated_by
 */
final class PlantillaAviso extends Model
{
    use HasUuids;

    protected $table = 'plantillas_aviso';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @param  Builder<self>  $consulta */
    public function scopeParaTramitadores(Builder $consulta): void
    {
        $consulta->where('canal', Canal::Email)->where('destinatario', 'tramitador');
    }

    protected function casts(): array
    {
        return [
            'canal' => Canal::class,
            'activo' => 'boolean',
        ];
    }
}
