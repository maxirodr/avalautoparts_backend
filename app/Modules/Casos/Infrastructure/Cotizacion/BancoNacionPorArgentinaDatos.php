<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Cotizacion;

use App\Modules\Casos\Domain\Ports\FuenteDeCotizacion;
use App\Modules\Casos\Domain\ValueObjects\ValorDelDolar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * El dólar billete del Banco Nación por el servicio público de ArgentinaDatos ("oficial"), que guarda el histórico por
 * día. Cotejado con la página del banco el 21-dic-2026: mismo valor de compra y de venta. No recibe datos nuestros.
 */
final class BancoNacionPorArgentinaDatos implements FuenteDeCotizacion
{
    public function delDia(CarbonImmutable $dia): ?ValorDelDolar
    {
        $fecha = $dia->format('Y/m/d');

        try {
            $respuesta = Http::acceptJson()->connectTimeout(5)->timeout(10)->get(config()->string('casos.cotizacion.url')."/{$fecha}");
        } catch (ConnectionException) {
            Log::warning('La fuente de la cotización del dólar no responde.', ['fecha' => $fecha]);

            return null;
        }

        if ($respuesta->status() === 404) {
            return null;
        }

        $compra = $respuesta->json('compra');
        $venta = $respuesta->json('venta');

        if (! $respuesta->successful() || $respuesta->json('fecha') !== $dia->toDateString() || ! is_numeric($compra) || ! is_numeric($venta)) {
            Log::warning('La fuente de la cotización del dólar respondió algo inesperado.', ['fecha' => $fecha, 'estado' => $respuesta->status()]);

            return null;
        }

        try {
            return new ValorDelDolar(number_format((float) $compra, 4, '.', ''), number_format((float) $venta, 4, '.', ''));
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
