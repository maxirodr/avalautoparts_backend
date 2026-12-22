<?php

declare(strict_types=1);

namespace App\Shared\Http\Controllers;

use App\Shared\Auth\Actor;
use App\Shared\Borradores\Borrador;
use App\Shared\Borradores\CatalogoDeBorradores;
use App\Shared\Borradores\GuardarBorrador;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Copia en el servidor de los borradores de cada persona (ADR-006 §5). Cada uno ve solo los suyos:
 * el borrador se busca siempre por (user_id de la sesión, tipo, clave), nunca por un id.
 */
final readonly class BorradoresController
{
    private const string TIPO = '[a-z0-9_]{1,40}';

    private const string CLAVE = '[A-Za-z0-9_\-]{1,64}';

    public const array PATRONES = ['tipo' => self::TIPO, 'clave' => self::CLAVE];

    public function __construct(private CatalogoDeBorradores $catalogo) {}

    public function index(Request $request): JsonResponse
    {
        $borradores = Borrador::query()
            ->where('user_id', Actor::desde($request)->userId())
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->string('tipo')->toString()))
            ->orderByDesc('updated_at')
            ->get();

        return ApiResponse::success($borradores->map(fn (Borrador $b): array => $this->fila($b))->all());
    }

    public function show(Request $request, string $tipo, string $clave): JsonResponse
    {
        $borrador = $this->buscar($request, $tipo, $clave);

        return $borrador === null
            ? ApiResponse::success(null, 'No hay borrador guardado.')
            : ApiResponse::success($this->fila($borrador));
    }

    public function update(Request $request, string $tipo, string $clave, GuardarBorrador $guardar): JsonResponse
    {
        $this->exigirPermisoDeLaCarga($request, $tipo);

        $validado = $request->validate([
            'payload' => ['present', 'array'],
            'version' => ['required', 'integer', 'min:0'],
        ]);

        $borrador = $guardar->execute(Actor::desde($request)->userId(), $tipo, $clave, $validado['payload'], (int) $validado['version']);

        return ApiResponse::success($this->fila($borrador), 'Borrador guardado.');
    }

    public function destroy(Request $request, string $tipo, string $clave): JsonResponse
    {
        $this->exigirPermisoDeLaCarga($request, $tipo);

        $this->buscar($request, $tipo, $clave)?->delete();

        return ApiResponse::success(null, 'Borrador descartado.');
    }

    /** El borrador es de quien puede hacer esa carga; un tipo que ningún módulo declara no es de nadie. */
    private function exigirPermisoDeLaCarga(Request $request, string $tipo): void
    {
        $permiso = $this->catalogo->permisoDe($tipo);
        if ($permiso === null || $request->user()?->can((string) $permiso->value) !== true) {
            throw new AuthorizationException('No tenés permiso para hacer esta carga.');
        }
    }

    private function buscar(Request $request, string $tipo, string $clave): ?Borrador
    {
        return Borrador::query()
            ->where(['user_id' => Actor::desde($request)->userId(), 'tipo' => $tipo, 'clave' => $clave])
            ->first();
    }

    /** @return array<string, mixed> */
    private function fila(Borrador $borrador): array
    {
        return [
            'tipo' => $borrador->tipo,
            'clave' => $borrador->clave,
            'payload' => $borrador->payload,
            'version' => $borrador->version,
            'updated_at' => $borrador->updated_at->toIso8601String(),
        ];
    }
}
