<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Contracts\TramiteDeLasPiezas;
use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\Costo04c;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Rules\DocumentosFaltantes;

/**
 * «Al cargarse la constancia de compactación el caso pasa al histórico, salvo que quede algo abierto (impago, factura
 * sin cargar, trámite de las piezas sin finalizar): en ese caso sigue a la vista hasta cerrarse, como hoy» (§6.4).
 * Se evalúa cada vez que se carga la constancia o se cierra uno de esos pendientes, dentro de la transacción de quien
 * llama. Evaluarlo de más no cambia nada.
 */
final readonly class PaseAlHistorico
{
    public const string CONSTANCIA = 'constancia_compactacion';

    public const string MOTIVO = 'Se compactó: tiene la constancia cargada y no le queda nada abierto';

    public const string IMPAGO = 'impago';

    public const string FACTURA = 'factura_sin_cargar';

    public const string TRAMITE = 'tramite_sin_finalizar';

    public function __construct(
        private CambioDeEstadoCaso $estados,
        private PapelesDelCaso $papeles,
        private TramiteDeLasPiezas $tramites,
    ) {}

    public function evaluar(Caso $caso, ?int $actorId): void
    {
        if ($caso->estado !== CasoEstado::Activo || ! $this->tieneLaConstancia($caso) || $this->pendientes($caso) !== []) {
            return;
        }

        $caso->historico_at = now();
        $this->estados->aplicar($caso, CasoEstado::Historico, $actorId, self::MOTIVO);
    }

    /** @return list<string> lo que sigue abierto y lo deja a la vista */
    public function pendientes(Caso $caso): array
    {
        $caso->load(['documentos.tipoDocumento', 'compania', 'facturas']);
        // El 04C sin costo no tiene nada que pagar ni factura que esperar (§6.1).
        $sinCosto = $caso->tipo_caso === TipoCaso::Baja04c && $caso->compania?->costo_04c === Costo04c::SinCosto;
        $faltan = array_column($this->papeles->faltantes($caso), 'codigo');

        return array_values(array_filter([
            $caso->estado_pago !== EstadoPago::Pagado && ! $sinCosto ? self::IMPAGO : null,
            in_array(DocumentosFaltantes::FACTURA_PROVEEDOR, $faltan, true) ? self::FACTURA : null,
            $this->tramites->sinFinalizar($caso->id) ? self::TRAMITE : null,
        ]));
    }

    private function tieneLaConstancia(Caso $caso): bool
    {
        return $caso->documentos()->whereHas('tipoDocumento', static fn ($tipo) => $tipo->where('codigo', self::CONSTANCIA))->exists();
    }
}
