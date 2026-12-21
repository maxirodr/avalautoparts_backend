<?php

declare(strict_types=1);

use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\DocumentoCaso;
use App\Shared\Archivos\Archivo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    sembrarBase();
    rpDesdeElRangoDePrueba();
    Storage::fake('local');
});

function pdfDePrueba(string $texto = 'uno'): UploadedFile
{
    return archivoSubido('titulo.pdf', "%PDF-1.4\n% {$texto}\n%%EOF");
}

/** @return list<string> */
function faltantesDe(Caso $caso): array
{
    return test()->getJson("/api/v1/casos/{$caso->uuid}")->assertOk()->json('data.documentos_faltantes.*.codigo');
}

it('sube un documento con quién y cuándo, y deja de figurar como faltante', function (): void {
    $caso = casoDePrueba();
    $persona = actingAsRolInicial('Administración');

    expect(faltantesDe($caso))->toBe(['titulo', 'formulario_baja_firmado', 'certificado_baja', 'planilla_ente', 'factura_proveedor']);

    $this->post("/api/v1/casos/{$caso->uuid}/documentos", ['tipo' => 'titulo', 'archivo' => pdfDePrueba()], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.tipo.nombre', 'Título de propiedad')
        ->assertJsonPath('data.subido_por', $persona->name)
        ->assertJsonPath('data.mime', 'application/pdf');

    expect(faltantesDe($caso))->not->toContain('titulo');
});

it('el mismo archivo dos veces no se duplica', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');

    foreach (range(1, 2) as $_) {
        $this->post("/api/v1/casos/{$caso->uuid}/documentos", ['tipo' => 'titulo', 'archivo' => pdfDePrueba()], ['Accept' => 'application/json'])->assertCreated();
    }

    expect(DocumentoCaso::query()->count())->toBe(1)->and(Archivo::query()->count())->toBe(1);
});

it('el 04C que llega sin costo no reclama la factura; el que se paga, sí', function (): void {
    actingAsRolInicial('Administración');
    $sinCosto = casoDePrueba(TipoCaso::Baja04c, compania: companiaDePrueba('Sin costo SA', ['costo_04c' => 'sin_costo']));
    $conCosto = casoDePrueba(TipoCaso::Baja04c, 'ZZ888ZZ', companiaDePrueba('Con costo SA', ['costo_04c' => 'con_costo']));

    expect(faltantesDe($sinCosto))->not->toContain('factura_proveedor')
        ->and(faltantesDe($conCosto))->toContain('factura_proveedor')
        ->and(faltantesDe($conCosto))->not->toContain('planilla_ente');
});

it('un archivo que dice ser PDF y no lo es se rechaza por su contenido', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $falso = archivoSubido('titulo.pdf', '<?php echo 1;');

    $this->post("/api/v1/casos/{$caso->uuid}/documentos", ['tipo' => 'titulo', 'archivo' => $falso], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonStructure(['errors' => ['archivo']]);
    expect(Archivo::query()->count())->toBe(0);
});

it('el documento se descarga con sesión y permiso, nunca público', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $url = $this->post("/api/v1/casos/{$caso->uuid}/documentos", ['tipo' => 'titulo', 'archivo' => pdfDePrueba()], ['Accept' => 'application/json'])->json('data.url');

    $descarga = $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($descarga->streamedContent())->toStartWith('%PDF')
        ->and($descarga->headers->get('Content-Disposition'))->toStartWith('attachment')
        ->and($descarga->headers->get('Cache-Control'))->toContain('private');

    actingAsWithPermissions(['stock.consultar']);
    $this->getJson($url)->assertForbidden();

    auth()->forgetGuards();
    $this->getJson($url)->assertUnauthorized();
});

it('la factura del proveedor dice cuánto costó: no la abre quien no puede ver el costo', function (): void {
    $caso = casoDePrueba();
    actingAsRolInicial('Administración');
    $url = $this->post("/api/v1/casos/{$caso->uuid}/documentos", ['tipo' => 'factura_proveedor', 'archivo' => pdfDePrueba()], ['Accept' => 'application/json'])->json('data.url');

    actingAsWithPermissions(['casos.ver']);
    $this->getJson($url)->assertForbidden();
    actingAsWithPermissions(['casos.ver_costos']);
    $this->get($url)->assertOk();
});

it('sin el permiso de documentos no se sube nada', function (): void {
    $caso = casoDePrueba();
    actingAsWithPermissions(['casos.ver', 'casos.editar']);

    $this->post("/api/v1/casos/{$caso->uuid}/documentos", ['tipo' => 'titulo', 'archivo' => pdfDePrueba()], ['Accept' => 'application/json'])->assertForbidden();
});
