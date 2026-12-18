<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Models\User;
use App\Shared\Archivos\Archivo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un documento digitalizado del caso, con quién lo subió y cuándo (§6.1).
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property int $tipo_documento_id
 * @property int $archivo_id
 * @property int|null $reemplaza_id
 * @property string|null $observacion
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property-read TipoDocumento $tipoDocumento
 * @property-read Archivo $archivo
 * @property-read User|null $subidoPor
 */
final class DocumentoCaso extends Model
{
    use HasUuids;

    protected $table = 'documentos_caso';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return BelongsTo<TipoDocumento, $this> */
    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class);
    }

    /** @return BelongsTo<Archivo, $this> */
    public function archivo(): BelongsTo
    {
        return $this->belongsTo(Archivo::class);
    }

    /** @return BelongsTo<User, $this> */
    public function subidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
