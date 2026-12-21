<?php

declare(strict_types=1);

use App\Modules\Casos\Application\Actions\PurgarFotosOriginalesAction;
use App\Modules\Casos\Contracts\FotosDelCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\FotoCaso;
use App\Shared\Archivos\Archivo;
use App\Shared\Archivos\Fotos\FotoProcesada;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\Recorte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
| El circuito de las fotos con un procesador de mentira: corre en cualquier máquina. Lo que hace Imagick de verdad
| está en tests/Feature/Shared/ProcesadorFotosTest.
*/

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
    Storage::fake('local');
    app()->instance(ProcesadorFotos::class, new class implements ProcesadorFotos
    {
        public function normalizar(string $contenido, string $mime): FotoProcesada
        {
            return new FotoProcesada('n:'.sha1($contenido), 'image/jpeg', 800, 600, 800, 600);
        }

        public function a3x2(string $contenido, string $mime, ?Recorte $recorte = null): FotoProcesada
        {
            return new FotoProcesada('3x2:'.sha1($contenido.json_encode($recorte)), 'image/jpeg', 1149, 766, 766, 1149);
        }

        public function miniatura(string $contenido, string $mime): string
        {
            return 'mini:'.$contenido;
        }
    });
});

/** Un JPEG mínimo: alcanza para que el contenido se reconozca como imagen. */
function jpegMinimo(string $relleno = 'a'): string
{
    return "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00".$relleno."\xFF\xD9";
}

/** @param  array<string, mixed>  $extra */
function subirFoto(Caso $caso, string $contenido, array $extra = []): TestResponse
{
    return test()->post(
        "/api/v1/casos/{$caso->uuid}/fotos",
        ['foto' => archivoSubido('foto.jpg', $contenido), ...$extra],
        ['Accept' => 'application/json'],
    );
}

it('entran más de cinco fotos, cada una en orden, con su miniatura', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');

    foreach (range(1, 7) as $i) {
        subirFoto($caso, jpegMinimo("f{$i}"))->assertCreated()->assertJsonPath('data.orden', $i);
    }

    $foto = $this->getJson("/api/v1/casos/{$caso->uuid}")->assertJsonCount(7, 'data.fotos')->json('data.fotos.0');
    expect($this->get($foto['url_miniatura'])->assertOk()->streamedContent())->toStartWith('mini:3x2:')
        ->and($this->get($foto['url'])->assertOk()->streamedContent())->toStartWith('3x2:');
});

it('la misma foto dos veces no se duplica', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');

    expect(subirFoto($caso, jpegMinimo())->json('data.uuid'))->toBe(subirFoto($caso, jpegMinimo())->json('data.uuid'))
        ->and(FotoCaso::query()->count())->toBe(1);
});

it('acepta una foto HEIC por su contenido, aunque llegue con otra extensión', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $heic = "\x00\x00\x00\x18ftypheic\x00\x00\x00\x00mif1heic".str_repeat("\0", 32);

    subirFoto($caso, $heic)->assertCreated();
    subirFoto($caso, 'no soy una foto')->assertUnprocessable()->assertJsonPath('errors.foto.0', 'El archivo no es una foto.');
});

it('se vuelve a encuadrar desde la original', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $foto = subirFoto($caso, jpegMinimo())->json('data');

    $nueva = $this->putJson("/api/v1/casos/{$caso->uuid}/fotos/{$foto['uuid']}/encuadre", ['recorte' => ['x' => 0, 'y' => 10, 'ancho' => 600, 'alto' => 400]])
        ->assertOk()->json('data');

    expect($nueva['uuid'])->toBe($foto['uuid'])->and($nueva['url'])->not->toBe($foto['url']);
    $this->putJson('/api/v1/casos/'.casoDePrueba(dominio: 'ZZ888ZZ')->uuid."/fotos/{$foto['uuid']}/encuadre")->assertNotFound();
});

it('pasado el plazo queda solo la 3×2 y volver a subir la misma foto sigue andando', function (): void {
    $caso = casoDePrueba();
    $vieja = subirFotoComoAdministracion($caso, jpegMinimo('vieja'));
    subirFoto($caso, jpegMinimo('nueva'))->assertCreated();
    $original = Archivo::query()->findOrFail((int) FotoCaso::query()->where('uuid', $vieja['uuid'])->value('archivo_original_id'));
    DB::table('archivos')->where('id', $original->id)->update(['created_at' => now()->subDays(31)]);

    expect(app(PurgarFotosOriginalesAction::class)->execute())->toBe(1);

    Storage::disk('local')->assertMissing($original->ruta);
    $this->get($vieja['url'])->assertOk();
    $this->putJson("/api/v1/casos/{$caso->uuid}/fotos/{$vieja['uuid']}/encuadre")->assertUnprocessable()->assertJsonPath('errors.regla', 'foto_original_purgada');
    expect(subirFoto($caso, jpegMinimo('vieja'))->assertCreated()->json('data.uuid'))->toBe($vieja['uuid'])
        ->and(FotoCaso::query()->count())->toBe(2);
});

/** @return array<string, mixed> */
function subirFotoComoAdministracion(Caso $caso, string $contenido): array
{
    actingAsRolInicial('Administración');

    return subirFoto($caso, $contenido)->assertCreated()->json('data');
}

it('las que saca el receptor se suman a las del caso', function (): void {
    $caso = casoDePrueba();

    $uuid = app(FotosDelCaso::class)->agregarDeRecepcion($caso->id, jpegMinimo(), 'image/jpeg', null, null, null);

    expect(FotoCaso::query()->where('caso_id', $caso->id)->sole())->uuid->toBe($uuid)->origen->value->toBe('recepcion');
});

it('sin permiso no se suben ni se ven', function (): void {
    $caso = casoDePrueba();
    $foto = subirFotoComoAdministracion($caso, jpegMinimo());

    actingAsWithPermissions(['casos.ver']);
    subirFoto($caso, jpegMinimo('otra'))->assertForbidden();
    $this->get($foto['url'])->assertOk();

    actingAsWithPermissions(['ventas.crear']);
    $this->getJson($foto['url'])->assertForbidden();
    $this->getJson($foto['url_miniatura'])->assertForbidden();
});

it('quien consulta el stock, ubica piezas o recibe ve la foto del vehículo, pero no la original', function (string $permiso): void {
    $foto = subirFotoComoAdministracion(casoDePrueba(), jpegMinimo());

    actingAsWithPermissions([$permiso]);
    $this->get($foto['url'])->assertOk();
    $this->get($foto['url_miniatura'])->assertOk();
    $this->getJson($foto['url_original'])->assertForbidden();
})->with(['stock.consultar', 'stock.deposito', 'predio.recibir']);
