<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Casos\Contracts\TramitadorMigrado;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\FilaRechazadaException;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;
use App\Modules\Importacion\Domain\Rules\Cuit;

final class TramitadoresDestino extends DestinoConMapeoLegado
{
    public function __construct(MapeoLegadoRepository $mapeo, private readonly RegistroCompanias $registro)
    {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $companiaId = $this->companiaId(self::textoRequerido($normalizados, 'compania'));

        $id = $this->conMapeo(
            self::texto($normalizados, 'id_origen'), 'tramitador', 'tramitadores', $corrida->importacionId,
            fn (): int => $this->registro->registrarTramitador($companiaId, new TramitadorMigrado(
                nombre: self::textoRequerido($normalizados, 'nombre'),
                email: self::lista($normalizados, 'email')[0] ?? '',
                telefono: self::texto($normalizados, 'telefono'),
            )),
        );

        return new EntidadAplicada('tramitadores', $id);
    }

    private function companiaId(string $compania): int
    {
        $cuit = Cuit::normalizar($compania);
        $id = $cuit !== null
            ? $this->registro->buscarCompaniaPorCuit($cuit)
            : $this->registro->buscarCompaniaPorRazonSocial($compania);

        if ($id === null) {
            throw new FilaRechazadaException(new Motivo(
                'compania_inexistente',
                'La compañía no está cargada, o hay más de una con ese nombre: importar primero las compañías.',
            ));
        }

        return $id;
    }
}
