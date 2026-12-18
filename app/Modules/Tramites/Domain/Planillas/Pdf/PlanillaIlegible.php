<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Planillas\Pdf;

use DomainException;

/** La planilla no se puede leer. `codigo` es estable (lo traduce la respuesta de la API). */
final class PlanillaIlegible extends DomainException
{
    private function __construct(public readonly string $codigo, string $mensaje)
    {
        parent::__construct($mensaje);
    }

    public static function noEsPdf(): self
    {
        return new self('planilla_no_es_pdf', 'El archivo no es un PDF.');
    }

    public static function demasiadoGrande(int $maximoBytes): self
    {
        $megas = intdiv($maximoBytes, 1024 * 1024);

        return new self('planilla_demasiado_grande', "La planilla supera los {$megas} MB.");
    }

    public static function demasiadasHojas(int $maximo): self
    {
        return new self('planilla_demasiadas_hojas', "La planilla tiene más de {$maximo} hojas.");
    }

    public static function esUnaImagen(): self
    {
        return new self('planilla_es_imagen', 'Esta planilla es una imagen; subí el PDF que entrega el ente.');
    }

    public static function formatoNoReconocido(): self
    {
        return new self('planilla_formato_no_reconocido', 'No es una planilla del ente que el sistema conozca (04D o IPV).');
    }

    public static function noSePudoLeer(): self
    {
        return new self('planilla_no_se_pudo_leer', 'No se pudo leer el PDF.');
    }
}
