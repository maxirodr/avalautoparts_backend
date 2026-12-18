<?php

declare(strict_types=1);

namespace App\Shared\Etiquetas;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $maquina
 * @property string $valor
 * @property string $etiqueta
 * @property string|null $color
 * @property int $orden
 * @property int|null $updated_by
 */
final class EtiquetaEstado extends Model
{
    public const null CREATED_AT = null;

    protected $table = 'etiquetas_estado';

    protected $guarded = ['id'];
}
