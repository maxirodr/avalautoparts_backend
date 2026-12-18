<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Rules\Texto;

/**
 * E1-IMP-02 · Tramitadores de cada compañía, con su correo (`tramitadores`: compañía, nombre, email, teléfono).
 * La compañía se identifica por CUIT o por razón social; tiene que estar cargada antes (si no, la fila
 * se rechaza al aplicar). El mismo correo dos veces en la misma compañía es un duplicado.
 */
final class TramitadoresEsquema implements EsquemaImportacion
{
    public const int LARGO_NOMBRE = 120;

    public function tipo(): TipoImportacion
    {
        return TipoImportacion::Tramitadores;
    }

    public function columnas(): array
    {
        return [
            new Columna('compania', ['compania', 'empresa', 'aseguradora', 'razon social'], requerida: true),
            new Columna('nombre', ['nombre', 'tramitador', 'administrador', 'nombre y apellido'], requerida: true),
            new Columna('email', ['mail', 'email', 'correo', 'e-mail'], requerida: true),
            new Columna('telefono', ['telefono', 'tel', 'celular']),
            new Columna('id_origen', ['id', 'idadministrador', 'id administrador', 'idtramitador']),
        ];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        $validador = (new ValidadorFila($valores))
            ->texto('compania', CompaniasEsquema::LARGO_RAZON_SOCIAL, requerido: true)
            ->texto('nombre', self::LARGO_NOMBRE, requerido: true)
            ->emails('email', CompaniasEsquema::LARGO_EMAIL, requerido: true)
            ->texto('telefono', CompaniasEsquema::LARGO_TELEFONO)
            ->idOrigen('id_origen');

        $resultado = $validador->resultado();
        $emails = $resultado->normalizados['email'] ?? null;

        if (is_array($emails) && count($emails) > 1) {
            return new ResultadoValidacion(
                $resultado->normalizados,
                [...$resultado->motivos, Motivo::invalido('email', 'un tramitador lleva un solo correo')],
            );
        }

        return $resultado;
    }

    public function clavesDuplicado(array $normalizados): array
    {
        $compania = $normalizados['compania'] ?? null;
        $emails = $normalizados['email'] ?? null;

        if (! is_string($compania) || ! is_array($emails) || $emails === []) {
            return [];
        }

        return ['email' => Texto::claveNombre($compania).'|'.$emails[0]];
    }
}
