<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Console;

use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Domain\Esquemas\Columna;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Planilla\LectorPlanilla;
use App\Modules\Importacion\Domain\Rules\Texto;
use Illuminate\Console\Command;

/**
 * Ensayo de lectura de un archivo cualquiera, antes de tener su importador: formato detectado, hojas,
 * encabezados, cuántas filas y cuántas celdas con dato por columna.
 * 🔴 No imprime ningún valor de celda. Un encabezado solo se muestra si es un nombre de columna conocido:
 * una hoja sin fila de títulos tiene datos en su primera fila (salvo --mostrar-encabezados).
 */
final class InspeccionarPlanillaCommand extends Command
{
    /** Títulos de columna de los listados del sistema actual (estructura-sistema.md §2). */
    private const array ENCABEZADOS_CONOCIDOS = [
        'Pieza', 'Precio Venta', 'Marca', 'Modelo', 'Submodelo', 'Oblea', 'Ubicación', 'RP', 'Tipo Stock', 'Venta',
        'Alta04d', 'Alta 04d', 'Tipo de Movimiento', 'Comentario', 'Cant Fotos', 'Fecha', 'Operador', 'Precio y Texto',
        'Dominio', 'Patente', 'Certificado de Baja', 'Detalle', 'Nro Remito', 'Nro Caso', 'Razón Social', 'Cuit', 'Mail',
        'Dirección', 'Teléfono', 'Nro 04D', 'Nro Siniestro', 'Empresa', 'Transporte', 'Codigo Interno', 'Codigo Interno Auto',
        'Comprobante', 'Cliente', 'Importe', 'Sector', 'Posición', 'Predio',
    ];

    protected $signature = 'importacion:inspeccionar
        {archivo : ruta del archivo}
        {--hoja= : hoja del xlsx (por defecto, la primera)}
        {--mostrar-encabezados : muestra también los encabezados no reconocidos (pueden ser datos si la hoja no tiene títulos)}';

    protected $description = 'Ensayo de lectura de una planilla: formato, encabezados y conteos, sin mostrar datos';

    public function handle(LectorPlanilla $lector, CatalogoImportadores $catalogo): int
    {
        $hoja = $this->option('hoja');

        try {
            $planilla = $lector->abrir((string) $this->argument('archivo'), is_string($hoja) && $hoja !== '' ? $hoja : null);
            $filas = 0;
            $conDato = array_fill_keys($planilla->encabezados, 0);

            foreach ($planilla->filas() as $fila) {
                $filas++;

                foreach ($fila->celdas as $encabezado => $valor) {
                    $conDato[$encabezado] += trim($valor) === '' ? 0 : 1;
                }
            }
        } catch (ImportacionException $e) {
            $this->error("[{$e->codigo}] {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Formato: {$planilla->formato->value}".($planilla->hoja !== null ? " · hoja: {$planilla->hoja}" : ''));

        if ($planilla->hojas !== []) {
            $this->line('Hojas: '.count($planilla->hojas));
        }

        $conocidos = $this->conocidos($catalogo);
        $mostrarTodos = (bool) $this->option('mostrar-encabezados');
        $tabla = [];
        $posicion = 0;

        foreach ($conDato as $encabezado => $cantidad) {
            $posicion++;
            $visible = $mostrarTodos || isset($conocidos[Texto::claveEncabezado((string) $encabezado)]);
            $tabla[] = [
                $posicion,
                $visible ? $encabezado : '(no reconocido: puede ser un dato)',
                $cantidad,
                $filas === 0 ? '0 %' : number_format($cantidad * 100 / $filas, 1, ',', '.').' %',
            ];
        }

        $this->line("Filas de datos: {$filas}");
        $this->table(['#', 'Columna', 'Celdas con dato', '%'], $tabla);

        return self::SUCCESS;
    }

    /** @return array<string, true> */
    private function conocidos(CatalogoImportadores $catalogo): array
    {
        $nombres = self::ENCABEZADOS_CONOCIDOS;

        foreach ($catalogo->disponibles() as $tipo) {
            foreach ($catalogo->esquema($tipo)->columnas() as $columna) {
                /** @var Columna $columna */
                array_push($nombres, $columna->clave, ...$columna->encabezados);
            }
        }

        return array_fill_keys(array_map(Texto::claveEncabezado(...), $nombres), true);
    }
}
