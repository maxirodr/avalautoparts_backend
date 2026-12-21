<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Actions;

use App\Modules\Casos08\Application\Data\Comprobante;
use App\Modules\Casos08\Application\Data\PasoDeExencion;
use App\Modules\Casos08\Application\Services\Expediente08;
use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Modules\Casos08\Domain\Models\CuotaExenta;
use App\Modules\Casos08\Domain\Models\ExencionPatente;
use App\Modules\Casos08\Domain\Models\PasoExencion;
use App\Shared\Exceptions\ReglaDeNegocioException;

/** La exención de patentes del ente provincial (§6.11): cada paso con su fecha y su correo, y el control de que impacte. */
final readonly class ExencionDePatentesAction
{
    public function __construct(private Expediente08 $expedientes) {}

    public function registrarPaso(string $casoUuid, PasoDeExencion $paso, Comprobante $correo, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($casoUuid, $paso, $correo, $actorId): void {
            $exencion = $this->exencion($e);

            if ($exencion->estado === EstadoExencion::Resuelta || $paso->paso === EstadoExencion::PorSolicitar) {
                throw new ReglaDeNegocioException('exencion_resuelta', 'Ese paso no corresponde: la exención ya está resuelta o todavía no se presentó.');
            }

            if ($exencion->estado === EstadoExencion::PorSolicitar && $paso->paso !== EstadoExencion::Presentada) {
                throw new ReglaDeNegocioException('exencion_sin_presentar', 'Primero registrá la presentación, con su número de trámite.');
            }

            PasoExencion::query()->create([
                'exencion_id' => $exencion->id,
                'paso' => $paso->paso,
                'fecha' => $paso->fecha,
                'archivo_id' => $this->expedientes->guardar($casoUuid, $correo, $actorId),
                'created_by' => $actorId,
            ]);
            $exencion->update([
                'estado' => $paso->paso,
                'numero_tramite' => $paso->numeroTramite ?? $exencion->numero_tramite,
                'fecha_estimada_respuesta' => $paso->fechaEstimada ?? $exencion->fecha_estimada_respuesta,
                'expediente' => $paso->expediente ?? $exencion->expediente,
                'updated_by' => $actorId,
            ]);
        });
    }

    /**
     * El beneficio viene repartido en varias cuotas: se suman para ver si cierra con lo que tenía que dar. Lo esperado
     * lo carga administración; sin ese dato no se dice que cierra ni que no.
     *
     * @param  array<string, int>  $cuotas  cuota => importe exento en centavos
     */
    public function controlarCuotas(string $casoUuid, array $cuotas, ?int $sumaEsperada, int $actorId): void
    {
        $this->expedientes->trabajar($casoUuid, function (Caso08 $e) use ($cuotas, $sumaEsperada, $actorId): void {
            $exencion = $this->exencion($e);
            CuotaExenta::query()->where('exencion_id', $exencion->id)->delete();

            foreach ($cuotas as $cuota => $importe) {
                CuotaExenta::query()->create(['exencion_id' => $exencion->id, 'cuota' => (string) $cuota, 'importe_exento' => $importe]);
            }

            $suma = array_sum($cuotas);
            $exencion->update([
                'suma_esperada' => $sumaEsperada,
                'suma_otorgada' => $suma,
                'cierra' => $sumaEsperada === null ? null : $suma >= $sumaEsperada,
                'updated_by' => $actorId,
            ]);
        });
    }

    private function exencion(Caso08 $e): ExencionPatente
    {
        return $e->exencion ?? throw new ReglaDeNegocioException('sin_exencion', 'Este vehículo no tiene exención: solo la da el ente provincial, desde que está a nombre de Aval.');
    }
}
