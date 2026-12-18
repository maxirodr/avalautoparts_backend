<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $clave
 * @property string $modulo
 * @property TipoParametro $tipo
 * @property mixed $valor
 * @property Carbon $vigente_desde
 * @property string $descripcion
 * @property int|null $updated_by
 */
final class Parametro extends Model
{
    protected $table = 'parametros';

    protected $guarded = ['id'];

    /** El valor se guarda como JSON tipado (null = a definir). */
    protected function casts(): array
    {
        return [
            'tipo' => TipoParametro::class,
            'valor' => 'json',
            'vigente_desde' => 'datetime',
        ];
    }

    /** @return HasMany<ParametroHistorial, $this> */
    public function historial(): HasMany
    {
        return $this->hasMany(ParametroHistorial::class, 'parametro_id');
    }
}
