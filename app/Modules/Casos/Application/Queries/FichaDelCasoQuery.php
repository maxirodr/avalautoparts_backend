<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Queries;

use App\Modules\Casos\Domain\Models\Caso;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** El caso con todo lo que muestra su ficha (§6.1). */
final class FichaDelCasoQuery
{
    public function porUuid(string $uuid): Caso
    {
        return Caso::query()->where('uuid', $uuid)->with([
            'vehiculo' => ['marca', 'modelo', 'combustible', 'color'],
            'compania',
            'tramitador',
            'retiroProvincia',
            'formularios',
            'piezasPedidas',
            'documentos' => static fn (HasMany $q): HasMany => $q->orderByDesc('id')->with(['tipoDocumento', 'archivo', 'subidoPor']),
            'fotos' => static fn (HasMany $q): HasMany => $q->orderBy('orden')->with(['archivo', 'archivoOriginal']),
            'hitos' => static fn (HasMany $q): HasMany => $q->orderByDesc('ocurrido_at')->orderByDesc('id')->with('registradoPor'),
            'historialEstados' => static fn (HasMany $q): HasMany => $q->orderBy('id')->with('registradoPor'),
            'traslados' => static fn (HasMany $q): HasMany => $q->orderByDesc('id')->with(['tramos.transporte', 'tramos.batea', 'responsable']),
            'tramos',
            'cotizacion',
            'facturas' => static fn (BelongsToMany $q): BelongsToMany => $q->with(['compania', 'archivo', 'ordenes']),
            'gastos' => static fn (HasMany $q): HasMany => $q->orderBy('fecha')->with('archivo'),
        ])->firstOrFail();
    }
}
