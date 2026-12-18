<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Rules\Texto;

/**
 * E1-IMP-02 · Compañías (maestro "Empresas" del sistema actual: `Razón Social · Cuit · Mail · Dirección · Teléfono`).
 * Dos filas con el mismo CUIT o la misma razón social no se cargan: se informan para que el cliente decida.
 */
final class CompaniasEsquema implements EsquemaImportacion
{
    public const int LARGO_RAZON_SOCIAL = 160;

    public const int LARGO_EMAIL = 190;

    public const int LARGO_TELEFONO = 40;

    public const int LARGO_DIRECCION = 255;

    public function tipo(): TipoImportacion
    {
        return TipoImportacion::Companias;
    }

    public function columnas(): array
    {
        return self::columnasDeContacto();
    }

    public function validar(array $valores): ResultadoValidacion
    {
        return self::validadorDeContacto($valores)->resultado();
    }

    public function clavesDuplicado(array $normalizados): array
    {
        return self::clavesDeContacto($normalizados);
    }

    /** @return list<Columna> */
    public static function columnasDeContacto(): array
    {
        return [
            new Columna('razon_social', ['razon social', 'razonsocial', 'nombre', 'empresa'], requerida: true),
            new Columna('cuit', ['cuit', 'cuit/cuil']),
            new Columna('email', ['mail', 'email', 'correo', 'e-mail']),
            new Columna('telefono', ['telefono', 'tel', 'celular']),
            new Columna('direccion', ['direccion', 'domicilio']),
            new Columna('id_origen', ['id', 'idempresa', 'id empresa', 'idtransporte', 'id transporte']),
        ];
    }

    /** @param  array<string, string>  $valores */
    public static function validadorDeContacto(array $valores): ValidadorFila
    {
        return (new ValidadorFila($valores))
            ->texto('razon_social', self::LARGO_RAZON_SOCIAL, requerido: true)
            ->cuit('cuit')
            ->emails('email', self::LARGO_EMAIL)
            ->texto('telefono', self::LARGO_TELEFONO)
            ->texto('direccion', self::LARGO_DIRECCION)
            ->idOrigen('id_origen');
    }

    /**
     * @param  array<string, scalar|list<string>|null>  $normalizados
     * @return array<string, string>
     */
    public static function clavesDeContacto(array $normalizados): array
    {
        $claves = [];

        if (is_string($normalizados['cuit'] ?? null)) {
            $claves['cuit'] = $normalizados['cuit'];
        }

        if (is_string($normalizados['razon_social'] ?? null)) {
            $claves['razon_social'] = Texto::claveNombre($normalizados['razon_social']);
        }

        if (is_string($normalizados['id_origen'] ?? null)) {
            $claves['id_origen'] = $normalizados['id_origen'];
        }

        return $claves;
    }
}
