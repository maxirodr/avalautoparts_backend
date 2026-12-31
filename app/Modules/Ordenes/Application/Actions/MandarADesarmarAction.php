<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Application\Services\Encaminamiento;
use App\Modules\Ordenes\Application\Services\PedidosDeMovimiento;
use App\Modules\Ordenes\Application\Services\ReglasDelPedido;
use App\Modules\Ordenes\Domain\Enums\AreaDesarme;
use App\Modules\Ordenes\Domain\Enums\EstadoEnvioADesarme;
use App\Modules\Ordenes\Domain\Models\EnvioADesarme;
use App\Modules\Ordenes\Events\VehiculoMandadoADesarmar;
use App\Modules\Stock\Contracts\SituacionDelVehiculo;
use App\Modules\Stock\Contracts\SituacionDeVehiculos;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Logística manda un vehículo al desarme de interior (§6.1, D-305), «con el pedido a las grúas si hace falta»: si el
 * vehículo no está donde se hace ese desarme, queda esperando y genera el pedido de movimiento —el mismo, uno solo,
 * que generan las órdenes (§6.5)—; si ya está ahí, queda cumplido en el momento. Del vehículo partido se manda una
 * parte. Mandarlo dos veces no hace nada nuevo.
 */
final readonly class MandarADesarmarAction
{
    public function __construct(
        private ReglasDelPedido $reglas,
        private SituacionDeVehiculos $situaciones,
        private Encaminamiento $encaminamiento,
        private PedidosDeMovimiento $movimientos,
    ) {}

    public function execute(int $casoId, ?string $estructuraUuid, ?string $nota, Actor $actor): EnvioADesarme
    {
        $nota = $nota === null || trim($nota) === '' ? null : trim($nota);

        try {
            return DB::transaction(fn (): EnvioADesarme => $this->mandar($casoId, $estructuraUuid, $nota, $actor));
        } catch (UniqueConstraintViolationException) {
            // Dos personas lo mandaron a la vez: es ese mismo envío (uk_envios_a_desarme_abierto).
            return EnvioADesarme::query()->where('caso_id', $casoId)->where('estado', EstadoEnvioADesarme::Pendiente->value)->latest('id')->firstOrFail();
        }
    }

    private function mandar(int $casoId, ?string $estructuraUuid, ?string $nota, Actor $actor): EnvioADesarme
    {
        $this->reglas->vehiculoQueSeDesarma($casoId);
        $situacion = $this->situaciones->de([$casoId])[$casoId];
        $estructuraId = $this->parte($situacion, $estructuraUuid);
        if ($situacion->compactacionDe($estructuraId) !== null) {
            throw new ReglaDeNegocioException('vehiculo_para_compactar', ReglasDelPedido::PARA_COMPACTAR);
        }

        $pendiente = EnvioADesarme::query()->where('caso_id', $casoId)->where('estructura_id', $estructuraId)
            ->where('estado', EstadoEnvioADesarme::Pendiente->value)->lockForUpdate()->first();
        if ($pendiente !== null) {
            return $pendiente;
        }

        $ubicacionId = (int) $this->encaminamiento->dondeEsta($casoId, $estructuraId)->ubicacionId;
        $yaEstaAhi = $this->encaminamiento->seDesarmaAhi($ubicacionId, AreaDesarme::Interior);
        $envio = EnvioADesarme::query()->create([
            'caso_id' => $casoId,
            'estructura_id' => $estructuraId,
            'estado' => $yaEstaAhi ? EstadoEnvioADesarme::Cumplido : EstadoEnvioADesarme::Pendiente,
            'origen_ubicacion_id' => $ubicacionId,
            'destino_ubicacion_id' => $yaEstaAhi ? $ubicacionId : null,
            'nota' => $nota,
            'cerrado_at' => $yaEstaAhi ? CarbonImmutable::now() : null,
            'cerrado_por' => $yaEstaAhi ? $actor->userId() : null,
            'created_by' => $actor->userId(),
        ]);
        $this->movimientos->sincronizar($casoId, AreaDesarme::Interior, $estructuraId, $actor->userId());

        event(new VehiculoMandadoADesarmar($envio->id, $envio->uuid, $casoId, $estructuraId, $actor->userId()));

        return $envio;
    }

    private function parte(SituacionDelVehiculo $situacion, ?string $estructuraUuid): ?int
    {
        if ($estructuraUuid === null) {
            return ! $situacion->estaPartido() ? null
                : throw new ReglaDeNegocioException('vehiculo_partido', 'Ese vehículo está partido: elegí si mandás el chasis o la cabina.');
        }

        $parte = $situacion->parte($estructuraUuid)
            ?? throw new ReglaDeNegocioException('estructura_de_otro_vehiculo', 'Esa parte no es de ese vehículo. Volvé a abrir la pantalla.');
        if (! $parte->guardada) {
            throw new ReglaDeNegocioException('estructura_ya_no_esta', 'Esa parte del vehículo ya no está (se compactó o se vendió).');
        }

        return $parte->id;
    }
}
