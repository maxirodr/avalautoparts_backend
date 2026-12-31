<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Infrastructure;

use App\Modules\Identidad\Application\Actions\SolicitarAutorizacionAction;
use App\Modules\Identidad\Application\Services\TiposDeAutorizacion;
use App\Modules\Identidad\Contracts\Autorizaciones;
use App\Modules\Identidad\Contracts\AutorizacionPendiente;
use App\Modules\Identidad\Contracts\EstadoAutorizacion;
use App\Modules\Identidad\Contracts\ResultadoDeSolicitud;
use App\Modules\Identidad\Contracts\SolicitudDeAutorizacion;
use App\Modules\Identidad\Domain\Models\Autorizacion;

final readonly class AutorizacionesLocal implements Autorizaciones
{
    public function __construct(
        private SolicitarAutorizacionAction $solicitar,
        private TiposDeAutorizacion $tipos,
    ) {}

    public function solicitar(SolicitudDeAutorizacion $solicitud): ResultadoDeSolicitud
    {
        return $this->solicitar->execute($solicitud);
    }

    public function pendienteDe(string $tipo, string $sujetoTipo, int $sujetoId): ?string
    {
        return $this->solicitar->pendiente($tipo, $sujetoTipo, $sujetoId)?->uuid;
    }

    public function pendientesSobre(string $sujetoTipo, array $sujetoIds): array
    {
        if ($sujetoIds === []) {
            return [];
        }

        $nombres = $this->tipos->todos();
        $pendientes = [];
        $filas = Autorizacion::query()->where('estado', EstadoAutorizacion::Pendiente)
            ->where('sujeto_tipo', $sujetoTipo)->whereIn('sujeto_id', $sujetoIds)->orderBy('id')->get();
        foreach ($filas as $fila) {
            $pendientes[$fila->sujeto_id][] = new AutorizacionPendiente($fila->tipo, ($nombres[$fila->tipo] ?? null)?->nombre() ?? $fila->resumen, $fila->uuid);
        }

        return $pendientes;
    }
}
