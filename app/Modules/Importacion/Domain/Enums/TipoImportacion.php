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

    /** Cómo la ve el cliente en la herramienta. */
    public function nombre(): string
    {
        return match ($this) {
            self::MarcasModelos => 'Marcas y modelos',
            self::Companias => 'Compañías',
            self::Tramitadores => 'Tramitadores de las compañías',
            self::Transportes => 'Transportes y grúas',
            self::MensajesTracking => 'Mensajes del seguimiento',
            self::Casos => 'Casos y vehículos',
            self::Stock => 'Stock cargado en el sistema actual',
            self::PosicionesSector => 'Posiciones de los vehículos por sector',
            self::PlanillaBuscador => 'Planilla del buscador',
            self::ListaPrecios => 'Lista de precios',
            self::VentasSistemaViejo => 'Listado diario de ventas del sistema viejo',
            self::BajasConcluidas => 'Bajas concluidas',
            self::SaldosCuentaCorriente => 'Saldos de cuenta corriente',
            self::VentasGarantiaVigente => 'Ventas con garantía vigente',
        };
    }
}
