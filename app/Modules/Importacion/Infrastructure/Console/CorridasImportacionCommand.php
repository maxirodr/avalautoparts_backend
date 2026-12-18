<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Console;

use App\Modules\Importacion\Domain\Models\Importacion;
use Illuminate\Console\Command;

/** El registro de corridas: las últimas importaciones con su estado y sus conteos. */
final class CorridasImportacionCommand extends Command
{
    private const int LIMITE_POR_DEFECTO = 20;

    protected $signature = 'importacion:corridas {--limite= : cuántas mostrar (por defecto 20)}';

    protected $description = 'Lista las últimas corridas de importación';

    public function handle(): int
    {
        $limite = (int) ($this->option('limite') ?? self::LIMITE_POR_DEFECTO);

        $filas = Importacion::query()
            ->latest('id')
            ->limit($limite > 0 ? $limite : self::LIMITE_POR_DEFECTO)
            ->get()
            ->map(static fn (Importacion $i): array => [
                $i->uuid, $i->tipo->value, $i->archivo_nombre, $i->estado->value,
                $i->filas_total, $i->filas_ok, $i->filas_error,
                $i->created_at?->toDateTimeString() ?? '', $i->aplicada_at?->toDateTimeString() ?? '',
            ])
            ->all();

        $this->table(['Uuid', 'Tipo', 'Archivo', 'Estado', 'Filas', 'OK', 'Error', 'Creada', 'Aplicada'], $filas);

        return self::SUCCESS;
    }
}
