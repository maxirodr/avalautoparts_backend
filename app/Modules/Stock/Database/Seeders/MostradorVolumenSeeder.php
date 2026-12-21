<?php

declare(strict_types=1);

namespace App\Modules\Stock\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Volumen inventado para medir la consulta del mostrador (ADR-008 §6): 3.500 vehículos × 50 piezas. No forma parte de
 * `db:seed`: se corre a mano sobre una base local vacía de casos (ver scripts/medir-mostrador.php).
 */
final class MostradorVolumenSeeder extends Seeder
{
    public const int VEHICULOS = 3500;

    public const int PIEZAS_POR_VEHICULO = 50;

    private const int RP_INICIAL = 900001;

    public function run(): void
    {
        if (app()->isProduction() || DB::table('casos')->exists()) {
            throw new RuntimeException('El volumen de prueba va solo en una base local sin casos.');
        }

        $ahora = now();
        $marcas = $this->crear('marcas', 30, fn (int $i): array => ['nombre' => "Marca Ficticia {$i}", 'created_at' => $ahora]);
        $modelos = $this->crear('modelos', 300, fn (int $i): array => ['marca_id' => $marcas[$i % 30], 'nombre' => "Modelo Ficticio {$i}", 'created_at' => $ahora]);
        $combustibles = $this->crear('combustibles', 3, fn (int $i): array => ['nombre' => "Ficticio {$i}"]);
        $catalogo = DB::table('piezas_catalogo')->orderBy('id')->limit(111)->pluck('id')->all();
        $sectores = $this->sectores();
        $estanterias = $this->estanterias();

        for ($desde = 0; $desde < self::VEHICULOS; $desde += 100) {
            $casos = $this->crear('casos', 100, fn (int $i): array => [
                'uuid' => Str::uuid7()->toString(), 'rp' => self::RP_INICIAL + $desde + $i, 'tipo_caso' => 'baja_04d', 'estado' => 'activo',
                'estado_desde_at' => $ahora, 'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $vehiculos = $posiciones = $piezas = [];
            foreach ($casos as $i => $casoId) {
                $n = $desde + $i;
                $modelo = $n % 300;
                $vehiculos[] = [
                    'uuid' => Str::uuid7()->toString(), 'caso_id' => $casoId, 'marca_id' => $marcas[$modelo % 30], 'modelo_id' => $modelos[$modelo],
                    'submodelo' => 'Versión '.($n % 4), 'anio' => $n % 10 === 0 ? null : 1998 + $n % 27, 'combustible_id' => $combustibles[$n % 3], 'created_at' => $ahora,
                ];
                [$ubicacionId, $sectorId] = $sectores[$n % count($sectores)];
                $posiciones[] = [
                    'uuid' => Str::uuid7()->toString(), 'caso_id' => $casoId, 'situacion' => 'en_predio', 'ubicacion_id' => $ubicacionId,
                    'sector_id' => $sectorId, 'motivo' => 'importacion', 'desde_at' => $ahora, 'created_at' => $ahora,
                ];
                for ($p = 0; $p < self::PIEZAS_POR_VEHICULO; $p++) {
                    $enEstanteria = ($n + $p) % 5 === 0;
                    $piezas[] = [
                        'uuid' => Str::uuid7()->toString(), 'caso_id' => $casoId, 'rp' => self::RP_INICIAL + $n,
                        'pieza_catalogo_id' => $catalogo[($n * 7 + $p) % count($catalogo)], 'con_documentacion' => true,
                        'confirmacion' => $p % 3 === 0 ? 'confirmada' : 'sugerida', 'habilitacion' => 'pendiente',
                        'situacion' => $enEstanteria ? 'en_estanteria' : 'puesta', 'estado_comercial' => 'disponible',
                        'estanteria_id' => $enEstanteria ? $estanterias[($n + $p) % count($estanterias)] : null,
                        'origen' => 'recepcion', 'created_at' => $ahora, 'updated_at' => $ahora,
                    ];
                }
            }
            DB::table('vehiculos')->insert($vehiculos);
            DB::table('ubicaciones_vehiculo')->insert($posiciones);
            foreach (array_chunk($piezas, 1000) as $lote) {
                DB::table('piezas')->insert($lote);
            }
        }
    }

    /**
     * @param  callable(int): array<string, mixed>  $fila
     * @return list<int> ids, en el orden en que se crearon
     */
    private function crear(string $tabla, int $cantidad, callable $fila): array
    {
        $ultimo = (int) DB::table($tabla)->max('id');
        DB::table($tabla)->insert(array_map($fila, range(0, $cantidad - 1)));

        return array_values(DB::table($tabla)->where('id', '>', $ultimo)->orderBy('id')->pluck('id')->map(fn (mixed $id): int => (int) $id)->all());
    }

    /** @return list<array{int, int}> ubicación y sector */
    private function sectores(): array
    {
        $ubicaciones = DB::table('ubicaciones')->orderBy('id')->pluck('id')->all();
        $sectores = [];
        foreach ($ubicaciones as $ubicacionId) {
            foreach (['Y', 'Z'] as $letra) {
                $zonaId = DB::table('zonas')->insertGetId(['uuid' => Str::uuid7()->toString(), 'ubicacion_id' => $ubicacionId, 'letra' => $letra, 'tope' => 1000]);
                foreach (range(1, 10) as $numero) {
                    $sectores[] = [(int) $ubicacionId, DB::table('sectores')->insertGetId([
                        'uuid' => Str::uuid7()->toString(), 'zona_id' => $zonaId, 'numero' => $numero, 'tope' => 100,
                    ])];
                }
            }
        }

        return $sectores;
    }

    /** @return list<int> */
    private function estanterias(): array
    {
        $estanterias = [];
        foreach (DB::table('ubicaciones')->orderBy('id')->pluck('id') as $ubicacionId) {
            foreach (range(1, 40) as $numero) {
                $estanterias[] = DB::table('estanterias')->insertGetId([
                    'uuid' => Str::uuid7()->toString(), 'ubicacion_id' => $ubicacionId, 'nombre' => "Ficticia {$numero}", 'tipo' => 'estanteria',
                ]);
            }
        }

        return $estanterias;
    }
}
