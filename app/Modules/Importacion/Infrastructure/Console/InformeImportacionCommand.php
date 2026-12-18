<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Console;

use App\Modules\Importacion\Application\Queries\InformeImportacionQuery;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Ports\EscritorInformeRechazos;
use Illuminate\Console\Command;

final class InformeImportacionCommand extends Command
{
    use ImprimeInforme;

    protected $signature = 'importacion:informe
        {importacion : uuid de la corrida}
        {--salida= : ruta del CSV de filas rechazadas (con su motivo y sus celdas)}';

    protected $description = 'Informe de una corrida: conteos por motivo y, con --salida, el CSV descargable de filas rechazadas';

    public function handle(InformeImportacionQuery $informes, EscritorInformeRechazos $escritor): int
    {
        $uuid = (string) $this->argument('importacion');
        $salida = $this->option('salida');

        try {
            $this->imprimirInforme($informes->execute($uuid));

            if (is_string($salida) && $salida !== '') {
                $filas = $escritor->escribir($salida, $informes->encabezados($uuid), $informes->rechazos($uuid));
                $this->info("Informe de rechazos: {$filas} fila(s) en {$salida}");
            }
        } catch (ImportacionException $e) {
            $this->error("[{$e->codigo}] {$e->getMessage()}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
