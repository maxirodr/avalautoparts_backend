<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Data;

use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\Variante08;

/**
 * Lo que carga administración en el alta (o al completar un "por identificar"): la ficha del vehículo, la compañía,
 * el siniestro, los formularios y las piezas que se piden (§6.1, §6.2).
 */
final readonly class FichaCasoData
{
    /**
     * @param  list<FormularioData>  $formularios
     * @param  list<PiezaPedidaData>  $piezasPedidas
     */
    public function __construct(
        public TipoCaso $tipoCaso,
        public ?Variante08 $variante08,
        public ?string $companiaUuid,
        public ?string $tramitadorUuid,
        public ?string $numeroSiniestro,
        public VehiculoData $vehiculo,
        public array $formularios,
        public array $piezasPedidas,
        public ?int $retiroProvinciaId,
        public ?string $retiroLocalidad,
        public ?string $datosRetiro,
        public ?string $comentario,
        public ?string $borradorClave = null,
        public ?string $ubicacionInicialUuid = null,
    ) {}
}
