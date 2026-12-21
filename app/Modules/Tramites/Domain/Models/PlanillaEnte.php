<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Models;

use App\Modules\Tramites\Domain\Enums\PlanillaEstado;
use App\Shared\Archivos\Archivo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una planilla del ente subida a un trámite (§6.3). El PDF queda entre los papeles del caso, listo para imprimir.
 *
 * @property int $id
 * @property string $uuid
 * @property int $tramite_id
 * @property string $tipo
 * @property int $archivo_id
 * @property string $archivo_sha256
 * @property PlanillaEstado $estado
 * @property int $filas_leidas
 * @property array<string, string|null> $encabezado
 * @property list<string> $avisos
 * @property CarbonImmutable|null $aplicada_at
 * @property int|null $aplicada_por
 * @property int|null $reemplaza_id
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property-read Tramite $tramite
 * @property-read Archivo $archivo
 * @property-read Collection<int, PlanillaEnteFila> $filas
 */
final class PlanillaEnte extends Model
{
    use HasUuids;

    /** Los dos documentos finales que entrega el ente (modelo de datos §4.5). */
    public const string INDIVIDUALIZACION = 'individualizacion';

    public const string FINAL_IPV = 'planilla_final';

    protected $table = 'planillas_ente';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<Tramite, $this> */
    public function tramite(): BelongsTo
    {
        return $this->belongsTo(Tramite::class);
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }

    /** @return HasMany<PlanillaEnteFila, $this> */
    public function filas(): HasMany
    {
        return $this->hasMany(PlanillaEnteFila::class)->orderBy('numero_fila');
    }

    protected function casts(): array
    {
        return [
            'estado' => PlanillaEstado::class,
            'encabezado' => 'array',
            'avisos' => 'array',
            'aplicada_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
