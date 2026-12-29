<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Casos\Contracts\CompaniaMigrada;
use App\Modules\Casos\Contracts\RegistroCompanias;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;

final class CompaniasDestino extends DestinoConMapeoLegado
{
    public function __construct(MapeoLegadoRepository $mapeo, private readonly RegistroCompanias $registro)
    {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $id = $this->conMapeo(
            self::texto($normalizados, 'id_origen'), 'compania', 'companias', $corrida->importacionId,
            fn (): int => $this->registro->registrarCompania(new CompaniaMigrada(
                razonSocial: self::textoRequerido($normalizados, 'razon_social'),
                cuit: self::texto($normalizados, 'cuit'),
                emails: self::lista($normalizados, 'email'),
                telefono: self::texto($normalizados, 'telefono'),
                direccion: self::texto($normalizados, 'direccion'),
            )),
        );

        return new EntidadAplicada('companias', $id);
    }
}
