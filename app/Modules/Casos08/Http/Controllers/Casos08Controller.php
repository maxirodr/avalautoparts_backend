<?php

declare(strict_types=1);

namespace App\Modules\Casos08\Http\Controllers;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\CircuitoDel08;
use App\Modules\Casos08\Application\Actions\ExencionDePatentesAction;
use App\Modules\Casos08\Application\Actions\MantenimientoDel08Action;
use App\Modules\Casos08\Application\Actions\RecorridoDel08Action;
use App\Modules\Casos08\Application\Actions\VolverALaBajaAction;
use App\Modules\Casos08\Application\Data\CuotaExentaData;
use App\Modules\Casos08\Application\Data\PasoDeExencion;
use App\Modules\Casos08\Application\Data\Radicacion;
use App\Modules\Casos08\Application\Queries\Casos08Query;
use App\Modules\Casos08\Application\Services\Expediente08;
use App\Modules\Casos08\Domain\Enums\EntePatente;
use App\Modules\Casos08\Domain\Enums\EstadoExencion;
use App\Modules\Casos08\Domain\Enums\Pendiente;
use App\Modules\Casos08\Domain\Enums\TipoCompra;
use App\Modules\Casos08\Domain\Enums\TipoExencion;
use App\Modules\Casos08\Domain\Enums\TipoImpositivo;
use App\Modules\Casos08\Domain\Enums\TipoTenencia;
use App\Modules\Casos08\Domain\Enums\TipoTransferencia;
use App\Modules\Casos08\Domain\Models\Caso08;
use App\Modules\Casos08\Http\Requests\CompraRequest;
use App\Modules\Casos08\Http\Requests\ConComprobanteRequest;
use App\Modules\Casos08\Http\Requests\DatosDeEntradaRequest;
use App\Modules\Casos08\Http\Requests\MultaRequest;
use App\Modules\Casos08\Http\Requests\PasoExencionRequest;
use App\Modules\Casos08\Http\Requests\SeguroRequest;
use App\Modules\Casos08\Http\Requests\TenenciaRequest;
use App\Modules\Casos08\Http\Requests\TramiteRequest;
use App\Modules\Casos08\Http\Requests\TransferenciaRequest;
use App\Modules\Casos08\Http\Requests\VentaRequest;
use App\Modules\Casos08\Http\Resources\Caso08Resource;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** El circuito del 08 (§6.11). Toda carga responde el expediente entero, como quedó. */
final readonly class Casos08Controller
{
    public function __construct(
        private Casos08Query $casos08,
        private CircuitoDel08 $circuito,
        private CasoLookup $casos,
        private Expediente08 $expedientes,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['pendiente' => ['nullable', Rule::enum(Pendiente::class)]]);
        $pagina = $this->casos08->abiertos($request->enum('pendiente', Pendiente::class))->paginate(ApiResponse::perPage($request));
        $resumenes = $this->circuito->resumenes(array_values(array_map(static fn (Caso08 $e): int => $e->caso_id, $pagina->items())));

        return ApiResponse::paginated($pagina->through(static fn (Caso08 $e): Caso08Resource => new Caso08Resource($e, $resumenes[$e->caso_id])));
    }

    public function resumen(): JsonResponse
    {
        $cantidades = $this->casos08->resumen();

        return ApiResponse::success(array_map(static fn (Pendiente $p): array => [
            'valor' => $p->value, 'etiqueta' => $p->etiqueta(), 'cantidad' => $cantidades[$p->value],
        ], Pendiente::cases()));
    }

    public function show(string $caso): JsonResponse
    {
        return $this->ficha($caso);
    }

    public function guardarDatos(DatosDeEntradaRequest $request, string $caso, RecorridoDel08Action $accion): JsonResponse
    {
        $accion->guardarDatos($caso, $request->datos(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'Los datos del 08 quedaron guardados.');
    }

    public function registrarCompra(CompraRequest $request, string $caso, RecorridoDel08Action $accion): JsonResponse
    {
        $accion->registrarCompra($caso, TipoCompra::from($request->texto('tipo')), $request->texto('numero'), $request->fecha(), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'La factura de compra quedó registrada.');
    }

    public function registrarVenta(VentaRequest $request, string $caso, RecorridoDel08Action $accion): JsonResponse
    {
        $accion->registrarVenta($caso, $request->texto('comprador'), $request->fecha(), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'La venta quedó registrada.');
    }

    public function transferir(TransferenciaRequest $request, string $caso, RecorridoDel08Action $accion): JsonResponse
    {
        $accion->transferir(
            $caso,
            TipoTransferencia::from($request->texto('tipo')),
            $request->fecha(),
            $request->textoOpcional('comprador'),
            new Radicacion($request->texto('registro'), $request->integer('provincia_id'), EntePatente::from($request->texto('ente'))),
            $request->comprobante(),
            Actor::desde($request)->userId(),
        );

        return $this->ficha($caso, 'La transferencia quedó registrada.');
    }

    public function completarTramite(TramiteRequest $request, string $caso, string $tramite, RecorridoDel08Action $accion): JsonResponse
    {
        $accion->completarTramite($caso, $tramite, TipoImpositivo::from($request->texto('tipo')), $request->texto('ente'), $request->fecha(), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'El trámite quedó hecho.');
    }

    public function registrarPasoDeExencion(PasoExencionRequest $request, string $caso, ExencionDePatentesAction $accion): JsonResponse
    {
        $accion->registrarPaso($caso, new PasoDeExencion(
            paso: EstadoExencion::from($request->texto('paso')),
            fecha: $request->fecha(),
            numeroTramite: $request->textoOpcional('numero_tramite'),
            fechaEstimada: $request->fechaOpcional('fecha_estimada'),
            expediente: $request->textoOpcional('expediente'),
        ), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'El paso de la exención quedó registrado.');
    }

    public function abrirTenencia(TenenciaRequest $request, string $caso, MantenimientoDel08Action $accion): JsonResponse
    {
        $accion->abrirTenencia($caso, TipoTenencia::from($request->texto('tipo')), $request->fecha(), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'Quedó registrado desde cuándo.');
    }

    public function cerrarTenencia(ConComprobanteRequest $request, string $caso, string $tenencia, MantenimientoDel08Action $accion): JsonResponse
    {
        $accion->cerrarTenencia($caso, $tenencia, $request->fecha(), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'La salida quedó registrada.');
    }

    public function registrarSeguro(SeguroRequest $request, string $caso, string $tenencia, MantenimientoDel08Action $accion): JsonResponse
    {
        $accion->registrarSeguro($caso, $tenencia, $request->texto('poliza'), $request->integer('importe'), $request->fechaOpcional('vence_el'), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'El pago del seguro quedó registrado.');
    }

    public function pagarCuota(ConComprobanteRequest $request, string $caso, string $cuota, MantenimientoDel08Action $accion): JsonResponse
    {
        $accion->pagarCuota($caso, $cuota, $request->fecha(), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'La cuota quedó pagada.');
    }

    public function registrarMulta(MultaRequest $request, string $caso, MantenimientoDel08Action $accion): JsonResponse
    {
        $accion->registrarMulta($caso, $request->fecha(), $request->integer('importe'), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'La multa quedó registrada.');
    }

    public function registrarDenuncia(ConComprobanteRequest $request, string $caso, MantenimientoDel08Action $accion): JsonResponse
    {
        $accion->registrarDenuncia($caso, $request->fecha(), $request->comprobante(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'La denuncia de venta quedó registrada.');
    }

    public function controlarExencion(Request $request, string $caso, ExencionDePatentesAction $accion): JsonResponse
    {
        $datos = $request->validate([
            'avisa_hasta_centesimas' => ['nullable', 'integer', 'min:0', 'max:1200'],
            'cuotas' => ['present', 'array', 'max:24'],
            'cuotas.*.cuota' => ['required', 'string', 'max:20', 'distinct'],
            'cuotas.*.tipo' => ['required', Rule::enum(TipoExencion::class)],
            'cuotas.*.centesimas' => ['nullable', 'required_if:cuotas.*.tipo,parcial', 'integer', 'min:1', 'max:99'],
        ], ['cuotas.*.centesimas.required_if' => 'Cargá qué parte de la cuota quedó exenta.']);
        $cuotas = array_map(static fn (array $c): CuotaExentaData => new CuotaExentaData(
            trim((string) $c['cuota']), TipoExencion::from($c['tipo']), (int) ($c['centesimas'] ?? 0),
        ), array_values($datos['cuotas']));
        $avisaHasta = isset($datos['avisa_hasta_centesimas']) ? (int) $datos['avisa_hasta_centesimas'] : null;
        $accion->controlarCuotas($caso, $cuotas, $avisaHasta, Actor::desde($request)->userId());

        return $this->ficha($caso, 'El control de la exención quedó guardado.');
    }

    public function registrarCuota(Request $request, string $caso, MantenimientoDel08Action $accion): JsonResponse
    {
        $datos = $request->validate([
            'ente' => ['required', Rule::enum(EntePatente::class)],
            'periodo' => ['required', 'string', 'max:20'],
            'importe' => ['required', 'integer', 'min:1', 'max:99999999999'],
            'vence_el' => ['required', 'date_format:Y-m-d'],
        ]);
        $accion->registrarCuota(
            $caso,
            EntePatente::from($datos['ente']),
            trim($datos['periodo']),
            (int) $datos['importe'],
            CarbonImmutable::parse($datos['vence_el']),
            Actor::desde($request)->userId(),
        );

        return $this->ficha($caso, 'La cuota quedó cargada.');
    }

    public function pedirDenuncia(Request $request, string $caso, MantenimientoDel08Action $accion): JsonResponse
    {
        $request->validate(['requerida' => ['required', 'boolean']]);
        $accion->pedirDenuncia($caso, $request->boolean('requerida'), Actor::desde($request)->userId());

        return $this->ficha($caso, 'Quedó guardado si lleva denuncia de venta.');
    }

    public function volverALaBaja(Request $request, string $caso, VolverALaBajaAction $accion): JsonResponse
    {
        $request->validate(['motivo' => ['required', 'string', 'max:500']], ['motivo.required' => 'Escribí por qué vuelve a la baja.']);
        $accion->execute($caso, $request->string('motivo')->trim()->toString(), Actor::desde($request)->userId());

        return $this->ficha($caso, 'El vehículo vuelve al circuito de baja.');
    }

    private function ficha(string $caso, ?string $mensaje = null): JsonResponse
    {
        $expediente = $this->expedientes->buscar($caso)->load(Casos08Query::RELACIONES);
        $resumen = $this->casos->porId($expediente->caso_id) ?? abort(404);

        return ApiResponse::success(new Caso08Resource($expediente, $resumen), $mensaje);
    }
}
