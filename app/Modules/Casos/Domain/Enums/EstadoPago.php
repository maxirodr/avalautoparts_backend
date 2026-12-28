<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** Estado de pago de la unidad (§6.1): se adeuda / para pagar / pagado. */
enum EstadoPago: string implements EstadoConEtiqueta
{
    case SeAdeuda = 'se_adeuda';
    case ParaPagar = 'para_pagar';
    case Pagado = 'pagado';

    public static function maquina(): string
    {
        return 'caso.estado_pago';
    }

    public static function circuito(): string
    {
        return 'Estado de pago de la unidad';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::SeAdeuda => 'Se adeuda',
            self::ParaPagar => 'Para pagar',
            self::Pagado => 'Pagado',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }
}
