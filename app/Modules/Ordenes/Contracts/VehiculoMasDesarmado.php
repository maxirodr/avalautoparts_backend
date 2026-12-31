<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Contracts;

/**
 * Un renglón de la lista de los más desarmados (§6.5): el vehículo, dónde está, cuánto se le sacó y cuánto le queda,
 * y cuántas órdenes de desarme tiene abiertas. Es información para decidir; la decisión es de quien supervisa.
 */
final readonly class VehiculoMasDesarmado
{
    /**
     * @param  array{total: int, puestas: int, desarmadas: int, en_deposito: int, entregadas: int, dadas_de_baja: int}  $piezas
     */
    public function __construct(
        public int $casoId,
        public string $casoUuid,
        public ?int $rp,
        public ?string $marca,
        public ?string $modelo,
        public ?int $anio,
        public ?string $ubicacion,
        public ?string $dondeEsta,
        public array $piezas,
        public int $porcentajeDesarmado,
        public int $ordenesAbiertas,
    ) {}

    /** @return array<string, mixed> */
    public function aArray(): array
    {
        return [
            'vehiculo' => [
                'caso_uuid' => $this->casoUuid, 'rp' => $this->rp, 'marca' => $this->marca, 'modelo' => $this->modelo,
                'anio' => $this->anio, 'ubicacion' => $this->ubicacion, 'donde_esta' => $this->dondeEsta,
            ],
            'piezas' => $this->piezas,
            'porcentaje_desarmado' => $this->porcentajeDesarmado,
            'ordenes_abiertas' => $this->ordenesAbiertas,
        ];
    }
}
