<?php

declare(strict_types=1);

namespace App\Shared\Secuencias;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Numeradores correlativos sin huecos (modelo de datos §4.1 y §7.1): el RP, las órdenes de traslado, las bateas,
 * las órdenes de pago. Se toma el siguiente **dentro de la transacción** del alta, con `FOR UPDATE`: dos altas a la
 * vez se serializan y, si el alta se deshace, el número vuelve (no es un AUTO_INCREMENT, que deja huecos).
 */
final class Secuencias
{
    /** El siguiente número, ya reservado. Solo dentro de una transacción. */
    public function siguiente(string $nombre): int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException("La secuencia [{$nombre}] solo se toma dentro de la transacción del alta.");
        }

        DB::table('secuencias')->insertOrIgnore([
            'nombre' => $nombre, 'ultimo_valor' => 0, 'valor_inicial' => 0, 'updated_at' => now(),
        ]);

        $ultimo = (int) DB::table('secuencias')->where('nombre', $nombre)->lockForUpdate()->value('ultimo_valor');
        $siguiente = $ultimo + 1;

        DB::table('secuencias')->where('nombre', $nombre)->update(['ultimo_valor' => $siguiente, 'updated_at' => now()]);

        return $siguiente;
    }

    /** El que saldría ahora, para mostrar (no reserva nada: el borrador no consume números). */
    public function proximo(string $nombre): int
    {
        return (int) (DB::table('secuencias')->where('nombre', $nombre)->value('ultimo_valor') ?? 0) + 1;
    }

    /**
     * "Desde qué número sigue" el día de corte (§10): el próximo que se entregue será `$desde`.
     * No puede ir para atrás: un número ya entregado no se vuelve a dar.
     */
    public function continuarDesde(string $nombre, int $desde): void
    {
        DB::transaction(function () use ($nombre, $desde): void {
            DB::table('secuencias')->insertOrIgnore([
                'nombre' => $nombre, 'ultimo_valor' => 0, 'valor_inicial' => 0, 'updated_at' => now(),
            ]);
            $ultimo = (int) DB::table('secuencias')->where('nombre', $nombre)->lockForUpdate()->value('ultimo_valor');

            if ($desde - 1 < $ultimo) {
                throw new LogicException("La secuencia [{$nombre}] ya entregó el {$ultimo}: no puede seguir desde {$desde}.");
            }

            DB::table('secuencias')->where('nombre', $nombre)
                ->update(['ultimo_valor' => $desde - 1, 'valor_inicial' => $desde, 'updated_at' => now()]);
        });
    }
}
