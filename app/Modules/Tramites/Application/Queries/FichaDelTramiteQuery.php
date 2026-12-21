<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Queries;

use App\Models\User;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Models\TramiteEstadoHistorial;
use App\Modules\Tramites\Domain\Models\TramitePieza;

/** El trámite de un vehículo completo (§6.3): en qué paso está, su lista de piezas, qué le falta y su historia. */
final readonly class FichaDelTramiteQuery
{
    public function __construct(private CasoLookup $casos) {}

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
            'semaforo' => $tramite->estado->semaforo()->value,
            'estado_desde_at' => $tramite->estado_desde_at->toIso8601String(),
            'documentacion_en_bahia_at' => $tramite->documentacion_en_bahia_at?->toIso8601String(),
            'enviado_at' => $tramite->enviado_at?->toIso8601String(),
            'finalizado_at' => $tramite->finalizado_at?->toIso8601String(),
            'rechazo_motivo' => $tramite->rechazo_motivo,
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
            'historia' => array_values($historia->map(static fn (TramiteEstadoHistorial $paso): array => [
                'estado' => $paso->estado_hacia->value,
                'motivo' => $paso->motivo,
                'cuando' => $paso->created_at->toIso8601String(),
                'quien' => $personas[$paso->created_by] ?? null,
            ])->all()),
        ];
    }
}
