<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Exceptions;

use DomainException;

/** Falla de la corrida entera (no de una fila), con código estable. */
final class ImportacionException extends DomainException
{
    public function __construct(
        public readonly string $codigo,
        string $mensaje,
    ) {
        parent::__construct($mensaje);
    }

    public static function formatoNoSoportado(string $detalle): self
    {
        return new self('formato_no_soportado', "El archivo no es una planilla que se pueda leer: {$detalle}.");
    }

    public static function archivoIlegible(string $detalle): self
    {
        return new self('archivo_ilegible', "No se pudo leer el archivo: {$detalle}.");
    }

    public static function hojaInexistente(string $hoja): self
    {
        return new self('hoja_inexistente', "La planilla no tiene una hoja llamada \"{$hoja}\".");
    }

    /** @param  list<string>  $columnas */
    public static function columnasFaltantes(array $columnas): self
    {
        return new self('columnas_faltantes', 'Faltan columnas obligatorias en la planilla: '.implode(', ', $columnas).'.');
    }

    public static function importadorNoDisponible(string $tipo): self
    {
        return new self('importador_no_disponible', "Todavía no hay un importador para \"{$tipo}\".");
    }

    public static function destinoNoDisponible(string $tipo, string $detalle): self
    {
        return new self('destino_no_disponible', "El módulo que recibe \"{$tipo}\" todavía no está disponible: {$detalle}.");
    }

    public static function estadoNoAdmite(string $estado, string $operacion): self
    {
        return new self('estado_no_admite', "Una importación en estado \"{$estado}\" no admite {$operacion}.");
    }

    public static function inexistente(string $uuid): self
    {
        return new self('importacion_inexistente', "No existe la importación {$uuid}.");
    }
}
