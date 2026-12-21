<?php

declare(strict_types=1);

namespace App\Modules\Predio\Http\Controllers;

use App\Modules\Casos\Contracts\CasoResumen;
use App\Modules\Casos\Contracts\FotoDelVehiculo;
use App\Modules\Casos\Contracts\FotosDelCaso;
use App\Modules\Predio\Application\Actions\CambiarUbicacionAction;
use App\Modules\Predio\Application\Actions\RecibirPorIdentificarAction;
use App\Modules\Predio\Application\Actions\RecibirVehiculoAction;
use App\Modules\Predio\Application\Queries\BuscarVehiculoQuery;
use App\Modules\Predio\Application\Queries\PiezasEsperadasQuery;
use App\Modules\Predio\Application\Queries\RecepcionDeCadaVehiculoQuery;
use App\Modules\Predio\Application\Queries\RecepcionesDelDiaQuery;
use App\Modules\Predio\Application\Queries\VehiculosEsperadosQuery;
use App\Modules\Predio\Application\Services\MarcaDelVehiculo;
use App\Modules\Predio\Application\Services\VeredictoDeRecepcion;
use App\Modules\Predio\Contracts\UbicacionActual;
use App\Modules\Predio\Contracts\UbicacionDeVehiculos;
use App\Modules\Predio\Domain\Enums\SituacionVehiculo;
use App\Modules\Predio\Domain\Models\Recepcion;
use App\Modules\Predio\Http\Requests\BuscarVehiculoRequest;
use App\Modules\Predio\Http\Requests\CambioDeUbicacionRequest;
use App\Modules\Predio\Http\Requests\FotoDeRecepcionRequest;
use App\Modules\Predio\Http\Requests\PorIdentificarRequest;
use App\Modules\Predio\Http\Requests\RecepcionesDelDiaRequest;
use App\Modules\Predio\Http\Requests\RecepcionRequest;
use App\Shared\Auth\Actor;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/** La pantalla del receptor en el celular (§6.2, C.3): qué vehículo es, si está apto y dónde queda. */
final readonly class RecepcionController
{
    public function __construct(
        private UbicacionDeVehiculos $ubicaciones,
        private VeredictoDeRecepcion $veredicto,
        private MarcaDelVehiculo $marca,
        private FotosDelCaso $fotos,
    ) {}

    public function buscar(BuscarVehiculoRequest $request, BuscarVehiculoQuery $vehiculos, RecepcionDeCadaVehiculoQuery $recepciones): JsonResponse
    {
        $casos = $vehiculos->buscar($request->texto());
        $casoIds = array_map(fn (CasoResumen $caso): int => $caso->id, $casos);
        $lugares = $this->ubicaciones->actuales($casoIds);
        $fotos = $this->fotos->de($casoIds);
        $recibidos = $recepciones->de($casoIds);

        return ApiResponse::success(array_map(
            fn (CasoResumen $caso): array => $this->vehiculo($caso, $lugares[$caso->id] ?? null, $fotos[$caso->id] ?? [])
                + ['recepcion_uuid' => $recibidos[$caso->id] ?? null],
            $casos,
        ));
    }

    /** Los que el celular se guarda para poder recibir sin señal (§4): cada uno ya con sus piezas. */
    public function esperados(VehiculosEsperadosQuery $esperados, PiezasEsperadasQuery $piezas): JsonResponse
    {
        $casos = $esperados->todos();
        $fotos = $this->fotos->de(array_map(fn (CasoResumen $caso): int => $caso->id, $casos));

        return ApiResponse::success(array_map(
            fn (CasoResumen $caso): array => $this->vehiculo($caso, null, $fotos[$caso->id] ?? []) + ['recepcion_uuid' => null, 'piezas' => $piezas->de($caso->uuid)],
            $casos,
        ));
    }

    /** La lista que administración controla a diario (§6.2). */
    public function delDia(RecepcionesDelDiaRequest $request, RecepcionesDelDiaQuery $recepciones): JsonResponse
    {
        $porPagina = ApiResponse::perPage($request);

        return ApiResponse::paginated($request->boolean('sin_identificar')
            ? $recepciones->sinIdentificar($porPagina)
            : $recepciones->de($request->dia(), $porPagina));
    }

    public function recibir(RecepcionRequest $request, RecibirVehiculoAction $recibir): JsonResponse
    {
        $registrada = $recibir->execute($request->toData(), Actor::desde($request)->userId());
        $datos = $this->resumen($registrada->recepcion);

        return $registrada->nueva
            ? ApiResponse::created($datos, 'Vehículo recibido.')
            : ApiResponse::success($datos, 'Ese vehículo ya estaba recibido.');
    }

    /** Se pueden seguir sumando después de recibido (§6.2). La misma foto dos veces no se duplica. */
    public function sumarFoto(FotoDeRecepcionRequest $request, Recepcion $recepcion): JsonResponse
    {
        $foto = $request->foto();
        $uuid = $this->fotos->agregarDeRecepcion(
            $recepcion->caso_id,
            (string) $foto->get(),
            (string) $foto->getMimeType(),
            $foto->getClientOriginalName(),
            $recepcion->id,
            Actor::desde($request)->userId(),
        );

        return ApiResponse::created(['uuid' => $uuid], 'Foto guardada.');
    }

    /** Las piezas que la pantalla da por presentes: el receptor marca solo las diferencias. */
    public function piezasEsperadas(string $caso, PiezasEsperadasQuery $piezas): JsonResponse
    {
        return ApiResponse::success($piezas->de($caso));
    }

    public function recibirPorIdentificar(PorIdentificarRequest $request, RecibirPorIdentificarAction $recibir): JsonResponse
    {
        $registrada = $recibir->execute($request->toData(), Actor::desde($request)->userId());
        $datos = $this->resumen($registrada->recepcion);

        return $registrada->nueva
            ? ApiResponse::created($datos, 'Vehículo registrado. Le avisamos a administración para que complete sus datos.')
            : ApiResponse::success($datos, 'Ese vehículo ya estaba registrado.');
    }

    public function cambiarUbicacion(CambioDeUbicacionRequest $request, string $caso, CambiarUbicacionAction $cambiar): JsonResponse
    {
        $lugar = $cambiar->execute($request->uuidDelCelular(), $caso, $request->sectorUuid(), Actor::desde($request)->userId());

        return ApiResponse::success([
            'ubicacion' => $this->ubicaciones->actual($lugar->ubicacion->caso_id)?->etiqueta,
        ], 'Ubicación cambiada.');
    }

    /**
     * @param  list<FotoDelVehiculo>  $fotos  contra las que el receptor compara (§6.2)
     * @return array<string, mixed>
     */
    private function vehiculo(CasoResumen $caso, ?UbicacionActual $lugar, array $fotos): array
    {
        $aptitud = $this->veredicto->de($caso);

        return [
            'uuid' => $caso->uuid,
            'rp' => $caso->rp,
            'tipo_caso' => $caso->tipoCaso,
            'dominio' => $caso->dominio,
            'marca' => $caso->marca,
            'modelo' => $caso->modelo,
            'version' => $caso->submodelo,
            'anio' => $caso->anio,
            'numero_chasis' => $caso->numeroChasis,
            'marca_fisica' => $this->marca->de($caso->tipoCaso)?->value,
            'apto' => $aptitud->apto,
            'motivo_no_apto' => $aptitud->motivo,
            // El que está parado en un predio no se recibe de nuevo; el que viaja de uno a otro, sí.
            'en_predio' => $lugar?->situacion === SituacionVehiculo::EnPredio->value,
            'ubicacion' => $lugar?->etiqueta,
            'fotos' => array_map(fn (FotoDelVehiculo $foto): array => $foto->paraMostrar(), $fotos),
        ];
    }

    /** @return array<string, mixed> */
    private function resumen(Recepcion $recepcion): array
    {
        return [
            'uuid' => $recepcion->uuid,
            'recibida_at' => $recepcion->recibida_at->toIso8601String(),
            'apto' => $recepcion->apto,
            'motivo_no_apto' => $recepcion->motivo_no_apto,
            'por_identificar' => $recepcion->por_identificar,
            'comentario' => $recepcion->comentario,
            'ubicacion' => $this->ubicaciones->actual($recepcion->caso_id)?->etiqueta,
        ];
    }
}
