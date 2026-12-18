<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Database\Factories;

use App\Modules\Tramites\Domain\Enums\ClasePiezaCatalogo;
use App\Modules\Tramites\Domain\Enums\OrigenPiezaCatalogo;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PiezaCatalogo> */
final class PiezaCatalogoFactory extends Factory
{
    protected $model = PiezaCatalogo::class;

    public function definition(): array
    {
        return [
            'codigo_oficial' => (string) fake()->unique()->numberBetween(9000, 9999),
            'descripcion' => 'PIEZA DE PRUEBA '.fake()->unique()->numberBetween(1, 99999),
            'clase' => ClasePiezaCatalogo::Apc,
            'aplica_auto' => true,
            'aplica_camioneta' => true,
            'aplica_camion' => true,
            'requiere_ingeniero' => false,
            'tiene_numero_grabado' => false,
            'condicion_entrega' => null,
            'origen' => OrigenPiezaCatalogo::Oficial,
            'activo' => true,
        ];
    }

    public function soloCamion(): self
    {
        return $this->state([
            'clase' => ClasePiezaCatalogo::C,
            'aplica_auto' => false,
            'aplica_camioneta' => false,
        ]);
    }

    public function inactiva(): self
    {
        return $this->state(['activo' => false]);
    }
}
