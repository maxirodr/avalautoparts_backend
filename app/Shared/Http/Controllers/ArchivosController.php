<?php

declare(strict_types=1);

namespace App\Shared\Http\Controllers;

use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\AutorizadoresDeArchivos;
use App\Shared\Auth\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Los archivos nunca son públicos (ADR-007 §2): sesión y el visto bueno del módulo dueño, en cada pedido. */
final readonly class ArchivosController
{
    public function __construct(
        private AutorizadoresDeArchivos $autorizadores,
        private AlmacenArchivos $almacen,
    ) {}

    public function show(Request $request, string $archivo): Response
    {
        return $this->entregar($request, $archivo, miniatura: false);
    }

    public function thumb(Request $request, string $archivo): Response
    {
        return $this->entregar($request, $archivo, miniatura: true);
    }

    private function entregar(Request $request, string $uuid, bool $miniatura): Response
    {
        $archivo = Archivo::query()->where('uuid', $uuid)->firstOrFail();

        if (! $this->autorizadores->puedeVer(Actor::desde($request)->user, $archivo)) {
            throw new AuthorizationException;
        }

        $response = $this->almacen->respuesta($archivo, $miniatura);
        $response->isNotModified($request);

        return $response;
    }
}
