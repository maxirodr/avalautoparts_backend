<?php

declare(strict_types=1);

namespace App\Modules\Casos\Contracts;

/**
 * Un caso del sistema actual tal como llega en la carga inicial (§10, E1-IMP-03; modelo-datos §16.1).
 * Las fechas van AAAA-MM-DD; `tipoCaso`, `variante08` y `tipoVehiculo` con los valores de los enums de Casos.
 */
final readonly class CasoMigrado
{
    public function __construct(
        public int $rp,
        public string $tipoCaso,
        public ?string $fechaAlta = null,
        public ?string $variante08 = null,
        public bool $complicado = false,
        /** Con fecha de histórico: el caso ya está cerrado en el sistema actual. */
        public ?string $historicoAt = null,
        public ?string $numeroSiniestro = null,
        public ?string $numeroFormulario04d = null,
        public ?string $dominio = null,
        public ?int $marcaId = null,
        public ?int $modeloId = null,
        public ?string $submodelo = null,
        public ?string $tipoVehiculo = null,
        public ?string $marcaMotor = null,
        public ?string $numeroMotor = null,
        public ?string $marcaChasis = null,
        public ?string $numeroChasis = null,
        public ?int $companiaId = null,
        public ?string $datosRetiro = null,
        public ?string $retiroLocalidad = null,
        public ?string $comentario = null,
    ) {}
}
