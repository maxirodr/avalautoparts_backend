<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Enums;

/** Pipeline subir → leer → previsualizar → validar → aplicar (modelo-datos §4.8). */
enum EstadoImportacion: string
{
    case Subida = 'subida';
    case Leida = 'leida';
    case Previsualizada = 'previsualizada';
    case Validada = 'validada';
    case Aplicando = 'aplicando';
    case Aplicada = 'aplicada';
    case ConErrores = 'con_errores';
    case Cancelada = 'cancelada';

    /** Lo que todavía se puede aplicar (aplicando = una corrida que se cortó y se retoma). */
    public function admiteAplicar(): bool
    {
        return in_array($this, [self::Validada, self::ConErrores, self::Aplicando], true);
    }

    /** Lo que se puede volver a validar desde el archivo sin perder nada aplicado. */
    public function admiteRevalidar(): bool
    {
        return in_array($this, [self::Subida, self::Leida, self::Previsualizada, self::Validada, self::ConErrores, self::Cancelada], true);
    }
}
