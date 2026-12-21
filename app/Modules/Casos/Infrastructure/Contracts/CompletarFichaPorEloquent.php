<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Contracts\CompletarFicha;
use App\Modules\Casos\Contracts\DatosDeLaPlanilla;
use App\Modules\Casos\Contracts\DiferenciaConLaFicha;
use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FormularioBaja;
use App\Modules\Casos\Domain\Models\Vehiculo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class CompletarFichaPorEloquent implements CompletarFicha
{
    public function diferencias(int $casoId, DatosDeLaPlanilla $planilla): array
    {
        return [
            ...$this->comparar($this->formulario($casoId), $this->delFormulario($planilla)),
            ...$this->comparar(Vehiculo::query()->where('caso_id', $casoId)->first(), $this->delVehiculo($planilla)),
        ];
    }

    public function completar(int $casoId, DatosDeLaPlanilla $planilla, ?int $actorId): void
    {
        DB::transaction(function () use ($casoId, $planilla, $actorId): void {
            $caso = Caso::query()->whereKey($casoId)->lockForUpdate()->firstOrFail();
            $delFormulario = $this->delFormulario($planilla);
            $formulario = $this->formulario($casoId);
            $tipo = $caso->tipo_caso?->tipoFormulario();

            if ($formulario === null && $tipo !== null && $delFormulario !== []) {
                $formulario = new FormularioBaja(['caso_id' => $casoId, 'parte' => ParteFormulario::Vehiculo, 'tipo' => $tipo, 'created_by' => $actorId]);
            }

            $this->rellenar($formulario, $delFormulario, $actorId);
            $this->rellenar(Vehiculo::query()->where('caso_id', $casoId)->lockForUpdate()->first(), $this->delVehiculo($planilla), $actorId);
        });
    }

    private function formulario(int $casoId): ?FormularioBaja
    {
        return FormularioBaja::query()->where(['caso_id' => $casoId, 'parte' => ParteFormulario::Vehiculo])->first();
    }

    /** @return array<string, string> */
    private function delFormulario(DatosDeLaPlanilla $planilla): array
    {
        return $this->conDato([
            'numero_certificado_baja' => $planilla->certificadoBaja,
            'numero_control' => $planilla->numeroControl,
            'numero_tramite' => $planilla->numeroTramite,
        ], 30);
    }

    /** @return array<string, string> */
    private function delVehiculo(DatosDeLaPlanilla $planilla): array
    {
        return $this->conDato([
            'anio' => preg_match('/^(19|20)\d{2}$/', (string) $planilla->anio) === 1 ? $planilla->anio : null,
            'marca_motor' => $planilla->marcaMotor,
            'numero_motor' => $planilla->numeroMotor,
            'marca_chasis' => $planilla->marcaChasis,
            'numero_chasis' => $planilla->numeroChasis,
        ], 40);
    }

    /**
     * @param  array<string, string|null>  $datos
     * @return array<string, string>
     */
    private function conDato(array $datos, int $maximo): array
    {
        return array_filter($datos, static fn (?string $dato): bool => $dato !== null && trim($dato) !== '' && mb_strlen($dato) <= $maximo);
    }

    /**
     * @param  array<string, string>  $datos
     * @return list<DiferenciaConLaFicha>
     */
    private function comparar(?Model $ficha, array $datos): array
    {
        $diferencias = [];
        foreach ($datos as $campo => $enLaPlanilla) {
            $enLaFicha = trim((string) $ficha?->getAttribute($campo));
            if ($enLaFicha !== '' && self::clave($enLaFicha) !== self::clave($enLaPlanilla)) {
                $diferencias[] = new DiferenciaConLaFicha($campo, $enLaFicha, $enLaPlanilla);
            }
        }

        return $diferencias;
    }

    /** @param  array<string, string>  $datos */
    private function rellenar(?Model $ficha, array $datos, ?int $actorId): void
    {
        $vacios = array_filter($datos, static fn (string $campo): bool => trim((string) $ficha?->getAttribute($campo)) === '', ARRAY_FILTER_USE_KEY);

        if ($ficha !== null && $vacios !== []) {
            $ficha->forceFill([...$vacios, 'updated_by' => $actorId])->save();
        }
    }

    /** Espacios, guiones, puntos, mayúsculas y ceros de adelante no hacen una diferencia. */
    private static function clave(string $dato): string
    {
        return ltrim((string) preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($dato)), '0');
    }
}
