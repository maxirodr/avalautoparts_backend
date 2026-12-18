<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Services;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Esquemas\EsquemaImportacion;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Ports\DestinoImportacion;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;

/**
 * Los importadores enchufables: cada tipo tiene su esquema (valida, puro) y su destino (escribe vía
 * el Contract del módulo dueño). Agregar una planilla = una línea en el provider, no un `if` acá.
 */
final readonly class CatalogoImportadores
{
    /**
     * @param  array<string, array{esquema: class-string<EsquemaImportacion>, destino: class-string<DestinoImportacion>}>  $importadores  tipo → clases
     */
    public function __construct(
        private Container $container,
        private array $importadores,
    ) {}

    /** @return list<TipoImportacion> */
    public function disponibles(): array
    {
        return array_map(TipoImportacion::from(...), array_keys($this->importadores));
    }

    public function esquema(TipoImportacion $tipo): EsquemaImportacion
    {
        return $this->container->make($this->clases($tipo)['esquema']);
    }

    /** El destino necesita el Contract del módulo dueño: si esa línea todavía no lo implementó, se dice claro. */
    public function destino(TipoImportacion $tipo): DestinoImportacion
    {
        try {
            return $this->container->make($this->clases($tipo)['destino']);
        } catch (BindingResolutionException $e) {
            throw ImportacionException::destinoNoDisponible($tipo->value, $e->getMessage());
        }
    }

    /** @return array{esquema: class-string<EsquemaImportacion>, destino: class-string<DestinoImportacion>} */
    private function clases(TipoImportacion $tipo): array
    {
        return $this->importadores[$tipo->value] ?? throw ImportacionException::importadorNoDisponible($tipo->value);
    }
}
