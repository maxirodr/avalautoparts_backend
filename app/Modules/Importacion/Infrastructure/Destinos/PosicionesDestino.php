<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\FilaRechazadaException;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;
use App\Modules\Importacion\Domain\Rules\Texto;
use App\Modules\Predio\Contracts\CargaDeUbicaciones;
use App\Modules\Predio\Contracts\Ubicaciones;
use App\Modules\Predio\Contracts\VehiculoImportado;
use App\Modules\Stock\Contracts\RegistroPiezasMigradas;
use App\Shared\Exceptions\ReglaDeNegocioException;
use DateTimeImmutable;

/**
 * E1-IMP-05: cada vehículo queda en su sector del predio elegido (Predio) con las piezas que le corresponden como
 * sugeridas (Stock). Un sector por encima del tope no corta la carga: entra y queda señalado para revisar (§10).
 */
final class PosicionesDestino extends DestinoConMapeoLegado
{
    public function __construct(
        MapeoLegadoRepository $mapeo,
        private readonly CasoLookup $casos,
        private readonly Ubicaciones $ubicaciones,
        private readonly CargaDeUbicaciones $carga,
        private readonly RegistroPiezasMigradas $piezas,
    ) {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $predio = ($corrida->ubicacionId === null ? null : $this->ubicaciones->porId($corrida->ubicacionId))
            ?? throw new FilaRechazadaException(new Motivo('falta_predio', 'La corrida no dice de qué predio es la planilla.'));
        $actorId = $corrida->actorId
            ?? throw new FilaRechazadaException(new Motivo('falta_quien_confirma', 'La corrida no dice quién la confirmó.'));
        $caso = $this->casos->porRp(self::entero($normalizados, 'rp') ?? 0)
            ?? throw new FilaRechazadaException(new Motivo('caso_inexistente', 'Ese RP no está cargado: importar primero los casos.'));
        $desde = self::texto($normalizados, 'desde');
        $avisos = [];

        $resultado = self::rechazandoReglas(fn () => $this->carga->ubicar(new VehiculoImportado(
            $caso->id,
            $predio->nombre,
            self::textoRequerido($normalizados, 'zona'),
            self::entero($normalizados, 'sector') ?? 0,
            $desde === null ? null : new DateTimeImmutable($desde),
        ), $actorId));

        if ($resultado->aviso !== null) {
            $avisos[] = new Motivo('tope_superado', 'El vehículo entró, pero el lugar ya estaba lleno: revisar la ocupación.');
        }

        $dominio = self::texto($normalizados, 'dominio');

        if ($dominio !== null && $caso->dominio !== null && self::sinSeparadores($dominio) !== self::sinSeparadores($caso->dominio)) {
            $avisos[] = new Motivo('dominio_distinto', 'El dominio de la planilla no coincide con el del caso de ese RP.');
        }

        try {
            $this->piezas->cargarSugeridas($caso->id, $actorId);
        } catch (ReglaDeNegocioException $e) {
            if ($e->regla !== 'falta_tipo_vehiculo') {
                throw new FilaRechazadaException(new Motivo($e->regla, $e->detalle()));
            }

            // El vehículo queda ubicado igual: las sugeridas se cargan cuando se completa el tipo en la ficha.
            $avisos[] = new Motivo('sin_piezas_sugeridas', 'El caso no dice si es auto, camioneta o camión: el vehículo quedó ubicado sin piezas sugeridas.');
        }

        return new EntidadAplicada('casos', $caso->id, $avisos);
    }

    private static function sinSeparadores(string $dominio): string
    {
        return str_replace(' ', '', Texto::claveNombre($dominio));
    }
}
