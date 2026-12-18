<?php

declare(strict_types=1);

namespace App\Modules\Stock\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Una fila de la proyección de la consulta del mostrador (ADR-008): todo resuelto en una fila, para mostrar.
 * Ninguna regla se decide con esto (vender, compactar): esas van contra `piezas`, con lock.
 *
 * @property int $pieza_id
 * @property string $pieza_uuid
 * @property int|null $caso_id
 * @property int|null $rp
 * @property string|null $oblea_numero
 * @property string|null $oblea_sin_ceros
 * @property string|null $codigo_historico
 * @property int $pieza_catalogo_id
 * @property string $nombre_pieza
 * @property string $grupo
 * @property int|null $marca_id
 * @property int|null $modelo_id
 * @property string|null $marca
 * @property string|null $modelo
 * @property string|null $version
 * @property int|null $anio
 * @property string|null $combustible
 * @property string|null $tipo_vehiculo
 * @property string $confirmacion
 * @property bool $con_documentacion
 * @property string $estado_pieza
 * @property string|null $conservacion
 * @property bool $habilitada
 * @property string|null $paso_tramite
 * @property string $donde
 * @property int|null $ubicacion_id
 * @property int|null $estanteria_id
 * @property int|null $zona_id
 * @property int|null $sector_id
 * @property string $etiqueta_ubicacion
 * @property bool $reservada
 * @property string|null $foto_archivo_uuid
 * @property bool $foto_es_del_caso
 */
final class MostradorPieza extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $table = 'mostrador_piezas';

    protected $primaryKey = 'pieza_id';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'con_documentacion' => 'boolean',
            'habilitada' => 'boolean',
            'reservada' => 'boolean',
            'foto_es_del_caso' => 'boolean',
            'es_corte' => 'boolean',
            'anio' => 'integer',
            'rp' => 'integer',
            'proyectado_at' => 'immutable_datetime',
        ];
    }
}
