<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Controllers;

use App\Modules\Casos\Domain\Enums\CasoEstado;
use App\Modules\Casos\Domain\Enums\EstadoPago;
use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\TipoHito;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Models\Color;
use App\Modules\Casos\Domain\Models\Combustible;
use App\Modules\Casos\Domain\Models\Marca;
use App\Modules\Casos\Domain\Models\Modelo;
use App\Modules\Casos\Domain\Models\Provincia;
use App\Modules\Casos\Domain\Models\TipoDocumento;
use App\Shared\Etiquetas\EstadoConEtiqueta;
use App\Shared\Etiquetas\EtiquetasEstado;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** Las listas del alta y de los filtros: todo se elige, no se escribe a mano (§6.1). */
final readonly class OpcionesController
{
    public function __construct(private EtiquetasEstado $etiquetas) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success([
            'tipos_caso' => array_map(static fn (TipoCaso $t): array => [
                'valor' => $t->value,
                'etiqueta' => $t->etiqueta(),
                'formularios' => array_map(static fn (ParteFormulario $p): array => ['parte' => $p->value, 'etiqueta' => $p->etiqueta()], $t->partesDeFormulario()),
            ], TipoCaso::cases()),
            'variantes_08' => array_map(static fn (Variante08 $v): array => ['valor' => $v->value, 'etiqueta' => $v->etiqueta()], Variante08::cases()),
            'estados' => $this->palabras(CasoEstado::cases()),
            'movimientos' => $this->palabras(TipoHito::cases()),
            'movimientos_manuales' => array_map(static fn (TipoHito $h): string => $h->value, TipoHito::manuales()),
            'estados_pago' => $this->palabras(EstadoPago::cases()),
            'marcas' => Marca::query()->orderBy('nombre')->get(['id', 'nombre'])->toArray(),
            'combustibles' => Combustible::query()->orderBy('nombre')->get(['id', 'nombre'])->toArray(),
            'colores' => Color::query()->orderBy('nombre')->get(['id', 'nombre'])->toArray(),
            'provincias' => Provincia::query()->orderBy('nombre')->get(['id', 'nombre'])->toArray(),
            'tipos_documento' => TipoDocumento::query()->where('activo', true)->orderBy('orden')->get(['codigo', 'nombre'])->toArray(),
        ]);
    }

    public function modelos(int $marca): JsonResponse
    {
        return ApiResponse::success(Modelo::query()->where('marca_id', $marca)->orderBy('nombre')->get(['id', 'nombre'])->toArray());
    }

    /**
     * @param  list<EstadoConEtiqueta>  $estados
     * @return list<array{valor: string, etiqueta: string, color: string|null}>
     */
    private function palabras(array $estados): array
    {
        return array_map($this->etiquetas->de(...), $estados);
    }
}
