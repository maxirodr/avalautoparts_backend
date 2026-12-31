<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Services;

use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Application\Data\FormularioData;
use App\Modules\Casos\Application\Data\VehiculoData;
use App\Modules\Casos\Contracts\VehiculosPartidos;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\FormularioBaja;
use App\Modules\Casos\Domain\Models\Modelo;
use App\Modules\Casos\Domain\Models\PiezaPedida;
use App\Modules\Casos\Domain\Models\Tramitador;
use App\Modules\Casos\Domain\Models\Vehiculo;
use App\Modules\Casos\Domain\ValueObjects\Dominio;
use App\Modules\Casos\Events\DatosDelVehiculoCambiados;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Escribe la ficha del caso (§6.1) dentro de la transacción de quien llama: compañía y tramitador de la lista,
 * variante del 08, el vehículo, los formularios con "cuál es cuál" y las piezas pedidas (§6.2).
 */
final class FichaDelCaso
{
    /** MySQL: fila hija sin padre (FK). */
    private const int FK_SIN_PADRE = 1452;

    public const string TIPO_DE_UN_PARTIDO = 'Ese vehículo ya está partido en chasis y cabina: no se le puede cambiar el tipo. La cabina solo existe en camionetas y camiones.';

    public function __construct(private readonly VehiculosPartidos $partidos) {}

    public function aplicar(Caso $caso, FichaCasoData $data, ?int $actorId, bool $conPiezas): void
    {
        $this->validarVariante($data);
        [$companiaId, $tramitadorId] = $this->companiaYTramitador($data->companiaUuid, $data->tramitadorUuid);

        $caso->fill([
            'tipo_caso' => $data->tipoCaso,
            'variante_08' => $data->variante08,
            'compania_id' => $companiaId,
            'tramitador_id' => $tramitadorId,
            'numero_siniestro' => $data->numeroSiniestro,
            'retiro_provincia_id' => $data->retiroProvinciaId,
            'retiro_localidad' => $data->retiroLocalidad,
            'datos_retiro' => $data->datosRetiro,
            'ubicacion_inicial_uuid' => $data->ubicacionInicialUuid,
            'comentario' => $data->comentario,
            'updated_by' => $actorId,
        ]);
        $caso->save();

        $this->guardarVehiculo($caso, $data->vehiculo, $actorId);
        $this->guardarFormularios($caso, $data, $actorId);

        if ($conPiezas) {
            $this->guardarPiezas($caso, $data, $actorId);
        }
    }

    private function validarVariante(FichaCasoData $data): void
    {
        if ($data->tipoCaso->es08() && $data->variante08 === null) {
            throw new ReglaDeNegocioException('caso_08_sin_variante', 'Elegí la variante del 08: recupero de robo o pago por diferencia.');
        }

        if (! $data->tipoCaso->es08() && $data->variante08 !== null) {
            throw new ReglaDeNegocioException('caso_variante_solo_08', 'La variante solo corresponde a los 08.');
        }
    }

    /** @return array{0: int|null, 1: int|null} */
    private function companiaYTramitador(?string $companiaUuid, ?string $tramitadorUuid): array
    {
        if ($companiaUuid === null) {
            if ($tramitadorUuid !== null) {
                throw new ReglaDeNegocioException('caso_tramitador_sin_compania', 'Elegí primero la compañía del tramitador.');
            }

            return [null, null];
        }

        $compania = Compania::query()->where('uuid', $companiaUuid)->first();

        if ($compania === null || ! $compania->activo) {
            throw new ReglaDeNegocioException('caso_compania_invalida', 'La compañía no está en la lista o está dada de baja.');
        }

        if ($tramitadorUuid === null) {
            return [$compania->id, null];
        }

        $tramitador = Tramitador::query()->where('uuid', $tramitadorUuid)->where('compania_id', $compania->id)->first();

        if ($tramitador === null || ! $tramitador->activo) {
            throw new ReglaDeNegocioException('caso_tramitador_invalido', 'El tramitador no es de esa compañía o está dado de baja.');
        }

        return [$compania->id, $tramitador->id];
    }

