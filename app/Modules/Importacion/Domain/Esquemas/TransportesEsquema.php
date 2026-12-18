<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;

/**
 * E1-IMP-02 · Transportes y grúas (maestro "Transportes" del sistema actual: misma forma que Empresas).
 * "Propio" es opcional: el sistema actual no lo tiene; si la planilla no lo trae queda sin informar.
 */
final class TransportesEsquema implements EsquemaImportacion
{
    public function tipo(): TipoImportacion
    {
        return TipoImportacion::Transportes;
    }

    public function columnas(): array
    {
        return [
            ...CompaniasEsquema::columnasDeContacto(),
            new Columna('propio', ['propio', 'es propio', 'grua propia']),
        ];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        return CompaniasEsquema::validadorDeContacto($valores)->siNo('propio')->resultado();
    }

    public function clavesDuplicado(array $normalizados): array
    {
        return CompaniasEsquema::clavesDeContacto($normalizados);
    }
}
