<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Models;

use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoFormulario;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Los números del trámite (§6.1): certificado de baja y número de control del 04D, número de trámite del IPV;
 * dos 04 en el 04CAM (chasis y motor), sabiendo cuál es cuál.
 *
 * @property int $id
 * @property string $uuid
 * @property int $caso_id
 * @property TipoFormulario $tipo
 * @property ParteFormulario $parte
 * @property string|null $numero_formulario
 * @property string|null $numero_control
 * @property string|null $numero_certificado_baja
 * @property string|null $numero_tramite
 * @property Carbon|null $fecha
 * @property int|null $created_by
 */
final class FormularioBaja extends Model
{
    use HasUuids;

    protected $table = 'formularios_baja';

    protected $guarded = ['id'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return ['tipo' => TipoFormulario::class, 'parte' => ParteFormulario::class, 'fecha' => 'date'];
    }
}
