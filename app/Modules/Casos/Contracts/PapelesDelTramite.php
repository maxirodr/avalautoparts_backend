<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

use App\Shared\Auth\Actor;

/**
 * Los papeles del trámite se guardan contra el vehículo (§6.3), con los demás documentos del caso: una sola carga, y
 * la ficha deja de marcarlos como faltantes. Los usa Tramites.
 */
interface PapelesDelTramite
{
    /** Guardar dos veces el mismo archivo devuelve el que ya está. */
    public function guardar(int $casoId, string $tipo, string $contenido, string $mime, ?string $nombre, Actor $actor): PapelDelCaso;

    /**
     * El último de cada tipo pedido.
     *
     * @param  list<string>  $tipos
     * @return array<string, PapelDelCaso>
     */
    public function ultimos(int $casoId, array $tipos): array;

    /** El archivo de un papel del caso, para adjuntarlo. */
    public function contenido(int $casoId, int $documentoId): ContenidoDelPapel;
}
