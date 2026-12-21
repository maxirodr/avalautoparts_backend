<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Modules\Identidad\Application\Services\TiposDeAutorizacion;
use App\Modules\Identidad\Contracts\EstadoAutorizacion;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use Illuminate\Pagination\LengthAwarePaginator;

/** Los pedidos que espera cada superior (los más viejos primero) y los que hizo cada persona. */
final readonly class AutorizacionesQuery
{
    public function __construct(private TiposDeAutorizacion $tipos) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function pendientes(int $userId, int $porPagina): LengthAwarePaginator
    {
        return Autorizacion::query()->with(['solicitante', 'superior'])
            ->where('estado', EstadoAutorizacion::Pendiente)
            ->whereIn('tipo', $this->tipos->queAutoriza($userId))
            ->where('solicitada_por', '!=', $userId)
            ->orderBy('created_at')->orderBy('id')
            ->paginate($porPagina)
            ->through(fn (Autorizacion $a): array => $this->renglon($a, $userId));
    }

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function mias(int $userId, int $porPagina): LengthAwarePaginator
    {
        return Autorizacion::query()->with(['solicitante', 'superior'])
            ->where('solicitada_por', $userId)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($porPagina)
            ->through(fn (Autorizacion $a): array => $this->renglon($a, $userId));
    }

    public function puedeVer(Autorizacion $autorizacion, int $userId): bool
    {
        return $autorizacion->solicitada_por === $userId || $this->tipos->puedeAutorizar($userId, $autorizacion->tipo);
    }

    /** @return array<string, mixed> */
    public function renglon(Autorizacion $a, int $userId): array
    {
        return [
            'uuid' => $a->uuid,
            'tipo' => $a->tipo,
            'accion' => ($this->tipos->todos()[$a->tipo] ?? null)?->nombre(),
            'resumen' => $a->resumen,
            'motivo' => $a->motivo_solicitud,
            'estado' => $a->estado->value,
            'estado_etiqueta' => $a->estado->etiqueta(),
            'sujeto' => ['tipo' => $a->sujeto_tipo, 'uuid' => $a->sujeto_uuid],
            'solicitada_por' => ['uuid' => $a->solicitante->uuid, 'nombre' => $a->solicitante->name],
            'solicitada_at' => $a->created_at->toIso8601String(),
            'resuelta_por' => $a->superior === null ? null : ['uuid' => $a->superior->uuid, 'nombre' => $a->superior->name],
            'resuelta_at' => $a->resuelta_at?->toIso8601String(),
            'motivo_resolucion' => $a->motivo_resolucion,
            'puede_resolver' => $a->estado === EstadoAutorizacion::Pendiente
                && $a->solicitada_por !== $userId
                && $this->tipos->puedeAutorizar($userId, $a->tipo),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function configuracion(): array
    {
        $tipos = [];
        foreach ($this->tipos->todos() as $tipo => $manejador) {
            $tipos[] = [
                'tipo' => $tipo,
                'accion' => $manejador->nombre(),
                'requiere' => $this->tipos->requiere($manejador),
                'se_puede_desactivar' => $manejador->sePuedeDesactivar(),
            ];
        }

        return $tipos;
    }
}
