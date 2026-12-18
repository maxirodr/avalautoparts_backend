<?php

declare(strict_types=1);

namespace App\Modules\Predio\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Número dentro de la zona, con su tope (§6.2). La ubicación provisoria ("donde se descarga") es un sector
 * marcado `es_provisorio`, sin número y que puede no tener tope.
 *
 * @property int $id
 * @property string $uuid
 * @property int $zona_id
 * @property int|null $numero
 * @property string|null $nombre
 * @property bool $es_provisorio
 * @property int|null $tope
 * @property bool $activo
 * @property-read Zona $zona
 */
final class Sector extends Model
{
    use HasUuids;

    protected $table = 'sectores';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Zona, $this> */
    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    /** Cómo lo nombra el predio: "C-3", o el nombre de la provisoria ("Descarga"). */
    public function etiqueta(string $letraZona): string
    {
        if ($this->es_provisorio || $this->numero === null) {
            return $this->nombre ?? 'Provisoria';
        }

        return "{$letraZona}-{$this->numero}";
    }

    protected function casts(): array
    {
        return ['numero' => 'integer', 'es_provisorio' => 'boolean', 'tope' => 'integer', 'activo' => 'boolean'];
    }
}
