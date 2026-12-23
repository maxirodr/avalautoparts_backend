<?php

declare(strict_types=1);

namespace App\Shared\Etiquetas;

use BackedEnum;

/**
 * Lo implementan los enums de estado que el cliente ve (§8, §6.3 "las palabras de cada estado").
 * El case es estable; la palabra que lee el cliente vive en `etiquetas_estado` y se edita desde el panel.
 * El módulo lo declara en su provider: `protected function estados(): array { return [PiezaHabilitacion::class]; }`.
 */
interface EstadoConEtiqueta extends BackedEnum
{
    /** Nombre de la máquina de estados: `tramite.semaforo`, `pieza.habilitacion`… */
    public static function maquina(): string;

    /** Nombre legible del circuito para la pantalla «Palabras de los estados»: «Estado del trámite», «Dónde está la pieza»… Sin códigos internos. */
    public static function circuito(): string;

    /** La palabra con la que arranca (la que usan hoy), antes de que el cliente la edite. */
    public function etiquetaInicial(): string;

    /** Color opcional (rojo / blanco / azul del semáforo, §6.3). */
    public function colorInicial(): ?string;
}
