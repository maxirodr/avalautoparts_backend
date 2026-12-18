<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Rules\Texto;

/**
 * E1-IMP-02 · La grilla de mensajes preseteados del tracking del sistema actual: un texto por movimiento.
 * Son los textos de los avisos al tramitador (E1-AVI-03). Un movimiento repetido no se carga: decide el cliente.
 */
final class MensajesTrackingEsquema implements EsquemaImportacion
{
    public const int LARGO_MOVIMIENTO = 120;

    public const int LARGO_TEXTO = 5000;

    public function tipo(): TipoImportacion
    {
        return TipoImportacion::MensajesTracking;
    }

    public function columnas(): array
    {
        return [
            new Columna('movimiento', ['movimiento', 'tipo de movimiento', 'tipomovimiento', 'tracking'], requerida: true),
            new Columna('texto', ['texto', 'mensaje', 'mensaje preseteado', 'descripcion'], requerida: true),
        ];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        return (new ValidadorFila($valores))
            ->texto('movimiento', self::LARGO_MOVIMIENTO, requerido: true)
            ->parrafo('texto', self::LARGO_TEXTO, requerido: true)
            ->resultado();
    }

    public function clavesDuplicado(array $normalizados): array
    {
        $movimiento = $normalizados['movimiento'] ?? null;

        return is_string($movimiento) ? ['movimiento' => Texto::claveNombre($movimiento)] : [];
    }
}
