<?php

declare(strict_types=1);

namespace App\Modules\Casos\Database\Seeders;

use App\Modules\Casos\Domain\Enums\TipoCaso;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Listas fijas del alta del caso y los tipos de documento (modelo de datos §4.4). Corre en todo entorno; no pisa lo
 * que ya existe. Marcas, modelos y compañías llegan con la migración (E1-IMP-01/02).
 */
final class CasosMaestrosSeeder extends Seeder
{
    private const array COLORES = [
        'Amarillo', 'Azul', 'Beige', 'Blanco', 'Bordó', 'Celeste', 'Dorado', 'Gris', 'Marrón', 'Naranja', 'Negro',
        'Plateado', 'Rojo', 'Verde', 'Violeta',
    ];

    /** Letra ISO 3166-2:AR de cada jurisdicción. */
    private const array PROVINCIAS = [
        'A' => 'Salta', 'B' => 'Buenos Aires', 'C' => 'Ciudad Autónoma de Buenos Aires', 'D' => 'San Luis',
        'E' => 'Entre Ríos', 'F' => 'La Rioja', 'G' => 'Santiago del Estero', 'H' => 'Chaco', 'J' => 'San Juan',
        'K' => 'Catamarca', 'L' => 'La Pampa', 'M' => 'Mendoza', 'N' => 'Misiones', 'P' => 'Formosa', 'Q' => 'Neuquén',
        'R' => 'Río Negro', 'S' => 'Santa Fe', 'T' => 'Tucumán', 'U' => 'Chubut', 'V' => 'Tierra del Fuego',
        'W' => 'Corrientes', 'X' => 'Córdoba', 'Y' => 'Jujuy', 'Z' => 'Santa Cruz',
    ];

    public function run(): void
    {
        DB::table('combustibles')->insertOrIgnore([['nombre' => 'Nafta'], ['nombre' => 'Diesel']]);
        DB::table('colores')->insertOrIgnore(array_map(static fn (string $c): array => ['nombre' => $c], self::COLORES));
        DB::table('provincias')->insertOrIgnore(array_map(
            static fn (string $codigo, string $nombre): array => ['codigo' => $codigo, 'nombre' => $nombre],
            array_keys(self::PROVINCIAS),
            self::PROVINCIAS,
        ));

        $orden = 0;
        foreach ($this->tiposDocumento() as $codigo => [$nombre, $requeridoPara]) {
            DB::table('tipos_documento')->insertOrIgnore([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'requerido_para' => json_encode(array_map(static fn (TipoCaso $t): string => $t->value, $requeridoPara), JSON_THROW_ON_ERROR),
                'orden' => ++$orden,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Los cinco que nombra §6.1 y en qué casos se muestran como faltantes (valor inicial, DN-18): la planilla del
     * ente solo existe en las bajas que gestiona Aval; el 08 no lleva papeles de baja.
     *
     * @return array<string, array{0: string, 1: list<TipoCaso>}>
     */
    private function tiposDocumento(): array
    {
        $bajas = [TipoCaso::Baja04d, TipoCaso::Ipv, TipoCaso::Baja04c, TipoCaso::Baja04cam];

        return [
            'titulo' => ['Título de propiedad', TipoCaso::cases()],
            'formulario_baja_firmado' => ['Formulario de baja firmado', $bajas],
            'formulario_motor' => ['Formulario del motor', [TipoCaso::Baja04cam]],
            'certificado_baja' => ['Certificado de baja', $bajas],
            'planilla_ente' => ['Planilla del ente', [TipoCaso::Baja04d, TipoCaso::Ipv]],
            'factura_proveedor' => ['Factura del proveedor', $bajas],
            'copia_aprobada' => ['Copia aprobada', []],
            'informe_ingeniero' => ['Informe del ingeniero', []],
            'constancia_ingeniero' => ['Constancia del ingeniero', []],
            'anexo_ingeniero' => ['Anexo del ingeniero', []],
            'constancia_compactacion' => ['Constancia de compactación', []],
        ];
    }
}
