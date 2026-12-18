<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Console;

use App\Modules\Importacion\Application\Actions\ApplyImportacionAction;
use App\Modules\Importacion\Application\Queries\InformeImportacionQuery;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use Illuminate\Console\Command;

/** Confirma una corrida validada (o retoma una que se cortó). */
final class AplicarImportacionCommand extends Command
{
    use ImprimeInforme;

    protected $signature = 'importacion:aplicar {importacion : uuid de la corrida}';

    protected $description = 'Carga las filas válidas de una corrida ya validada (idempotente)';

    public function handle(ApplyImportacionAction $apply, InformeImportacionQuery $informes): int
    {
        $uuid = (string) $this->argument('importacion');

        try {
            $importacion = $apply->execute($uuid);
        } catch (ImportacionException $e) {
            $this->error("[{$e->codigo}] {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info("Importación {$importacion->uuid} · estado {$importacion->estado->value}");
        $this->imprimirInforme($informes->execute($importacion->uuid));

        return self::SUCCESS;
    }
}
