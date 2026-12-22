<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Contracts\ContenidoDelPapel;
use App\Modules\Casos\Contracts\PapelDelCaso;
use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\DocumentoCaso;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Auth\Actor;
use Illuminate\Database\Eloquent\Builder;

final readonly class PapelesDelTramitePorEloquent implements PapelesDelTramite
{
    public function __construct(
        private UploadDocumentoCasoAction $subir,
        private AlmacenArchivos $archivos,
    ) {}

    public function guardar(int $casoId, string $tipo, string $contenido, string $mime, ?string $nombre, Actor $actor): PapelDelCaso
    {
        $caso = Caso::query()->findOrFail($casoId);

        return $this->papel($this->subir->execute($caso->uuid, $tipo, new ArchivoSubido($contenido, $mime, $nombre), null, $actor));
    }

    public function ultimos(int $casoId, array $tipos): array
    {
        $documentos = DocumentoCaso::query()->where('caso_id', $casoId)
            ->whereHas('tipoDocumento', static fn (Builder $q): Builder => $q->whereIn('codigo', $tipos))
            ->with(['tipoDocumento', 'archivo'])->orderBy('id')->get();

        $ultimos = [];
        foreach ($documentos as $documento) {
            $ultimos[$documento->tipoDocumento->codigo] = $this->papel($documento);
        }

        return $ultimos;
    }

    public function contenido(int $casoId, int $documentoId): ContenidoDelPapel
    {
        $archivo = DocumentoCaso::query()->where('caso_id', $casoId)->with('archivo')->findOrFail($documentoId)->archivo;

        return new ContenidoDelPapel($this->archivos->contenido($archivo), $archivo->mime, $archivo->nombre_original ?? 'planilla');
    }

    private function papel(DocumentoCaso $documento): PapelDelCaso
    {
        return new PapelDelCaso(
            documentoId: $documento->id,
            tipo: $documento->tipoDocumento->codigo,
            archivoId: $documento->archivo_id,
            archivoUuid: $documento->archivo->uuid,
            sha256: $documento->archivo->sha256,
            nombre: $documento->archivo->nombre_original,
            subidoAt: $documento->created_at->toIso8601String(),
        );
    }
}
