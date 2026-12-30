<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Un mensaje del hilo, con su foto si la tiene. Solo se agrega: queda quién preguntó, quién respondió y cuándo.
 *
 * @property int $id
 * @property string $uuid
 * @property int $consulta_id
 * @property int $autor_id
 * @property bool $de_buscador
 * @property string|null $texto
 * @property int|null $archivo_id
 * @property CarbonImmutable $created_at
 */
final class MensajeConsulta extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'consultas_buscador_mensajes';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'de_buscador' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }
}
