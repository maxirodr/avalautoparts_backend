<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Database\Seeders;

use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Enums\ClasePiezaCatalogo;
use App\Modules\Tramites\Domain\Enums\OrigenPiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogoAlias;
use Illuminate\Database\Seeder;

/**
 * Carga el catálogo oficial de piezas (E1-TRA-01). Idempotente: se puede correr en cada deploy.
 * Actualiza lo oficial (descripción, clase, asterisco, condición) y nunca toca `activo`: qué
 * piezas pide Aval lo administra Aval desde el sistema.
 */
final class PiezasCatalogoSeeder extends Seeder
{
    /** Piezas con número grabado de fábrica (§6.3: "hoy, el número de motor y el de chasis"). */
    private const array CON_NUMERO_GRABADO = ['0200'];

    /**
     * Cómo escriben las planillas del ente piezas cuyo nombre no coincide con el del catálogo
     * (ADR-009 §5). Solo equivalencias documentadas; el resto lo amplía administración.
     */
    private const array ALIAS = [
        '0221' => ['PUERTA DELANTERA DERECHA'],   // el reverso del F04D imprime "PUERTAS DELANTERA DERECHA"
        '0222' => ['PUERTA DELANTERA IZQUIERDA'],
        '0230' => ['RADIADOR'],                   // planilla 04D: "RADIADOR"; catálogo: "RADIADOR DE AGUA"
        '0731' => ['FARO AUXILIAR DERECHO'],      // listado oficial IPV, sin "DELANTERO"
        '0732' => ['FARO AUXILIAR IZQUIERDO'],
    ];

    public function run(): void
    {
        /** @var list<array{codigo: string, descripcion: string, clase: string|null, requiere_ingeniero: bool, condicion_entrega: string|null}> $piezas */
        $piezas = require __DIR__.'/data/piezas_catalogo_oficial.php';

        foreach ($piezas as $fila) {
            $clase = $fila['clase'] === null ? null : ClasePiezaCatalogo::from($fila['clase']);

            $pieza = PiezaCatalogo::query()->firstOrNew(['codigo_oficial' => $fila['codigo']]);
            $pieza->fill([
                'descripcion' => $fila['descripcion'],
                'clase' => $clase,
                'aplica_auto' => $clase?->aplicaAuto() ?? true,
                'aplica_camioneta' => $clase?->aplicaCamioneta() ?? true,
                'aplica_camion' => $clase?->aplicaCamion() ?? true,
                'requiere_ingeniero' => $fila['requiere_ingeniero'],
                'tiene_numero_grabado' => in_array($fila['codigo'], self::CON_NUMERO_GRABADO, true),
                'condicion_entrega' => $fila['condicion_entrega'],
                'origen' => OrigenPiezaCatalogo::Oficial,
            ]);

            if (! $pieza->exists) {
                $pieza->activo = false;
            }

            $pieza->save();
        }

        foreach (self::ALIAS as $codigo => $nombres) {
            $pieza = PiezaCatalogo::query()->where('codigo_oficial', $codigo)->firstOrFail();

            foreach ($nombres as $nombre) {
                PiezaCatalogoAlias::query()->firstOrCreate(
                    ['alias' => (new DescripcionPieza($nombre))->normalizada()],
                    ['pieza_catalogo_id' => $pieza->id],
                );
            }
        }
    }
}
