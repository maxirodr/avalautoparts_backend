<?php

declare(strict_types=1);

namespace App\Shared\Archivos;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Un archivo subido o generado (ADR-007). Nunca público: lo sirve el módulo dueño por un endpoint autorizado.
 *
 * @property int $id
 * @property string $uuid
 * @property string $disco
 * @property string $ruta
 * @property string|null $nombre_original
 * @property string $mime
 * @property int $bytes
 * @property string $sha256
 * @property int|null $ancho
 * @property int|null $alto
 * @property string $tipo
 * @property string $propietario_modulo
 * @property string $propietario_tipo
 * @property string $propietario_uuid
 * @property int|null $subido_por
 * @property int|null $derivado_de_id
 * @property string|null $thumbnail_ruta
 * @property Carbon $created_at
 */
final class Archivo extends Model
{
    use HasUuids;

    protected $table = 'archivos';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['bytes' => 'integer', 'ancho' => 'integer', 'alto' => 'integer'];
    }

    public function esImagen(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}
