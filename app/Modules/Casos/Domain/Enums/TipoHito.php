<?php

declare(strict_types=1);

namespace App\Modules\Casos\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/**
 * Cada movimiento del caso (§6.1: "documentación recibida, retiro, traslado, pago, envío al ente, recupero"),
 * con la palabra que elija el cliente (etiquetas editables). Es lo que administración filtra todos los días.
 */
enum TipoHito: string implements EstadoConEtiqueta
{
    case DocumentacionRecibida = 'documentacion_recibida';
    case Retiro = 'retiro';
    case Traslado = 'traslado';
    case Llegada = 'llegada';
    case Pago = 'pago';
    case EnvioEnte = 'envio_ente';
    case AprobacionEnte = 'aprobacion_ente';
    case Recupero = 'recupero';
    case Compactacion = 'compactacion';
    case Anulacion = 'anulacion';
    case Legado = 'legado';

    public static function maquina(): string
    {
        return 'caso.hito';
    }

    public static function circuito(): string
    {
        return 'Movimientos del caso';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::DocumentacionRecibida => 'Documentación recibida',
            self::Retiro => 'Retirado',
            self::Traslado => 'En traslado',
            self::Llegada => 'Llegó al predio',
            self::Pago => 'Pagado',
            self::EnvioEnte => 'Enviado al ente',
            self::AprobacionEnte => 'Aprobado por el ente',
            self::Recupero => 'Recupero',
            self::Compactacion => 'Compactado',
            self::Anulacion => 'Anulado',
            self::Legado => 'Del sistema anterior',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    /**
     * El texto de Avisos que le corresponde (`plantillas_aviso.tipo_aviso`, migrados del sistema actual, DN-05);
     * null si el movimiento no se avisa.
     */
    public function tipoDeAviso(): ?string
    {
        return match ($this) {
            self::DocumentacionRecibida => 'documentacion_recibida',
            self::Retiro => 'vehiculo_retirado',
            self::Traslado => 'vehiculo_en_traslado',
            self::Llegada => 'vehiculo_en_predio',
            self::Pago => 'unidad_pagada',
            self::EnvioEnte => 'enviado_al_ente',
            self::AprobacionEnte => 'aprobado_por_el_ente',
            self::Recupero => 'recupero',
            self::Compactacion => 'vehiculo_compactado',
            self::Anulacion => 'caso_anulado',
            self::Legado => null,
        };
    }

    /**
     * Los que registra administración a mano desde la ficha; el resto lo registra el sistema al pasar.
     *
     * @return list<self>
     */
    public static function manuales(): array
    {
        return [self::DocumentacionRecibida, self::Retiro, self::EnvioEnte, self::AprobacionEnte, self::Recupero];
    }
}
