<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Domain\Enums;

/** Las colas de trabajo de los 08 (§6.11): lo que está sin hacer queda a la vista. */
enum Pendiente: string
{
    case DeterminarFactura = 'determinar_factura';
    case EnEspera = 'en_espera';
    case TransferirAAval = 'transferir_a_aval';
    case Vender = 'vender';
    case TransferirAlCliente = 'transferir_al_cliente';
    case TramiteImpositivo = 'tramite_impositivo';
    case SolicitarExencion = 'solicitar_exencion';
    case ExencionSinResolver = 'exencion_sin_resolver';
    case ExencionNoCierra = 'exencion_no_cierra';
    case Mantenimiento = 'mantenimiento';
    case Estadia = 'estadia';
    case Flota = 'flota';
    case CuotaImpaga = 'cuota_impaga';
    case DenunciaDeVenta = 'denuncia_de_venta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::DeterminarFactura => 'Determinar si lleva factura',
            self::EnEspera => 'En espera',
            self::TransferirAAval => 'Transferir a nombre de Aval',
            self::Vender => 'A nombre de Aval, sin vender',
            self::TransferirAlCliente => 'Vendido, falta que el cliente lo transfiera',
            self::TramiteImpositivo => 'Trámite impositivo sin hacer',
            self::SolicitarExencion => 'Exención todavía no solicitada',
            self::ExencionSinResolver => 'Exención presentada, sin resolver',
            self::ExencionNoCierra => 'La exención no suma lo esperado',
            self::Mantenimiento => 'Patentes y multas a cargo de Aval',
            self::Estadia => 'En estadía',
            self::Flota => 'En flota',
            self::CuotaImpaga => 'Cuotas de patente sin pagar',
            self::DenunciaDeVenta => 'Falta la denuncia de venta',
        };
    }
}
