<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Application\Queries;

use App\Modules\Casos08\Application\Services\PlazosDel08;
use App\Modules\Casos08\Contracts\Casos08Parametro;
use App\Modules\Casos08\Domain\Enums\Camino;
use App\Modules\Casos08\Domain\Enums\EntePatente;
use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use App\Modules\Casos08\Domain\Enums\Pendiente;
use App\Modules\Casos08\Domain\Enums\TipoTenencia;
use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Shared\Calendario\CalendarioHabil;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** Los 08 abiertos y qué le falta a cada uno (§6.11). Primero los pendientes de transferir a nombre de Aval. */
final readonly class Casos08Query
{
    public const array RELACIONES = [
        'archivoVenta', 'transferencias.archivo', 'compras.archivo', 'tramites.archivo', 'exencion.pasos.archivo', 'exencion.cuotas',
        'tenencias.seguros.archivo', 'cuotas.archivoPago', 'multas.archivo', 'denuncia.archivo', 'decididoDesarmarPor:id,name',
    ];

    public function __construct(private PlazosDel08 $plazos) {}

    /** @return Builder<Caso08> */
    public function abiertos(?Pendiente $pendiente = null): Builder
    {
        $q = Caso08::query()->with(self::RELACIONES)->whereNull('cerrado_at')->whereNull('decidido_desarmar_at');

        if ($pendiente !== null) {
            $this->aplicar($q, $pendiente);
        }

        return $q
            ->orderByRaw('(camino = ? AND NOT EXISTS (SELECT 1 FROM transferencias_08 t WHERE t.caso_id = casos_08.caso_id)) DESC', [Camino::Largo->value])
            ->orderByDesc('caso_id');
    }

    /** @return array<string, int> cuántos hay de cada pendiente */
    public function resumen(): array
    {
        $total = [];
        foreach (Pendiente::cases() as $pendiente) {
            $q = Caso08::query()->whereNull('cerrado_at')->whereNull('decidido_desarmar_at');
            $this->aplicar($q, $pendiente);
            $total[$pendiente->value] = $q->count();
        }

        return $total;
    }

    /** @param  Builder<Caso08>  $q */
    private function aplicar(Builder $q, Pendiente $pendiente): void
    {
        match ($pendiente) {
            Pendiente::DeterminarFactura => $q->whereNull('camino'),
            Pendiente::EnEspera => $q->where('camino', Camino::Espera->value),
            Pendiente::TransferirAAval => $this->sin($q->where('camino', Camino::Largo->value), TipoTransferencia::AAval),
            Pendiente::Vender => $this->con($q->whereNull('venta_fecha'), TipoTransferencia::AAval),
            Pendiente::TransferirAlCliente => $this->sin($this->con($q->whereNotNull('venta_fecha'), TipoTransferencia::AAval), TipoTransferencia::ACliente),
            Pendiente::TramiteImpositivo => $q->whereHas('tramites', static fn (Builder $t): Builder => $t->whereNull('fecha')),
            Pendiente::SolicitarExencion => $q->whereHas('exencion', static fn (Builder $x): Builder => $x->where('estado', EstadoExencion::PorSolicitar->value)),
            Pendiente::ExencionSinResolver => $q->whereHas('exencion', static fn (Builder $x): Builder => $x->whereIn('estado', [EstadoExencion::Presentada->value, EstadoExencion::DerivadaExpediente->value])),
            Pendiente::ExencionNoCierra => $q->whereHas('exencion', static fn (Builder $x): Builder => $x->where('cierra', false)),
            Pendiente::Mantenimiento => $this->enMantenimiento($q),
            Pendiente::Estadia, Pendiente::Flota => $q->whereHas('tenencias', static fn (Builder $t): Builder => $t->whereNull('hasta')
                ->where('tipo', $pendiente === Pendiente::Flota ? TipoTenencia::Flota->value : TipoTenencia::Estadia->value)),
            Pendiente::CuotaImpaga => $q->whereHas('cuotas', static fn (Builder $c): Builder => $c->whereNull('pagada_at')),
            Pendiente::DenunciaDeVenta => $q->whereNotNull('venta_fecha')->whereDoesntHave('denuncia')
                ->where(fn (Builder $d): Builder => $this->plazos->denunciaSiempre()
                    ? $d->whereNull('denuncia_requerida')->orWhere('denuncia_requerida', true)
                    : $d->where('denuncia_requerida', true)),
        };
    }

    /**
     * A nombre de Aval y sin exención que lo cubra: la municipalidad no la da, y la de la provincia dura lo configurado.
     *
     * @param  Builder<Caso08>  $q
     */
    private function enMantenimiento(Builder $q): void
    {
        $dias = $this->plazos->dias(Casos08Parametro::ExencionDias) ?? 0;
        $hasta = CarbonImmutable::now(CalendarioHabil::ZONA_HORARIA)->subDays($dias)->toDateString();

        $this->sin($q, TipoTransferencia::ACliente)
            ->whereHas('transferencias', static fn (Builder $t): Builder => $t->where('tipo', TipoTransferencia::AAval->value))
            ->where(static fn (Builder $m): Builder => $m->where('patente_ente', EntePatente::Municipio->value)
                ->orWhereHas('transferencias', static fn (Builder $t): Builder => $t->where('tipo', TipoTransferencia::AAval->value)->where('fecha', '<', $hasta)));
    }

    /**
     * @param  Builder<Caso08>  $q
     * @return Builder<Caso08>
     */
    private function con(Builder $q, TipoTransferencia $tipo): Builder
    {
        return $q->whereHas('transferencias', static fn (Builder $t): Builder => $t->where('tipo', $tipo->value));
    }

    /**
     * @param  Builder<Caso08>  $q
     * @return Builder<Caso08>
     */
    private function sin(Builder $q, TipoTransferencia $tipo): Builder
    {
        return $q->whereDoesntHave('transferencias', static fn (Builder $t): Builder => $t->where('tipo', $tipo->value));
    }
}
