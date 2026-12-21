<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\Queries;

use App\Models\User;
use App\Modules\Identidad\Domain\DescripcionDeActividad;
use App\Modules\Identidad\Domain\Models\RegistroActividad;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Shared\Calendario\CalendarioHabil;
use App\Shared\Permisos\CatalogoPermisos;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * El registro de actividad como lo consulta el cliente (§5.2, C.11): quién, qué, cuándo, desde dónde y cómo
 * terminó. Filtra por persona, acción, resultado, fechas (en hora de Argentina) y "solo excepciones" / "ingresos".
 * Lo que se muestra es la descripción en palabras del cliente; los códigos de permiso del detalle se traducen.
 */
final class ActividadQuery
{
    public const string EXCEPCIONES = 'excepciones';

    public const string INGRESOS = 'ingresos';

    /** @var array<int, array{uuid: string, nombre: string}|null> */
    private array $personas = [];

    /** @var array<int, string|null> */
    private array $sucursales = [];

    public function __construct(
        private readonly Ubicaciones $ubicaciones,
        private readonly CatalogoPermisos $catalogo,
    ) {}

    /**
     * @param  array{persona?: string|null, accion?: string|null, resultado?: string|null, desde?: string|null, hasta?: string|null, categoria?: string|null}  $filtros
     * @return Builder<RegistroActividad>
     */
    public function consulta(array $filtros): Builder
    {
        $query = RegistroActividad::query();

        if (($persona = $filtros['persona'] ?? null) !== null) {
            $query->where('user_id', User::query()->where('uuid', $persona)->value('id') ?? 0);
        }
        if (($accion = $filtros['accion'] ?? null) !== null) {
            $query->where('accion', $accion);
        }
        if (($resultado = $filtros['resultado'] ?? null) !== null) {
            $query->where('resultado', $resultado);
        }
        if (($desde = $filtros['desde'] ?? null) !== null) {
            $query->where('created_at', '>=', CarbonImmutable::parse($desde, CalendarioHabil::ZONA_HORARIA)->startOfDay()->utc());
        }
        if (($hasta = $filtros['hasta'] ?? null) !== null) {
            $query->where('created_at', '<', CarbonImmutable::parse($hasta, CalendarioHabil::ZONA_HORARIA)->addDay()->startOfDay()->utc());
        }

        match ($filtros['categoria'] ?? null) {
            self::EXCEPCIONES => $query->where('excepcion', true),
            self::INGRESOS => $query->whereIn('accion', ['auth.login', 'auth.fuera_de_horario']),
            default => null,
        };

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @param  array{persona?: string|null, accion?: string|null, resultado?: string|null, desde?: string|null, hasta?: string|null, categoria?: string|null}  $filtros
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function pagina(array $filtros, int $porPagina): LengthAwarePaginator
    {
        return $this->consulta($filtros)->paginate($porPagina)->through($this->renglon(...));
    }

    /**
     * Las personas que se pueden elegir en el filtro: todas, también las que ya no tienen acceso (su historia sigue).
     *
     * @return list<array{uuid: string, nombre: string}>
     */
    public function personas(): array
    {
        return array_values(User::query()->orderBy('name')->get(['uuid', 'name'])
            ->map(static fn (User $u): array => ['uuid' => $u->uuid, 'nombre' => $u->name])->all());
    }

    /** @return array<string, mixed> */
    public function renglon(RegistroActividad $registro): array
    {
        return [
            'id' => $registro->id,
            'fecha' => $registro->created_at->toIso8601String(),
            'persona' => $registro->user_id === null ? null : $this->persona($registro->user_id),
            'accion' => $registro->accion,
            'descripcion' => DescripcionDeActividad::de($registro->accion, $registro->detalle, $this->descripcionDelPermiso(...)),
            'resultado' => $registro->resultado->value,
            'excepcion' => $registro->excepcion,
            'ingreso' => DescripcionDeActividad::esIngreso($registro->accion),
            'desde' => [
                'ip' => $registro->ip === null ? null : (inet_ntop($registro->ip) ?: null),
                'dispositivo' => $registro->user_agent,
                'sucursal' => $registro->ubicacion_id === null ? null : $this->sucursal($registro->ubicacion_id),
            ],
            'entidad' => $registro->entidad,
            'entidad_uuid' => $registro->entidad_uuid,
            'detalle' => $this->detalle($registro->detalle),
        ];
    }

    /**
     * Las acciones que hay en el registro, con su nombre para el filtro.
     *
     * @return list<array{accion: string, etiqueta: string}>
     */
    public function acciones(): array
    {
        $presentes = DB::table('registro_actividad')->distinct()->orderBy('accion')->pluck('accion')->map(fn (mixed $a): string => (string) $a)->all();
        $todas = array_values(array_unique([...array_keys(DescripcionDeActividad::conocidas()), ...$presentes]));

        $acciones = array_map(fn (string $accion): array => [
            'accion' => $accion,
            'etiqueta' => DescripcionDeActividad::conocidas()[$accion] ?? $this->etiquetaDeRuta($accion),
        ], $todas);
        usort($acciones, fn (array $a, array $b): int => strcmp($a['etiqueta'], $b['etiqueta']));

        return $acciones;
    }

    private function etiquetaDeRuta(string $accion): string
    {
        $ultimo = RegistroActividad::query()->where('accion', $accion)->latest('id')->first();

        return DescripcionDeActividad::de($accion, $ultimo?->detalle, $this->descripcionDelPermiso(...));
    }

    private function descripcionDelPermiso(string $clave): ?string
    {
        return $this->catalogo->get($clave)?->descripcion;
    }

    /**
     * Sin códigos internos a la vista: las claves de permiso pasan a su descripción y se saca la lista de
     * permisos de la ruta y la descripción (ya se muestra aparte).
     *
     * @param  array<string, mixed>|null  $detalle
     * @return array<string, mixed>|null
     */
    private function detalle(?array $detalle): ?array
    {
        if ($detalle === null) {
            return null;
        }
        unset($detalle['permisos'], $detalle['descripcion']);

        array_walk_recursive($detalle, function (mixed &$valor): void {
            if (is_string($valor) && ($descripcion = $this->descripcionDelPermiso($valor)) !== null) {
                $valor = $descripcion;
            }
        });

        return $detalle === [] ? null : $detalle;
    }

    /** @return array{uuid: string, nombre: string}|null */
    private function persona(int $userId): ?array
    {
        if (! array_key_exists($userId, $this->personas)) {
            $user = User::query()->whereKey($userId)->first(['id', 'uuid', 'name']);
            $this->personas[$userId] = $user === null ? null : ['uuid' => $user->uuid, 'nombre' => $user->name];
        }

        return $this->personas[$userId];
    }

    private function sucursal(int $ubicacionId): ?string
    {
        return $this->sucursales[$ubicacionId] ??= $this->ubicaciones->porId($ubicacionId)?->nombre;
    }
}
