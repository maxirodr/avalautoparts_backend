<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Domain\Models\CotizacionDolar;
use App\Modules\Casos\Domain\Ports\FuenteDeCotizacion;
use App\Modules\Casos\Domain\ValueObjects\ValorDelDolar;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;

/**
 * La cotización del día del pago (§6.1, DN-02): la del Banco Nación; si ese día no es hábil, la del último hábil
 * anterior, marcada; si la fuente no la da, queda pendiente. Nunca se inventa un valor.
 */
final readonly class CotizacionDelPago
{
    public const string AUTOMATICA = 'automatica';

    public const string DIA_HABIL_ANTERIOR = 'dia_habil_anterior';

    public const string MANUAL = 'manual';

    public function __construct(
        private FuenteDeCotizacion $fuente,
        private CalendarioHabil $calendario,
    ) {}

    /** @return array{CotizacionDolar, string}|null la cotización y su origen; null = pendiente */
    public function del(CarbonImmutable $fechaPago): ?array
    {
        $pago = CarbonImmutable::parse($fechaPago->toDateString(), CalendarioHabil::ZONA_HORARIA);
        $dia = $pago;

        while (! $this->calendario->esHabil($dia)) {
            $dia = $dia->subDay();
        }

        $origen = $dia->equalTo($pago) ? self::AUTOMATICA : self::DIA_HABIL_ANTERIOR;
        $guardada = CotizacionDolar::query()->whereDate('fecha', $dia->toDateString())->where('fuente', CotizacionDolar::BANCO_NACION)->first();

        if ($guardada !== null) {
            return [$guardada, $origen];
        }

        $valor = $this->fuente->delDia($dia);

        return $valor === null ? null : [$this->guardar($dia, CotizacionDolar::BANCO_NACION, $valor, null), $origen];
    }

    /** @return array{CotizacionDolar, string} */
    public function manual(CarbonImmutable $fechaPago, ValorDelDolar $valor, int $actorId): array
    {
        return [$this->guardar($fechaPago, CotizacionDolar::MANUAL, $valor, $actorId), self::MANUAL];
    }

    private function guardar(CarbonImmutable $dia, string $fuente, ValorDelDolar $valor, ?int $actorId): CotizacionDolar
    {
        CotizacionDolar::query()->upsert([[
            'fecha' => $dia->toDateString(), 'fuente' => $fuente, 'compra' => $valor->compra, 'venta' => $valor->venta,
            'obtenida_at' => now(), 'created_by' => $actorId,
        ]], ['fecha', 'fuente'], ['compra', 'venta', 'obtenida_at', 'created_by']);

        return CotizacionDolar::query()->whereDate('fecha', $dia->toDateString())->where('fuente', $fuente)->firstOrFail();
    }
}
