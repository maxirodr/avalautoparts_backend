<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

/**
 * Carga de la grilla de mensajes preseteados del tracking del sistema actual (un texto por movimiento),
 * que arrancan como los textos de los avisos al tramitador (E1-IMP-02, E1-AVI-03, `plantillas_aviso`).
 * Lo usa Importacion. Qué `tipo_aviso` le corresponde a cada movimiento lo decide Avisos.
 *
 * TODO(Línea A — Avisos): implementar en Avisos\Infrastructure y bindear en AvisosServiceProvider
 * cuando exista `plantillas_aviso` (modelo-datos §4.3).
 */
interface RegistroMensajesPreseteados
{
    /**
     * Idempotente: si el movimiento ya tiene su texto, devuelve el id existente sin pisar lo que
     * el administrador haya editado.
     */
    public function registrarMensajePreseteado(string $movimiento, string $texto): int;
}
