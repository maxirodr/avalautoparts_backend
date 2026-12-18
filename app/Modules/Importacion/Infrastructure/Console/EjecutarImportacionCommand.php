<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Console;

use App\Modules\Importacion\Application\Actions\ApplyImportacionAction;
use App\Modules\Importacion\Application\Actions\PrepareImportacionAction;
use App\Modules\Importacion\Application\Data\ImportarArchivoData;
use App\Modules\Importacion\Application\Queries\InformeImportacionQuery;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use Illuminate\Console\Command;

/**
 * Corrida real: registra la corrida con cada fila validada y, salvo --solo-validar, la aplica.
 * Volver a correr el mismo archivo no duplica nada.
 */
final class EjecutarImportacionCommand extends Command
{
    use ImprimeInforme;

    protected $signature = 'importacion:ejecutar
        {tipo : tipo de importación (p. ej. cero4d_companias)}
        {archivo : ruta del archivo}
        {--hoja= : hoja del xlsx (por defecto, la primera)}
        {--solo-validar : deja la corrida validada (vista previa) sin cargar nada; se confirma con importacion:aplicar}';

    protected $description = 'Importa un archivo: valida cada fila, registra la corrida y carga las filas válidas (idempotente)';

    public function handle(PrepareImportacionAction $prepare, ApplyImportacionAction $apply, InformeImportacionQuery $informes): int
    {
        $tipo = $this->tipo((string) $this->argument('tipo'));

        if ($tipo === null) {
            return self::FAILURE;
        }

        $ruta = (string) $this->argument('archivo');
        $hoja = $this->option('hoja');

        try {
            $importacion = $prepare->execute(new ImportarArchivoData($tipo, $ruta, basename($ruta), is_string($hoja) && $hoja !== '' ? $hoja : null));

            if (! $this->option('solo-validar')) {
                $importacion = $apply->execute($importacion->uuid);
            }
        } catch (ImportacionException $e) {
            $this->error("[{$e->codigo}] {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Importación {$importacion->uuid} · {$tipo->value} · estado {$importacion->estado->value}");
        $this->imprimirInforme($informes->execute($importacion->uuid));

        return self::SUCCESS;
    }
}
