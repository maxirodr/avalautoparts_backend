<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Contracts;

/** Los textos editables de los correos que manda otro módulo (`plantillas_aviso`, DN-05). */
interface TextosDeCorreo
{
    /**
     * @param  array<string, string|int>  $variables
     * @return TextoDeCorreo|null null si no está cargado o el administrador lo desactivó
     */
    public function armar(string $tipo, array $variables): ?TextoDeCorreo;
}
