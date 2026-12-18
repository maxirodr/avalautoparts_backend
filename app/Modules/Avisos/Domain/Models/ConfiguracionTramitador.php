<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Qué aviso le llega a qué tramitador de cada compañía (§6.1: "con el mismo detalle que un permiso").
 * Solo se inserta y se borra: la configuración de una compañía se guarda entera.
 *
 * @property int $compania_id
 * @property int $tramitador_id
 * @property string $tipo_aviso
 * @property int|null $created_by
 */
final class ConfiguracionTramitador extends Model
{
    public const null UPDATED_AT = null;

    public $incrementing = false;

    protected $table = 'avisos_tramitadores';

    protected $primaryKey = 'compania_id';

    protected $guarded = [];
}
