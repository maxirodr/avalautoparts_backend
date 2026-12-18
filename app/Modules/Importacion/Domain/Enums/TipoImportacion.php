<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Enums;

/**
 * Qué se importa (modelo-datos §4.8). Los maestros del sistema actual se separan por planilla
 * (`cero4d_*`) porque cada una tiene su forma y su destino.
 */
enum TipoImportacion: string
{
    case MarcasModelos = 'cero4d_marcas_modelos';
    case Companias = 'cero4d_companias';
    case Tramitadores = 'cero4d_tramitadores';
    case Transportes = 'cero4d_transportes';
    case MensajesTracking = 'cero4d_mensajes_tracking';
    case Casos = 'cero4d_casos';
    case Stock = 'cero4d_stock';
    case PosicionesSector = 'posiciones_sector';
    case PlanillaBuscador = 'planilla_buscador';
    case ListaPrecios = 'lista_precios';
    case VentasSistemaViejo = 'ventas_sistema_viejo';
    case BajasConcluidas = 'bajas_concluidas';
    case SaldosCuentaCorriente = 'saldos_cuenta_corriente';
    case VentasGarantiaVigente = 'ventas_garantia_vigente';
}
