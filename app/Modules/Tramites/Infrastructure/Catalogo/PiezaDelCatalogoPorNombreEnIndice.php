<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Catalogo;

use App\Modules\Tramites\Application\Queries\IndiceCatalogoQuery;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Modules\Tramites\Contracts\PiezaCatalogoData;
use App\Modules\Tramites\Contracts\PiezaDelCatalogoPorNombre;
use App\Modules\Tramites\Domain\Catalogo\DescripcionPieza;
use App\Modules\Tramites\Domain\Catalogo\IndiceCatalogo;
use App\Modules\Tramites\Domain\Catalogo\ResultadoCorrespondencia;

/**
 * Con el mismo índice que la planilla del ente (ADR-009 §5): el nombre completo y después sin la condición entre
 * paréntesis, contra las descripciones y los alias. Si no aparece, otra vez sin la clase al final («– APC», «- C»),
 * como la escribe el sistema anterior. Sin coincidencia difusa; dos candidatas = ninguna.
 */
final class PiezaDelCatalogoPorNombreEnIndice implements PiezaDelCatalogoPorNombre
{
    /** La clase pegada al final con guion o guion largo: «AMORTIGUADOR … – APC». */
    private const string SUFIJO_CLASE = '/\s+[-–—]\s*(APC|C)\s*$/iu';

    private ?IndiceCatalogo $indice = null;

    public function __construct(
        private readonly IndiceCatalogoQuery $consulta,
        private readonly CatalogoPiezas $catalogo,
    ) {}

    public function porNombre(string $nombre): ?PiezaCatalogoData
    {
        $this->indice ??= $this->consulta->get();
        $sinClase = trim((string) preg_replace(self::SUFIJO_CLASE, '', $nombre));

        foreach (array_unique([$nombre, $sinClase]) as $intento) {
            $correspondencia = $this->indice->buscar(new DescripcionPieza($intento));

            if ($correspondencia->resultado === ResultadoCorrespondencia::Encontrada && $correspondencia->pieza !== null) {
                return $this->catalogo->porId($correspondencia->pieza->id);
            }

            if ($correspondencia->resultado === ResultadoCorrespondencia::Ambigua) {
                return null;
            }
        }

        return null;
    }
}
