<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure\Destinos;

use App\Modules\Casos\Contracts\RegistroMarcasModelos;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;
use App\Modules\Importacion\Domain\Ports\MapeoLegadoRepository;

final class MarcasModelosDestino extends DestinoConMapeoLegado
{
    public function __construct(MapeoLegadoRepository $mapeo, private readonly RegistroMarcasModelos $registro)
    {
        parent::__construct($mapeo);
    }

    public function aplicar(array $normalizados, int $importacionId): EntidadAplicada
    {
        $marcaId = $this->conMapeo(
            self::texto($normalizados, 'id_marca'), 'marca', 'marcas', $importacionId,
            fn (): int => $this->registro->registrarMarca(self::textoRequerido($normalizados, 'marca')),
        );

        $modelo = self::texto($normalizados, 'modelo');

        if ($modelo === null) {
            return new EntidadAplicada('marcas', $marcaId);
        }

        $modeloId = $this->conMapeo(
            self::texto($normalizados, 'id_modelo'), 'modelo', 'modelos', $importacionId,
            fn (): int => $this->registro->registrarModelo($marcaId, $modelo),
        );

        return new EntidadAplicada('modelos', $modeloId);
    }
}
