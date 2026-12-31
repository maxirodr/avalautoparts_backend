<?php

declare(strict_types=1);

namespace App\Modules\Stock\Contracts;

/**
 * Una pieza que ya salió de un vehículo y está en un depósito, igual o equivalente a la que se quiere mandar a desarmar
 * (§6.5 «aviso de stock existente»). `equivalente`: es de otro modelo o de otro año y sirve igual por su `codigo` de
 * equivalencia; false = es del mismo modelo y año.
 */
final readonly class PiezaYaEnDeposito
{
    public function __construct(
        public string $uuid,
        public ?int $rp,
        public ?string $oblea,
        public ?string $marca,
        public ?string $modelo,
        public ?string $version,
        public ?int $anio,
        public string $donde,
        public bool $equivalente,
        public ?string $codigo,
    ) {}
}
