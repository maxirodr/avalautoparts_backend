<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;

/**
 * E1-IMP-01 · Marcas y modelos del sistema actual (maestro "Vehículos": `Marca · Modelo`).
 * Una fila con solo marca carga la marca; con marca y modelo, los dos. La misma marca repetida en
 * muchas filas es la misma marca (no es un duplicado). El submodelo no es un maestro: viaja con
 * cada vehículo (`vehiculos.submodelo`) y entra con los casos (E1-IMP-03).
 */
final class MarcasModelosEsquema implements EsquemaImportacion
{
    public const int LARGO_MARCA = 60;

    public const int LARGO_MODELO = 80;

    public function tipo(): TipoImportacion
    {
        return TipoImportacion::MarcasModelos;
    }

    public function columnas(): array
    {
        return [
            new Columna('marca', ['marca', 'marcaauto', 'marca auto', 'nombre marca'], requerida: true),
            new Columna('modelo', ['modelo', 'modeloauto', 'modelo auto', 'nombre modelo']),
            new Columna('id_marca', ['idmarca', 'id marca']),
            new Columna('id_modelo', ['idmodelo', 'id modelo']),
        ];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        return (new ValidadorFila($valores))
            ->texto('marca', self::LARGO_MARCA, requerido: true)
            ->texto('modelo', self::LARGO_MODELO)
            ->idOrigen('id_marca')
            ->idOrigen('id_modelo')
            ->resultado();
    }

    public function clavesDuplicado(array $normalizados): array
    {
        return [];
    }
}
