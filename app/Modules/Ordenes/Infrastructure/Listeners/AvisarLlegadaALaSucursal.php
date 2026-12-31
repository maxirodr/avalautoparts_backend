<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Ordenes\Domain\Enums\EstadoOrden;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Stock\Contracts\PiezasParaDesarmar;
use App\Modules\Stock\Events\PiezaRecibidaEnDestino;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * «Llegó a tu sucursal» (§6.5, E2-ORD-10): cuando la pieza de una orden lista llega con su remito a la sucursal donde
 * se retira, el vendedor que la pidió se entera; si el trámite todavía no la habilitó, el aviso lo dice. Una vez por
 * orden: la marca `llego_a_sucursal_at` hace que un evento repetido no avise de nuevo.
 */
final readonly class AvisarLlegadaALaSucursal implements ShouldHandleEventsAfterCommit
{
    public const string TIPO = 'orden_llego_a_sucursal';

    public function __construct(
        private Avisador $avisador,
        private PiezasParaDesarmar $piezas,
        private CatalogoPiezas $catalogo,
        private Ubicaciones $ubicaciones,
    ) {}

    public function handle(PiezaRecibidaEnDestino $evento): void
    {
        $pieza = $this->piezas->porUuid($evento->piezaUuid);
        if ($pieza === null) {
            return;
        }

        $orden = OrdenDesarme::query()
            ->where('pieza_id', $pieza->id)
            ->where('estado', EstadoOrden::Lista->value)
            ->where('sucursal_retiro_id', $evento->ubicacionId)
            ->whereNull('llego_a_sucursal_at')
            ->latest('lista_at')->first();
        if ($orden === null) {
            return;
        }

        $marcadas = OrdenDesarme::query()->whereKey($orden->id)->whereNull('llego_a_sucursal_at')
            ->update(['llego_a_sucursal_at' => CarbonImmutable::now()]);
        if ($marcadas !== 1) {
            return;
        }

        $nombre = mb_strtolower($this->catalogo->porId($orden->pieza_catalogo_id)->descripcion ?? 'la pieza');
        $sucursal = $this->ubicaciones->porId($evento->ubicacionId)->nombre ?? 'tu sucursal';
        $pendiente = $pieza->habilitada ? '' : ' Todavía no se puede entregar: el trámite no la habilitó.';

        $this->avisador->avisar(new AvisoParaPersonas(
            tipo: self::TIPO,
            titulo: 'Llegó a tu sucursal',
            cuerpo: "Llegó a {$sucursal}: {$nombre}.{$pendiente}",
            userIds: [$orden->vendedor_id],
            idempotencyKey: self::TIPO.":{$orden->uuid}",
            sujeto: new SujetoDelAviso('orden_desarme', $orden->uuid),
        ));
    }
}
