<?php

declare(strict_types=1);

use App\Modules\Importacion\Domain\Esquemas\CompaniasEsquema;
use App\Modules\Importacion\Domain\Esquemas\EsquemaImportacion;
use App\Modules\Importacion\Domain\Esquemas\MarcasModelosEsquema;
use App\Modules\Importacion\Domain\Esquemas\MensajesTrackingEsquema;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Esquemas\TramitadoresEsquema;
use App\Modules\Importacion\Domain\Esquemas\TransportesEsquema;
use Tests\Modules\Importacion\Support\Planillas;

/** @return list<string> */
function codigos(EsquemaImportacion $esquema, array $valores): array
{
    return array_map(static fn (Motivo $m): string => $m->codigo, $esquema->validar($valores)->motivos);
}

it('una compañía sin razón social no se carga', function (): void {
    expect(codigos(new CompaniasEsquema, ['razon_social' => '  ', 'cuit' => Planillas::cuit(1)]))
        ->toBe(['falta_razon_social']);
});

it('una compañía con CUIT o correo mal escritos se rechaza con un motivo por cada dato', function (): void {
    expect(codigos(new CompaniasEsquema, ['razon_social' => 'Aseguradora Ficticia 1', 'cuit' => '30-1', 'email' => 'no-es-correo']))
        ->toBe(['invalido_cuit', 'invalido_email']);
});

it('una compañía puede traer varios correos en la misma celda', function (): void {
    $resultado = (new CompaniasEsquema)->validar([
        'razon_social' => 'Aseguradora Ficticia 1',
        'email' => 'uno@ficticia.test, dos@ficticia.test',
    ]);

    expect($resultado->esValida())->toBeTrue()
        ->and($resultado->normalizados['email'])->toBe(['uno@ficticia.test', 'dos@ficticia.test']);
});

it('un motivo nunca repite el valor de la celda', function (): void {
    $motivos = (new CompaniasEsquema)->validar(['razon_social' => 'Aseguradora Ficticia 1', 'cuit' => '30-99999999-0'])->motivos;

    expect($motivos[0]->detalle)->not->toContain('99999999');
});

it('la marca es obligatoria y el modelo es opcional', function (): void {
    expect(codigos(new MarcasModelosEsquema, ['marca' => '', 'modelo' => 'Modelo Ficticio']))->toBe(['falta_marca'])
        ->and(codigos(new MarcasModelosEsquema, ['marca' => 'Marca Ficticia', 'modelo' => '']))->toBe([]);
});

it('la misma marca en muchas filas no es un duplicado', function (): void {
    expect((new MarcasModelosEsquema)->clavesDuplicado(['marca' => 'Marca Ficticia', 'modelo' => 'X']))->toBe([]);
});

it('el transporte acepta "propio" como Sí o No y rechaza otra cosa', function (): void {
    $esquema = new TransportesEsquema;

    expect($esquema->validar(['razon_social' => 'Grúas Ficticias', 'propio' => 'Sí'])->normalizados['propio'])->toBeTrue()
        ->and($esquema->validar(['razon_social' => 'Grúas Ficticias', 'propio' => ''])->normalizados['propio'])->toBeNull()
        ->and(codigos($esquema, ['razon_social' => 'Grúas Ficticias', 'propio' => 'quizás']))->toBe(['invalido_propio']);
});

it('un tramitador lleva compañía, nombre y un solo correo', function (): void {
    $esquema = new TramitadoresEsquema;

    expect(codigos($esquema, ['compania' => '', 'nombre' => '', 'email' => '']))->toBe(['falta_compania', 'falta_nombre', 'falta_email'])
        ->and(codigos($esquema, ['compania' => 'Aseguradora Ficticia 1', 'nombre' => 'Tramitador Ficticio', 'email' => 'a@ficticia.test; b@ficticia.test']))
        ->toBe(['invalido_email']);
});

it('el mensaje preseteado conserva sus saltos de línea', function (): void {
    $resultado = (new MensajesTrackingEsquema)->validar(['movimiento' => 'Vehículo retirado', 'texto' => "Línea 1\r\nLínea 2"]);

    expect($resultado->normalizados['texto'])->toBe("Línea 1\nLínea 2");
});
