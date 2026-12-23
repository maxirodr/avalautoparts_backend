<?php

declare(strict_types=1);

use App\Modules\Stock\Domain\Models\FotoPieza;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Shared\Archivos\Fotos\FotoProcesada;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\Recorte;
use Illuminate\Support\Facades\Storage;
use Tests\Modules\Stock\Support\Piezas;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    Storage::fake('local');
    app()->instance(ProcesadorFotos::class, new class implements ProcesadorFotos
    {
        public function normalizar(string $contenido, string $mime): FotoProcesada
        {
            return new FotoProcesada('n:'.sha1($contenido), 'image/jpeg', 800, 600, 800, 600);
        }

        public function a3x2(string $contenido, string $mime, ?Recorte $recorte = null): FotoProcesada
        {
            throw new LogicException('La foto de una pieza no se recorta.');
        }

        public function miniatura(string $contenido, string $mime): string
        {
            return 'mini:'.$contenido;
        }
    });
    $this->pieza = Piezas::nueva();
    $this->subir = fn (string $relleno) => $this->post(
        "/api/v1/stock/piezas/{$this->pieza->uuid}/fotos",
        ['foto' => archivoSubido('foto.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00{$relleno}\xFF\xD9")],
        ['Accept' => 'application/json'],
    );
});

it('la foto de la pieza se ve en el mostrador y en la ficha, en lugar de la del vehículo', function (): void {
    actingAsRolInicial('Buscador');
    ($this->subir)('una')->assertCreated();
    expect(MostradorPieza::query()->sole()->foto_es_del_caso)->toBeFalse();

    actingAsRolInicial('Vendedor');
    $url = $this->getJson('/api/v1/stock/mostrador')->assertOk()
        ->assertJsonPath('data.0.foto_es_del_vehiculo', false)->json('data.0.foto_url');
    $this->getJson("/api/v1/stock/piezas/{$this->pieza->uuid}")->assertOk()
        ->assertJsonCount(1, 'data.fotos')->assertJsonPath('data.fotos.0.url', $url);
    $this->get($url)->assertOk();

    actingAsRolInicial('Colaborador externo');
    $this->get($url, ['Accept' => 'application/json'])->assertForbidden();
});

it('cada pieza lleva hasta tres fotos, y reenviar una no la duplica', function (): void {
    actingAsRolInicial('Predio');
    $primera = ($this->subir)('una')->assertCreated()->json('data.uuid');
    ($this->subir)('dos')->assertCreated();
    ($this->subir)('tres')->assertCreated();

    ($this->subir)('una')->assertCreated()->assertJsonPath('data.uuid', $primera);
    ($this->subir)('cuatro')->assertUnprocessable()->assertJsonPath('errors.regla', 'tope_de_fotos');
    expect(FotoPieza::query()->count())->toBe(3);
});

it('sumar una foto pide el permiso de confirmar piezas', function (): void {
    actingAsRolInicial('Vendedor');

    ($this->subir)('una')->assertForbidden();
});
