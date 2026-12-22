<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Models\User;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\PapelDelCaso;
use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Tramites\Application\Actions\ResendPlanillaAction;
use App\Modules\Tramites\Application\Services\ConstanciaDelIngeniero;
use App\Modules\Tramites\Domain\Enums\TramiteEstado;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramiteEstadoHistorial;
use App\Modules\Tramites\Domain\Models\TramitePieza;
use App\Shared\Etiquetas\EtiquetasEstado;

/** El trámite de un vehículo completo (§6.3): en qué paso está, su lista de piezas, qué le falta y su historia. */
final readonly class FichaDelTramiteQuery
{
    /** Lo que se manda al ente y lo que vuelve; los del ingeniero van aparte. */
    private const array PAPELES = [ResendPlanillaAction::PAPEL, 'copia_aprobada'];

    public function __construct(
        private CasoLookup $casos,
        private ConstanciaDelIngeniero $constancia,
        private PapelesDelTramite $papeles,
        private EtiquetasEstado $etiquetas,
    ) {}

    public function porCaso(string $casoUuid): ?Tramite
    {
        $caso = $this->casos->porUuid($casoUuid);

        return $caso === null ? null : Tramite::query()->where('caso_id', $caso->id)->first();
    }

    /** @return array<string, mixed> */
    public function de(Tramite $tramite): array
    {
        $caso = $this->casos->porId($tramite->caso_id);
        $piezas = $tramite->piezas()->with('piezaCatalogo')->get()->sortBy('piezaCatalogo.codigo_oficial');
        $historia = $tramite->historial()->orderBy('id')->get();
        $personas = User::query()->whereKey($historia->pluck('created_by')->push($tramite->lista_congelada_por)->filter()->unique()->all())->pluck('name', 'id');

        return [
            'uuid' => $tramite->uuid,
            'caso' => $caso === null ? null : [
                'uuid' => $caso->uuid,
                'rp' => $caso->rp,
                'dominio' => $caso->dominio,
                'marca' => $caso->marca,
                'modelo' => $caso->modelo,
                'anio' => $caso->anio,
                'tipo_vehiculo' => $caso->tipoVehiculo,
            ],
            'circuito' => $tramite->circuito->value,
            'estado' => $tramite->estado->value,
            'estado_etiqueta' => $this->etiquetas->de($tramite->estado)['etiqueta'],
            'semaforo' => $tramite->estado->semaforo()->value,
            'semaforo_etiqueta' => $this->etiquetas->de($tramite->estado->semaforo())['etiqueta'],
            'estado_desde_at' => $tramite->estado_desde_at->toIso8601String(),
            'documentacion_en_bahia_at' => $tramite->documentacion_en_bahia_at?->toIso8601String(),
            'enviado_at' => $tramite->enviado_at?->toIso8601String(),
            'finalizado_at' => $tramite->finalizado_at?->toIso8601String(),
            'rechazo_motivo' => $tramite->rechazo_motivo,
            'fecha_fin_tramite' => $tramite->fecha_fin_tramite?->toDateString(),
            'dias_para_vencer' => $tramite->diasParaVencer(),
            'reenvio_propuesto' => $tramite->estado === TramiteEstado::Enviado && $tramite->reenvioPropuesto() !== null,
            'reenvios' => $tramite->reenvios,
            'correo_registro' => $tramite->correo_registro,
            'ultimo_reenvio' => $this->ultimoReenvio($tramite),
            'papeles' => array_map(self::papel(...), $this->papeles->ultimos($tramite->caso_id, self::PAPELES)),
            'ingeniero' => $this->ingeniero($tramite),
            'lista' => [
                'congelada_at' => $tramite->lista_congelada_at?->toIso8601String(),
                'armada_por' => $personas[$tramite->lista_congelada_por] ?? null,
                'codigo_inscripcion' => config('tramites.declaracion.codigo_inscripcion'),
                'piezas' => array_values($piezas->map(static fn (TramitePieza $p): array => [
                    'pieza_uuid' => $p->piezaCatalogo->uuid,
                    'codigo' => $p->piezaCatalogo->codigo_oficial,
                    'descripcion' => $p->piezaCatalogo->descripcion,
                    'requiere_ingeniero' => $p->requiere_ingeniero,
                    'exige_numero_grabado' => $p->exige_numero_grabado,
                    'numero_grabado' => $p->numero_grabado,
                    'falta_numero_grabado' => $p->faltaNumeroGrabado(),
                    'numero_etiqueta' => $p->numero_etiqueta,
                    'destildada' => $p->destildada_at !== null,
                ])->all()),
            ],
            'historia' => array_values($historia->map(fn (TramiteEstadoHistorial $paso): array => [
                'estado' => $paso->estado_hacia->value,
                'estado_etiqueta' => $this->etiquetas->de($paso->estado_hacia)['etiqueta'],
                'motivo' => $paso->motivo,
                'cuando' => $paso->created_at->toIso8601String(),
                'quien' => $personas[$paso->created_by] ?? null,
            ])->all()),
        ];
    }

    /** @return array<string, mixed>|null a quién se le mandó, quién lo confirmó y si salió (§6.3) */
    private function ultimoReenvio(Tramite $tramite): ?array
    {
        $reenvio = $tramite->reenviosDeLaPlanilla()->whereNotNull('confirmado_at')->latest('confirmado_at')->latest('id')->first();

        return $reenvio === null ? null : [
            'medio' => $reenvio->medio?->value,
            'correo_registro' => $reenvio->correo_registro,
            'confirmado_por' => User::query()->whereKey($reenvio->confirmado_por)->value('name'),
            'confirmado_at' => $reenvio->confirmado_at?->toIso8601String(),
            'enviado_at' => $reenvio->enviado_at?->toIso8601String(),
            'envio_estado' => $reenvio->envio_estado?->value,
            'envio_error' => $reenvio->envio_error,
        ];
    }

    /** @return array<string, mixed> qué falta de la constancia del ingeniero (§6.3) */
    private function ingeniero(Tramite $tramite): array
    {
        $haceFalta = $this->constancia->haceFalta($tramite);
        $emitido = $tramite->anexo_ingeniero_emitido_at;
        $papeles = $this->constancia->papeles($tramite);

        return [
            'hace_falta' => $haceFalta,
            'anexo_emitido_at' => $emitido?->toIso8601String(),
            // La lista cambió después de emitirlo: el ingeniero firmaría un anexo al que le falta una pieza.
            'anexo_desactualizado' => $haceFalta && $emitido !== null && $tramite->piezas()->where('requiere_ingeniero', true)->where('created_at', '>', $emitido)->exists(),
            'papeles' => array_map(self::papel(...), $papeles),
            'completa' => isset($papeles[ConstanciaDelIngeniero::INFORME], $papeles[ConstanciaDelIngeniero::CONSTANCIA]),
        ];
    }

    /** @return array{archivo_uuid: string, nombre: string|null, subido_at: string} */
    private static function papel(PapelDelCaso $papel): array
    {
        return ['archivo_uuid' => $papel->archivoUuid, 'nombre' => $papel->nombre, 'subido_at' => $papel->subidoAt];
    }
}
