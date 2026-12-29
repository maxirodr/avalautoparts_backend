<?php

declare(strict_types=1);

use App\Modules\Casos\Contracts\PredioParaLaLogistica;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
});

/** Un predio de mentira: Casos solo conoce el contrato. */
function predioDeLaLogistica(array $aptitudes, array $lugares = []): object
{
    $doble = new class($aptitudes, $lugares) implements PredioParaLaLogistica
    {
        /** @var list<list<int>> */
        public array $pedidos = [];

        public function __construct(private array $aptitudes, private array $lugares) {}

        public function aptitudes(array $casoIds): array
        {
            $this->pedidos[] = $casoIds;

            return array_intersect_key($this->aptitudes, array_flip($casoIds));
        }

        public function lugaresLibres(): array
        {
            return $this->lugares;
        }
    };
    app()->instance(PredioParaLaLogistica::class, $doble);

    return $doble;
}

it('cada vehículo de la logística dice si está apto, pidiendo los de la página de una vez', function (): void {
    $apto = casoDePrueba();
    $noApto = casoDePrueba(dominio: 'ZZ888ZZ');
    $predio = predioDeLaLogistica([
        $apto->id => ['apto' => true, 'motivo' => null],
        $noApto->id => ['apto' => false, 'motivo' => 'El trámite de baja todavía no está cargado.'],
    ]);
    actingAsRolInicial('Depósito y logística');

    $vehiculos = collect($this->getJson('/api/v1/casos/logistica/vehiculos')->assertOk()->json('data'))->keyBy('uuid');

    expect($vehiculos[$apto->uuid])->toMatchArray(['apto' => true, 'motivo_no_apto' => null])
        ->and($vehiculos[$noApto->uuid])->toMatchArray(['apto' => false, 'motivo_no_apto' => 'El trámite de baja todavía no está cargado.'])
        ->and($predio->pedidos)->toHaveCount(1)
        ->and($predio->pedidos[0])->toEqualCanonicalizing([$apto->id, $noApto->id]);
});

it('los lugares libres de cada predio los da el predio', function (): void {
    $lugares = [['uuid' => '01a2c1d6-c6ed-7581-876a-d36089854081', 'nombre' => 'La Loma', 'tope' => 10, 'ocupados' => 4, 'libres' => 6]];
    predioDeLaLogistica([], $lugares);
    actingAsRolInicial('Administración');

    $this->getJson('/api/v1/casos/logistica/lugares-libres')->assertOk()->assertJsonPath('data', $lugares);
});

it('con el predio de verdad, el vehículo con la baja sin enviar no está apto, y dice por qué', function (): void {
    $caso = casoDePrueba();
    sectorDePrueba();
    actingAsRolInicial('Administración');

    $this->getJson('/api/v1/casos/logistica/vehiculos')->assertOk()
        ->assertJsonPath('data.0.uuid', $caso->uuid)
        ->assertJsonPath('data.0.apto', false)
        ->assertJsonPath('data.0.motivo_no_apto', 'La documentación todavía no está en Bahía Blanca y el trámite de baja no se envió.');
    $this->getJson('/api/v1/casos/logistica/lugares-libres')->assertOk()->assertJsonStructure(['data' => [['uuid', 'nombre', 'tope', 'ocupados', 'libres']]]);
});

it('los lugares libres los mira quien mira la logística; los demás no', function (string $rol, bool $puede): void {
    actingAsRolInicial($rol);

    $respuesta = $this->getJson('/api/v1/casos/logistica/lugares-libres');
    $puede ? $respuesta->assertOk() : $respuesta->assertForbidden();
})->with([
    'administración' => ['Administración', true],
    'depósito' => ['Depósito y logística', true],
    'supervisión' => ['Supervisión y dirección', true],
    'solo lectura' => ['Solo lectura', true],
    'predio' => ['Predio', false],
    'vendedor' => ['Vendedor', false],
    'facturación' => ['Facturación', false],
]);

it('sin sesión no responde', function (): void {
    $this->getJson('/api/v1/casos/logistica/lugares-libres')->assertUnauthorized();
});
