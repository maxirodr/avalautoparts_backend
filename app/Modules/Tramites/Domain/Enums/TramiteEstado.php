<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Domain\Enums;

use App\Shared\Etiquetas\EstadoConEtiqueta;

/** Por dónde va la baja ante el ente (§6.3). Las transiciones válidas viven acá. */
enum TramiteEstado: string implements EstadoConEtiqueta
{
    case Armando = 'armando';
    case ListaCongelada = 'lista_congelada';
    case Enviado = 'enviado';
    case Finalizado = 'finalizado';
    case Rechazado = 'rechazado';

    public static function maquina(): string
    {
        return 'tramite.estado';
    }

    public static function circuito(): string
    {
        return 'Estado del trámite';
    }

    public function etiquetaInicial(): string
    {
        return match ($this) {
            self::Armando => 'Armando la lista',
            self::ListaCongelada => 'Falta enviar la planilla',
            self::Enviado => 'Esperando al ente',
            self::Finalizado => 'Piezas habilitadas',
            self::Rechazado => 'Rechazado por el ente',
        };
    }

    public function colorInicial(): ?string
    {
        return null;
    }

    public function semaforo(): SemaforoTramite
    {
        return match ($this) {
            self::Enviado => SemaforoTramite::Blanco,
            self::Finalizado => SemaforoTramite::Azul,
            default => SemaforoTramite::Rojo,
        };
    }

    public function yaSeEnvio(): bool
    {
        return $this === self::Enviado || $this === self::Finalizado;
    }

    public function puedePasarA(self $hacia): bool
    {
        return in_array($hacia, match ($this) {
            self::Armando => [self::ListaCongelada],
            self::ListaCongelada => [self::Enviado],
            self::Enviado => [self::Finalizado, self::Rechazado],
            // Se rehace sobre el mismo caso, con lo ya cargado.
            self::Rechazado => [self::Armando],
            self::Finalizado => [],
        }, true);
    }
}
