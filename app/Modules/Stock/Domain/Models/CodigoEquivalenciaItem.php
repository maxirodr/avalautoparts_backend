<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un modelo al que le sirve la pieza de un código de equivalencia, entre dos años (los dos incluidos).
 *
 * @property int $id
 * @property int $codigo_equivalencia_id
 * @property int $marca_id
 * @property int $modelo_id
 * @property int $anio_desde
 * @property int $anio_hasta
 * @property string|null $nota
 */
final class CodigoEquivalenciaItem extends Model
{
    public $timestamps = false;

    protected $table = 'codigos_equivalencia_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['anio_desde' => 'integer', 'anio_hasta' => 'integer'];
    }
}
