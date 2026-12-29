<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Casos\Contracts\RegistroTransportes;
use App\Modules\Casos\Contracts\TransporteMigrado;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;

final class TransportesDestino extends DestinoConMapeoLegado
{
    public function __construct(MapeoLegadoRepository $mapeo, private readonly RegistroTransportes $registro)
    {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $id = $this->conMapeo(
            self::texto($normalizados, 'id_origen'), 'transporte', 'transportes', $corrida->importacionId,
            fn (): int => $this->registro->registrarTransporte(new TransporteMigrado(
                razonSocial: self::textoRequerido($normalizados, 'razon_social'),
                cuit: self::texto($normalizados, 'cuit'),
                emails: self::lista($normalizados, 'email'),
                telefono: self::texto($normalizados, 'telefono'),
                direccion: self::texto($normalizados, 'direccion'),
                propio: self::siNo($normalizados, 'propio'),
            )),
        );

        return new EntidadAplicada('transportes', $id);
    }
}
