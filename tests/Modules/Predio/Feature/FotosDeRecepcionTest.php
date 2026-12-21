<?php

declare(strict_types=1);

use App\Modules\Predio\Domain\Models\Recepcion;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use App\Shared\Archivos\Fotos\FotoProcesada;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\Recorte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Modules\Stock\Support\Piezas;
use Tests\Modules\Tramites\Support\TramiteDeCasoFalso;

beforeEach(function (): void {
    sembrarBase();
    $this->withHeaders(['Origin' => ORIGEN_SPA, 'Referer' => ORIGEN_SPA.'/']);
    TramiteDeCasoFalso::instalar();
    Storage::fake('local');
    app()->instance(ProcesadorFotos::class, new class implements ProcesadorFotos
    {
        public function normalizar(string $contenido, string $mime): FotoProcesada
        {
            return new FotoProcesada('n:'.sha1($contenido), 'image/jpeg', 800, 600, 800, 600);
        }

        public function a3x2(string $contenido, string $mime, ?Recorte $recorte = null): FotoProcesada
        {
            return new FotoProcesada('3x2:'.sha1($contenido), 'image/jpeg', 1149, 766, 766, 1149);
        }

        public function miniatura(string $contenido, string $mime): string
        {
            return 'mini:'.$contenido;
        }
    });

    $this->receptor = actingAsRolInicial('Predio');
    $uuid = Str::uuid7()->toString();
    $this->postJson('/api/v1/predio/recepciones', [
        'uuid' => $uuid, 'caso_uuid' => casoConId(1, rp: 99001, dominio: 'ZZ999ZZ')->uuid, 'sector_uuid' => sectorDePrueba()->uuid,
    ])->assertCreated();
    $this->recepcion = Recepcion::query()->where('uuid', $uuid)->sole();
    $this->subir = fn (string $contenido) => $this->post(
        "/api/v1/predio/recepciones/{$uuid}/fotos",
        ['foto' => archivoSubido('foto.jpg', $contenido)],
        ['Accept' => 'application/json'],
    );
    $this->jpeg = fn (string $relleno): string => "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00{$relleno}\xFF\xD9";
});

it('el receptor suma fotos después de recibido y quedan en el caso, con su recepción', function (): void {
    ($this->subir)(($this->jpeg)('una'))->assertCreated();
    ($this->subir)(($this->jpeg)('otra'))->assertCreated();

    $fotos = DB::table('fotos_caso')->where('caso_id', 1)->get();
    expect($fotos)->toHaveCount(2)
        ->and($fotos->pluck('recepcion_id')->unique()->all())->toBe([$this->recepcion->id])
        ->and($fotos->pluck('origen')->unique()->all())->toBe(['recepcion'])
        ->and($fotos->pluck('created_by')->unique()->all())->toBe([$this->receptor->id]);
});

it('el receptor ve las fotos del caso para comparar, y el mostrador la primera', function (): void {
    ($this->subir)(($this->jpeg)('una'))->assertCreated();
    Piezas::nueva(rp: 99001);
    $foto = $this->getJson('/api/v1/predio/vehiculos?buscar=99001')->assertOk()->assertJsonCount(1, 'data.0.fotos')
        ->assertJsonPath('data.0.recepcion_uuid', Recepcion::query()->sole()->uuid)->json('data.0.fotos.0');
    $this->get($foto['url'])->assertOk();

    actingAsRolInicial('Vendedor');
    $pieza = $this->getJson('/api/v1/stock/mostrador')->assertOk()
        ->assertJsonPath('data.0.foto_url', $foto['url'])->assertJsonPath('data.0.foto_es_del_vehiculo', true)->json('data.0.uuid');
    $this->getJson("/api/v1/stock/piezas/{$pieza}")->assertJsonPath('data.fotos_del_vehiculo.0', $foto);
    $this->get($foto['url_miniatura'])->assertOk();

    actingAsRolInicial('Colaborador externo');
    $this->get($foto['url'], ['Accept' => 'application/json'])->assertForbidden();
});

it('una foto nueva llega al mostrador sin esperar a la revisión de la noche', function (): void {
    Piezas::nueva(rp: 99001);
    ($this->subir)(($this->jpeg)('una'))->assertCreated();

    expect(MostradorPieza::query()->sole()->foto_archivo_uuid)->not->toBeNull();
});

it('reenviar la misma foto sin señal no la duplica', function (): void {
    $primera = ($this->subir)(($this->jpeg)('una'))->assertCreated()->json('data.uuid');

    ($this->subir)(($this->jpeg)('una'))->assertCreated()->assertJsonPath('data.uuid', $primera);
    expect(DB::table('fotos_caso')->count())->toBe(1);
});

it('lo que no es una foto no entra, aunque se llame como una', function (): void {
    ($this->subir)('esto es texto')->assertUnprocessable()->assertJsonPath('errors.foto.0', 'El archivo no es una foto.');
});

it('sumar fotos a una recepción pide el permiso de recibir', function (): void {
    actingAsRolInicial('Vendedor');

    ($this->subir)(($this->jpeg)('una'))->assertForbidden();
    expect(DB::table('fotos_caso')->count())->toBe(0);
});
