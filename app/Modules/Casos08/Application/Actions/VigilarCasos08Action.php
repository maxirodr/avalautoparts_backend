<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Actions;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos\Contracts\CircuitoDel08;
use App\Modules\Casos08\Application\Queries\Casos08Query;
use App\Modules\Casos08\Application\Services\PlazosDel08;
use App\Modules\Casos08\Contracts\Casos08Parametro;
use App\Modules\Casos08\Contracts\Casos08Permiso;
use App\Modules\Casos08\Domain\Enums\Camino;
use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use App\Modules\Casos08\Domain\Enums\Pendiente;
use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Modules\Identidad\Contracts\DirectorioDePersonas;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Lo que hoy se reclama de memoria (§6.11): la espera que se vence, las dos demoras, el ente que no contesta, la
 * exención que no suma y la cuota por vencer. Cada aviso sale una sola vez; el plazo sin cargar no avisa.
 */
final readonly class VigilarCasos08Action
{
    public function __construct(
        private Casos08Query $casos,
        private PlazosDel08 $plazos,
        private CircuitoDel08 $circuito,
        private DirectorioDePersonas $personas,
        private Avisador $avisador,
    ) {}

    /** En una transacción: si el aviso no se puede registrar, la espera no queda marcada como vencida sin que nadie se entere. */
    public function execute(): int
    {
        return DB::transaction(fn (): int => $this->vigilar());
    }

    private function vigilar(): int
    {
        $hoy = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->toDateString();
        $avisos = [...$this->esperas($hoy), ...$this->demoras($hoy), ...$this->exenciones($hoy), ...$this->cuotas($hoy)];
        $destinatarios = $this->personas->conPermiso(Casos08Permiso::Gestionar->value);

        if ($avisos === [] || $destinatarios === []) {
            return 0;
        }

        $resumenes = $this->circuito->resumenes(array_values(array_unique(array_column($avisos, 0))));

        foreach ($avisos as [$casoId, $tipo, $titulo, $cuerpo, $clave]) {
            $caso = $resumenes[$casoId];
            $this->avisador->avisar(new AvisoParaPersonas(
                tipo: $tipo,
                titulo: $titulo,
                cuerpo: self::nombre($caso).": {$cuerpo}",
                userIds: $destinatarios,
                idempotencyKey: "{$tipo}:{$caso->uuid}:{$clave}",
                sujeto: new SujetoDelAviso('caso', $caso->uuid),
            ));
        }

        return count($avisos);
    }

    /** @return list<array{int, string, string, string, string}> */
    private function esperas(string $hoy): array
    {
        $dias = $this->plazos->dias(Casos08Parametro::EsperaDias);

        if ($dias !== null) {
            // Los que empezaron a esperar antes de que el plazo estuviera cargado.
            Caso08::query()->where('camino', Camino::Espera->value)->whereNull('espera_vence_at')->whereNotNull('espera_desde')->get()
                ->each(static fn (Caso08 $e): bool => $e->update(['espera_vence_at' => $e->espera_desde?->copy()->addDays($dias)]));
        }

        $avisos = [];
        foreach ($this->casos->abiertos(Pendiente::EnEspera)->where('espera_vence_at', '<', $hoy)->get() as $e) {
            // Vencido sin venderlo: queda marcado para transferir a nombre de Aval y autofacturar.
            $e->update(['camino' => Camino::Largo, 'a_autofacturar' => true]);
            $avisos[] = [$e->caso_id, 'casos08_espera_vencida', 'Se venció la espera de un 08', 'pasó el plazo sin venderse. Hay que transferirlo a nombre de Aval y autofacturar.', '1'];
        }

        return $avisos;
    }

    /** @return list<array{int, string, string, string, string}> */
    private function demoras(string $hoy): array
    {
        $avisos = [];
        $sinVender = $this->plazos->dias(Casos08Parametro::DemoraAvalVentaDias);
        $sinTransferir = $this->plazos->dias(Casos08Parametro::DemoraVentaTransferenciaDias);

        if ($sinVender !== null) {
            foreach ($this->casos->abiertos(Pendiente::Vender)->get() as $e) {
                $desde = $e->transferencias->firstWhere('tipo', TipoTransferencia::AAval)?->fecha;
                if ($desde !== null && $desde->copy()->addDays($sinVender)->toDateString() < $hoy) {
                    $avisos[] = [$e->caso_id, 'casos08_sin_vender', 'Un 08 lleva demasiado sin venderse', "está a nombre de Aval desde el {$desde->format('d/m/Y')} y todavía no se vendió.", '1'];
                }
            }
        }

        if ($sinTransferir !== null) {
            foreach ($this->casos->abiertos(Pendiente::TransferirAlCliente)->get() as $e) {
                if ($e->venta_fecha !== null && $e->venta_fecha->copy()->addDays($sinTransferir)->toDateString() < $hoy) {
                    $avisos[] = [$e->caso_id, 'casos08_sin_transferir', 'El cliente todavía no transfirió un 08', "se vendió el {$e->venta_fecha->format('d/m/Y')} a {$e->venta_cliente} y sigue a nombre de Aval.", '1'];
                }
            }
        }

        return $avisos;
    }

    /** @return list<array{int, string, string, string, string}> */
    private function exenciones(string $hoy): array
    {
        $avisos = [];
        foreach ($this->casos->abiertos()->whereHas('exencion')->get() as $e) {
            $x = $e->exencion;
            if ($x === null) {
                continue;
            }

            if ($x->estado !== EstadoExencion::Resuelta && $x->fecha_estimada_respuesta !== null && $x->fecha_estimada_respuesta->toDateString() < $hoy) {
                $fecha = $x->fecha_estimada_respuesta;
                $avisos[] = [$e->caso_id, 'casos08_exencion_demorada', 'El ente no contestó la exención a tiempo', "la respuesta del trámite {$x->numero_tramite} estaba prevista para el {$fecha->format('d/m/Y')}.", $fecha->toDateString()];
            }

            if ($x->cierra === false) {
                $avisos[] = [$e->caso_id, 'casos08_exencion_no_cierra', 'La exención de patentes no suma lo esperado', 'las cuotas exentas suman '.self::enCuotas($x->suma_centesimas).': puede estar mal otorgada.', (string) $x->suma_centesimas];
            }
        }

        return $avisos;
    }

    /** @return list<array{int, string, string, string, string}> */
    private function cuotas(string $hoy): array
    {
        $dias = $this->plazos->dias(Casos08Parametro::CuotaPatenteAvisoDiasAntes);

        if ($dias === null) {
            return [];
        }

        $limite = CarbonImmutable::parse($hoy)->addDays($dias)->toDateString();
        $avisos = [];
        foreach ($this->casos->abiertos(Pendiente::CuotaImpaga)->get() as $e) {
            foreach ($e->cuotas as $cuota) {
                if ($cuota->pagada_at === null && $cuota->vence_el->toDateString() <= $limite) {
                    $avisos[] = [$e->caso_id, 'casos08_cuota_por_vencer', 'Vence una cuota de patente', "la cuota {$cuota->periodo} ({$cuota->ente->etiqueta()}) vence el {$cuota->vence_el->format('d/m/Y')}.", $cuota->uuid];
                }
            }
        }

        return $avisos;
    }

    private static function enCuotas(int $centesimas): string
    {
        return rtrim(rtrim(number_format($centesimas / 100, 2, ',', '.'), '0'), ',');
    }

    private static function nombre(CasoResumen $caso): string
    {
        return trim("RP {$caso->rp} {$caso->dominio}");
    }
}
