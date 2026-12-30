<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Casos\Contracts\CasoMigrado;
use App\Modules\Casos\Contracts\RegistroCasosMigrados;
use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Casos\Contracts\RegistroMarcasModelos;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;
use App\Modules\Importacion\Domain\Rules\Cuit;
use App\Modules\Tramites\Contracts\RegistroTramitesMigrados;

/**
 * E1-IMP-03: el caso con su RP tal cual, su ficha y su vehículo (Casos), y su trámite en el estado en que está
 * (Tramites). Todo en la transacción de la fila: si algo se rechaza, no queda ni el caso ni el trámite.
 */
final class CasosDestino extends DestinoConMapeoLegado
{
    public function __construct(
        MapeoLegadoRepository $mapeo,
        private readonly RegistroCasosMigrados $casos,
        private readonly RegistroTramitesMigrados $tramites,
        private readonly RegistroMarcasModelos $marcas,
        private readonly RegistroCompanias $companias,
    ) {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $avisos = [];
        $rp = self::entero($normalizados, 'rp') ?? 0;
        $companiaId = $this->compania(self::texto($normalizados, 'empresa'), $avisos);
        [$marcaId, $modeloId] = $this->marcaYModelo(self::texto($normalizados, 'marca'), self::texto($normalizados, 'modelo'));
        $tipoCaso = self::textoRequerido($normalizados, 'tipo_caso');

        $registrado = self::rechazandoReglas(fn () => $this->casos->registrar(new CasoMigrado(
            rp: $rp,
            tipoCaso: $tipoCaso,
            fechaAlta: self::texto($normalizados, 'fecha'),
            variante08: self::texto($normalizados, 'variante_08'),
            complicado: self::siNo($normalizados, 'marca_complicado') === true,
            historicoAt: self::texto($normalizados, 'fecha_historico'),
            numeroSiniestro: self::texto($normalizados, 'siniestro'),
            numeroFormulario04d: self::texto($normalizados, 'numero_04d'),
            dominio: self::texto($normalizados, 'dominio'),
            marcaId: $marcaId,
            modeloId: $modeloId,
            submodelo: self::texto($normalizados, 'submodelo'),
            tipoVehiculo: self::texto($normalizados, 'tipo_vehiculo'),
            marcaMotor: self::texto($normalizados, 'marca_motor'),
            numeroMotor: self::texto($normalizados, 'numero_motor'),
            marcaChasis: self::texto($normalizados, 'marca_chasis'),
            numeroChasis: self::texto($normalizados, 'numero_chasis'),
            companiaId: $companiaId,
            datosRetiro: self::texto($normalizados, 'datos_retiro'),
            retiroLocalidad: self::texto($normalizados, 'localidad'),
            comentario: self::texto($normalizados, 'comentario'),
        ), $corrida->actorId));

        if (! $registrado->creado) {
            return new EntidadAplicada('casos', $registrado->casoId, [
                new Motivo('caso_ya_cargado', 'Ese RP ya estaba cargado: no se tocó.'),
            ]);
        }

        $this->mapeo->registrar('caso', (string) $rp, 'casos', $registrado->casoId, $corrida->importacionId);
        self::rechazandoReglas(fn () => $this->tramites->registrar(
            $registrado->casoId,
            $tipoCaso,
            self::textoRequerido($normalizados, 'estado_tramite'),
            null,
            $corrida->actorId,
        ));

        return new EntidadAplicada('casos', $registrado->casoId, $avisos);
    }

    /** @param  list<Motivo>  $avisos */
    private function compania(?string $empresa, array &$avisos): ?int
    {
        if ($empresa === null) {
            return null;
        }

        $cuit = Cuit::normalizar($empresa);
        $id = $cuit !== null ? $this->companias->buscarCompaniaPorCuit($cuit) : $this->companias->buscarCompaniaPorRazonSocial($empresa);

        if ($id === null) {
            $avisos[] = new Motivo('compania_no_encontrada', 'La compañía no está cargada (o hay más de una con ese nombre): el caso entró sin compañía.');
        }

        return $id;
    }

    /** @return array{0: int|null, 1: int|null} */
    private function marcaYModelo(?string $marca, ?string $modelo): array
    {
        if ($marca === null) {
            return [null, null];
        }

        $marcaId = $this->marcas->registrarMarca($marca);

        return [$marcaId, $modelo === null ? null : $this->marcas->registrarModelo($marcaId, $modelo)];
    }
}
