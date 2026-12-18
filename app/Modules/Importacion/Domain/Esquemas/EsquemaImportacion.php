<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;

/**
 * La mitad pura de un importador: qué columnas espera y cómo valida y normaliza cada fila.
 * No toca la base: con esto solo corre el ensayo.
 */
interface EsquemaImportacion
{
    public function tipo(): TipoImportacion;

    /** @return list<Columna> */
    public function columnas(): array;

    /** @param  array<string, string>  $valores  clave de columna → texto de la celda (las ausentes vienen como '') */
    public function validar(array $valores): ResultadoValidacion;

    /**
     * Claves que no se pueden repetir dentro del archivo, cada una con la columna que la explica
     * (p. ej. ['cuit' => '20111111112']). Las filas que comparten una clave se rechazan todas:
     * las duplicadas se informan para que el cliente decida, no se fusionan solas (E1-IMP-02).
     *
     * @param  array<string, scalar|list<string>|null>  $normalizados
     * @return array<string, string>
     */
    public function clavesDuplicado(array $normalizados): array;
}