    private function guardarVehiculo(Caso $caso, VehiculoData $data, ?int $actorId): void
    {
        if ($data->modeloId !== null) {
            $modelo = Modelo::query()->find($data->modeloId);

            if ($modelo === null || $modelo->marca_id !== $data->marcaId) {
                throw new ReglaDeNegocioException('caso_modelo_de_otra_marca', 'El modelo no corresponde a la marca elegida.');
            }
        }

        $vehiculo = Vehiculo::query()->firstOrNew(['caso_id' => $caso->id]);
        // Las partes copian el tipo del vehículo (§6.4, D-281): con el vehículo partido, el tipo ya no se toca.
        if ($vehiculo->exists && $vehiculo->tipo_vehiculo !== $data->tipoVehiculo && $this->partidos->estaPartido($caso->id)) {
            throw new ReglaDeNegocioException('vehiculo_partido', self::TIPO_DE_UN_PARTIDO);
        }
        $vehiculo->fill([
            'dominio' => Dominio::normalizar($data->dominio),
            'marca_id' => $data->marcaId,
            'modelo_id' => $data->modeloId,
            'submodelo' => $data->submodelo,
            'anio' => $data->anio,
            'tipo_vehiculo' => $data->tipoVehiculo,
            'combustible_id' => $data->combustibleId,
            'tiene_gnc' => $data->tieneGnc,
            'color_id' => $data->colorId,
            'marca_motor' => $data->marcaMotor,
            'numero_motor' => $data->numeroMotor,
            'marca_chasis' => $data->marcaChasis,
            'numero_chasis' => $data->numeroChasis,
            'updated_by' => $actorId,
        ]);
        $vehiculo->created_by ??= $actorId;
        $vehiculo->save();

        // Al darlo de alta wasChanged() es falso: todavía no hay nada suyo a la vista de nadie.
        if ($vehiculo->wasChanged(['marca_id', 'modelo_id', 'submodelo', 'anio', 'combustible_id'])) {
            event(new DatosDelVehiculoCambiados($caso->id));
        }
    }

    private function guardarFormularios(Caso $caso, FichaCasoData $data, ?int $actorId): void
    {
        $partes = $data->tipoCaso->partesDeFormulario();
        $tipo = $data->tipoCaso->tipoFormulario();

        foreach ($data->formularios as $formulario) {
            if (! in_array($formulario->parte, $partes, true) || $tipo === null) {
                throw new ReglaDeNegocioException(
                    'caso_formulario_no_corresponde',
                    "Un caso {$data->tipoCaso->etiqueta()} no lleva formulario de {$formulario->parte->etiqueta()}.",
                );
            }
        }

        FormularioBaja::query()->where('caso_id', $caso->id)
            ->whereNotIn('parte', array_map(fn ($p) => $p->value, $partes))->delete();

        foreach ($data->formularios as $formulario) {
            $this->guardarFormulario($caso, $formulario, $tipo, $actorId);
        }
    }

    private function guardarFormulario(Caso $caso, FormularioData $data, mixed $tipo, ?int $actorId): void
    {
        $formulario = FormularioBaja::query()->firstOrNew(['caso_id' => $caso->id, 'parte' => $data->parte]);
        $formulario->fill([
            'tipo' => $tipo,
            'numero_formulario' => $data->numeroFormulario,
            'numero_control' => $data->numeroControl,
            'numero_certificado_baja' => $data->numeroCertificadoBaja,
            'numero_tramite' => $data->numeroTramite,
            'fecha' => $data->fecha,
            'updated_by' => $actorId,
        ]);
        $formulario->created_by ??= $actorId;

        try {
            $formulario->save();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaDeNegocioException('formulario_repetido', "El formulario {$data->numeroFormulario} ya está cargado en otro caso.");
        }
    }

    private function guardarPiezas(Caso $caso, FichaCasoData $data, ?int $actorId): void
    {
        PiezaPedida::query()->where('caso_id', $caso->id)->delete();

        $filas = [];
        foreach ($data->piezasPedidas as $pieza) {
            $filas[$pieza->piezaCatalogoUuid] = [
                'caso_id' => $caso->id,
                'pieza_catalogo_uuid' => $pieza->piezaCatalogoUuid,
                'recuperable' => $pieza->recuperable && ! $data->tipoCaso->sinDocumentacionPorOrigen(),
                'created_at' => now(),
                'created_by' => $actorId,
            ];
        }

        if ($filas === []) {
            return;
        }

        try {
            PiezaPedida::query()->insert(array_values($filas));
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === self::FK_SIN_PADRE) {
                throw new ReglaDeNegocioException('caso_pieza_inexistente', 'Alguna de las piezas elegidas no está en el catálogo.');
            }

            throw $e;
        }
    }
}
