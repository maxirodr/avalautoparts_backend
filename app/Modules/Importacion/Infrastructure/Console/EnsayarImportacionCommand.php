<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Console;

use App\Modules\Importacion\Application\Actions\SimulateImportacionAction;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use Illuminate\Console\Command;

/** Modo ensayo: valida un archivo sin escribir nada en la base. Sirve con las copias locales de los archivos reales. */
final class EnsayarImportacionCommand extends Command
{
    use ImprimeInforme;

    protected $signature = 'importacion:ensayar
        {tipo : tipo de importación (p. ej. cero4d_companias)}
        {archivo : ruta del archivo (xlsx, csv o el .xls/HTML del sistema actual)}
        {--hoja= : hoja del xlsx (por defecto, la primera)}
        {--informe= : ruta donde dejar el CSV de filas rechazadas (contiene los datos de esas filas: fuera del repo)}';

    protected $description = 'Ensayo (dry-run) de una importación: conteos y % de filas rechazadas por motivo, sin escribir en la base';

    public function handle(SimulateImportacionAction $action): int
    {
        $tipo = $this->tipo((string) $this->argument('tipo'));

        if ($tipo === null) {
            return self::FAILURE;
        }

        $ruta = (string) $this->argument('archivo');
        $informe = $this->option('informe');

        try {
            $resultado = $action->execute(
                new ImportarArchivoData($tipo, $ruta, basename($ruta), $this->opcion('hoja')),
                is_string($informe) && $informe !== '' ? $informe : null,
            );
        } catch (ImportacionException $e) {
            $this->error("[{$e->codigo}] {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Ensayo de {$tipo->value} (no se escribió nada en la base).");
        $this->imprimirInforme($resultado);

        return self::SUCCESS;
    }

    private function opcion(string $nombre): ?string
    {
        $valor = $this->option($nombre);

        return is_string($valor) && $valor !== '' ? $valor : null;
    }
}
