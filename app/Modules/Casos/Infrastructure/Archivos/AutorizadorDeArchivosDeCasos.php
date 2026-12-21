<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Archivos;

use App\Models\User;
use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Application\Services\ComprobantesDePago;
use App\Modules\Casos\Contracts\CasosPermiso;
use App\Modules\Casos\Domain\Models\DocumentoCaso;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\AutorizadorDeArchivos;
use Illuminate\Database\Eloquent\Builder;

/**
 * Las fotos las ve quien ve el caso; los documentos, también quien los carga (§6.1). La factura y los pagos dicen
 * cuánto costó el vehículo: la ve quien puede ver el costo.
 */
final class AutorizadorDeArchivosDeCasos implements AutorizadorDeArchivos
{
    /** El depósito imprime la planilla del ente para pegar las obleas (§6.3). Es el permiso de Stock, que depende de este módulo. */
    private const string PEGA_OBLEAS = 'stock.pegar_oblea';

    public function puedeVer(User $persona, Archivo $archivo): bool
    {
        return match ($archivo->tipo) {
            ComprobantesDePago::ARCHIVO => $persona->can(CasosPermiso::VerCostos->value),
            UploadDocumentoCasoAction::ARCHIVO_DOCUMENTO => $this->abreLaFicha($persona) || $persona->can(CasosPermiso::Documentos->value)
                || ($persona->can(self::PEGA_OBLEAS) && $this->esLaPlanillaDelEnte($archivo)),
            default => $this->abreLaFicha($persona),
        };
    }

    private function esLaPlanillaDelEnte(Archivo $archivo): bool
    {
        return DocumentoCaso::query()->where('archivo_id', $archivo->id)
            ->whereHas('tipoDocumento', static fn (Builder $q): Builder => $q->where('codigo', 'planilla_ente'))->exists();
    }

    private function abreLaFicha(User $persona): bool
    {
        return $persona->canAny(array_map(static fn (CasosPermiso $p): string => $p->value, CasosPermiso::queAbrenLaFicha()));
    }
}
