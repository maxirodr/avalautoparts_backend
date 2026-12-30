<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Infrastructure\Contracts;

use App\Modules\Tramites\Application\Services\MovimientosDeObleas;
use App\Modules\Tramites\Contracts\RegistroObleasMigradas;
use App\Modules\Tramites\Domain\Enums\TipoOblea;
use App\Modules\Tramites\Domain\Models\Oblea;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Obleas\FormatoObleaDesconocido;
use App\Shared\Obleas\Formatos\FormatoNuevo;
use App\Shared\Obleas\NumeroOblea;
use Illuminate\Support\Facades\DB;

/**
 * Las obleas del sistema anterior (modelo de datos §16.2): entran asignadas a su pieza, con la grafía tal como
 * venía. Un choque con otra pieza no se fusiona nunca solo (§9.2): lo decide el cliente.
 */
final readonly class RegistroObleasMigradasPorEloquent implements RegistroObleasMigradas
{
    public const string MOTIVO = 'Migrada del sistema anterior';

    public function __construct(private MovimientosDeObleas $movimientos) {}

    public function asignar(int $piezaId, string $numeroLeido, ?int $actorId): void
    {
        $numero = self::numero($numeroLeido);

        DB::transaction(function () use ($numero, $numeroLeido, $piezaId, $actorId): void {
            $existente = $this->movimientos->buscar($numero);
            if ($existente !== null) {
                if ($existente->pieza_id === $piezaId) {
                    return;
                }

                throw $existente->pieza_id === null
                    ? new ReglaDeNegocioException('oblea_ya_existe', 'Esa oblea ya está cargada en el stock, sin pieza: no se carga. Lo decide el cliente.')
                    : new ReglaDeNegocioException('oblea_de_otra_pieza', 'Esa oblea ya es de otra pieza: no se carga. Lo decide el cliente.');
            }

            if (Oblea::query()->where('pieza_vigente_id', $piezaId)->lockForUpdate()->exists()) {
                throw new ReglaDeNegocioException('pieza_ya_tiene_oblea', 'La pieza ya tiene otra oblea: no se cambia. Lo decide el cliente.');
            }

            $this->movimientos->migrada($numero, $numeroLeido, self::tipo($numero), $piezaId, $actorId, self::MOTIVO);
        });
    }

    /**
     * El stock del sistema anterior trae la misma oblea con 8, con 10 o sin ceros. Sin ceros no tiene formato: se
     * completa con ceros hasta la histórica (8) o, si no entra, la etiqueta del 04D (10). La identidad no cambia.
     */
    private static function numero(string $leido): NumeroOblea
    {
        try {
            return NumeroOblea::parse($leido);
        } catch (FormatoObleaDesconocido) {
            $cifras = ltrim(NumeroOblea::normalizar($leido), '0');
            $largo = match (true) {
                preg_match('/^\d{1,8}$/', $cifras) === 1 => 8,
                preg_match('/^\d{9,10}$/', $cifras) === 1 => 10,
                default => throw new ReglaDeNegocioException('oblea_invalida', 'No es un número de oblea válido.'),
            };

            return NumeroOblea::parse(str_pad($cifras, $largo, '0', STR_PAD_LEFT));
        }
    }

    public function piezaDeLaOblea(string $numeroLeido): ?int
    {
        try {
            $identidad = NumeroOblea::identidadDeLectura($numeroLeido);
        } catch (FormatoObleaDesconocido) {
            return null;
        }

        $piezaId = Oblea::query()->where('numero_sin_ceros', $identidad)->value('pieza_id');

        return $piezaId === null ? null : (int) $piezaId;
    }

    /** El sistema anterior no distingue provisoria de definitiva: la nueva que la pieza ya tiene es su definitiva. */
    private static function tipo(NumeroOblea $numero): TipoOblea
    {
        return $numero->formato()->clave() === FormatoNuevo::CLAVE ? TipoOblea::Definitiva : TipoOblea::Historica;
    }
}
