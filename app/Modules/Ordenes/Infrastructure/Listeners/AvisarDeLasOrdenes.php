<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Infrastructure\Listeners;

use App\Modules\Avisos\Contracts\Avisador;
use App\Modules\Avisos\Contracts\AvisoParaPersonas;
use App\Modules\Avisos\Contracts\SujetoDelAviso;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Ordenes\Events\ConsultaBuscadorRespondida;
use App\Modules\Ordenes\Events\OrdenDemorada;
use App\Modules\Ordenes\Events\OrdenDesarmeCompletada;
use App\Modules\Ordenes\Events\OrdenDesarmePedida;
use App\Modules\Ordenes\Events\OrdenReasignada;
use App\Modules\Ordenes\Events\OrdenRechazada;
use App\Modules\Tramites\Contracts\CatalogoPiezas;
use App\Shared\Etiquetas\EtiquetasEstado;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Los avisos del módulo (C.0 «Avisos del sistema», §6.5): al vendedor, cuando el buscador le contesta, cuando su pieza
 * está lista, cuando se la rechazan con el motivo y cuando lleva demasiado tiempo esperando; a la persona puntual,
 * cuando le dirigen o le pasan una orden.
 */
final readonly class AvisarDeLasOrdenes implements ShouldHandleEventsAfterCommit
{
    public const string RESPONDIDA = 'consulta_respondida';

    public const string LISTA = 'orden_lista';

    public const string RECHAZADA = 'orden_rechazada';

    public const string DIRIGIDA = 'orden_dirigida';

    public const string DEMORADA = 'orden_demorada';

    public function __construct(
        private Avisador $avisador,
        private CatalogoPiezas $catalogo,
        private EtiquetasEstado $etiquetas,
    ) {}

    public function alResponderse(ConsultaBuscadorRespondida $evento): void
    {
        $consulta = ConsultaBuscador::query()->findOrFail($evento->consultaId);

        $this->avisar(self::RESPONDIDA, 'Te respondieron una consulta', "El buscador respondió tu consulta por {$this->pieza($consulta->pieza_catalogo_id)}.", $consulta->vendedor_id, 'consulta_buscador', $consulta->uuid);
    }

    public function alPedirse(OrdenDesarmePedida $evento): void
    {
        $orden = OrdenDesarme::query()->findOrFail($evento->ordenId);
        if ($orden->dirigida_a === null) {
            return;
        }

        $this->avisar(self::DIRIGIDA, 'Te pidieron un desarme', "Te pidieron sacar {$this->pieza($orden->pieza_catalogo_id)}.", $orden->dirigida_a, 'orden_desarme', $orden->uuid);
    }

    public function alCompletarse(OrdenDesarmeCompletada $evento): void
    {
        $orden = OrdenDesarme::query()->findOrFail($evento->ordenId);

        $this->avisar(self::LISTA, 'Tu pieza está lista', "Ya sacaron {$this->pieza($orden->pieza_catalogo_id)}.", $orden->vendedor_id, 'orden_desarme', $orden->uuid);
    }

    public function alRechazarse(OrdenRechazada $evento): void
    {
        $orden = OrdenDesarme::query()->with('rechazo')->findOrFail($evento->ordenId);
        $motivo = $orden->rechazo === null ? '' : ' Motivo: '.$this->etiquetas->de($orden->rechazo->motivo)['etiqueta'].($orden->rechazo->comentario === null ? '' : " — {$orden->rechazo->comentario}");

        $this->avisar(self::RECHAZADA, 'Rechazaron tu pedido de desarme', "No se pudo sacar {$this->pieza($orden->pieza_catalogo_id)}.{$motivo}", $orden->vendedor_id, 'orden_desarme', $orden->uuid);
    }

    /** Cada reasignación avisa a quien la recibe: la clave lleva a la persona, así no la tapa el aviso del pedido. */
    public function alReasignarse(OrdenReasignada $evento): void
    {
        if ($evento->personaId === null) {
            return;
        }
        $orden = OrdenDesarme::query()->findOrFail($evento->ordenId);

        $this->avisar(self::DIRIGIDA, 'Te pasaron un desarme', "Te pasaron la orden para sacar {$this->pieza($orden->pieza_catalogo_id)}.", $evento->personaId, 'orden_desarme', $orden->uuid, ":{$evento->personaId}");
    }

    public function alDemorarse(OrdenDemorada $evento): void
    {
        $orden = OrdenDesarme::query()->findOrFail($evento->ordenId);

        $this->avisar(self::DEMORADA, 'Tu pedido de desarme sigue esperando', "Todavía no sacaron {$this->pieza($orden->pieza_catalogo_id)}: lleva más tiempo del esperado. Podés reclamarla.", $orden->vendedor_id, 'orden_desarme', $orden->uuid);
    }

    private function avisar(string $tipo, string $titulo, string $cuerpo, int $userId, string $sujeto, string $uuid, string $sufijo = ''): void
    {
        $this->avisador->avisar(new AvisoParaPersonas(
            tipo: $tipo,
            titulo: $titulo,
            cuerpo: mb_substr($cuerpo, 0, 1000),
            userIds: [$userId],
            idempotencyKey: "{$tipo}:{$uuid}{$sufijo}",
            sujeto: new SujetoDelAviso($sujeto, $uuid),
        ));
    }

    private function pieza(int $piezaCatalogoId): string
    {
        return mb_strtolower($this->catalogo->porId($piezaCatalogoId)->descripcion ?? 'la pieza');
    }
}
