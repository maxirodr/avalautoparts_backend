<?php

declare(strict_types=1);

use App\Modules\Importacion\Domain\Esquemas\CasosEsquema;
use App\Modules\Importacion\Domain\Esquemas\EsquemaImportacion;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Esquemas\PosicionesEsquema;
use App\Modules\Importacion\Domain\Esquemas\StockEsquema;
use App\Modules\Importacion\Domain\Esquemas\VentasSistemaViejoEsquema;

/** @return list<string> */
function motivosDe(EsquemaImportacion $esquema, array $valores): array
{
    return array_map(static fn (Motivo $m): string => $m->codigo, $esquema->validar($valores)->motivos);
}

it('un caso migrado conserva su RP y toma el tipo de la marca del alta', function (): void {
    $resultado = (new CasosEsquema)->validar(['rp' => '4.512', 'marca_ipv' => 'Sí', 'fecha' => '15/03/2024']);

    expect($resultado->esValida())->toBeTrue()
        ->and($resultado->normalizados['rp'])->toBe(4512)
        ->and($resultado->normalizados['tipo_caso'])->toBe('ipv')
        ->and($resultado->normalizados['fecha'])->toBe('2024-03-15');
});

it('un caso sin RP, sin tipo o con dos tipos marcados no se carga', function (): void {
    expect(motivosDe(new CasosEsquema, ['rp' => '', 'marca_f04d' => 'Sí']))->toBe(['falta_rp'])
        ->and(motivosDe(new CasosEsquema, ['rp' => '10']))->toBe(['falta_tipo_caso'])
        ->and(motivosDe(new CasosEsquema, ['rp' => '10', 'marca_f04d' => 'Sí', 'marca_ipv' => 'Sí']))->toBe(['invalido_tipo_caso']);
});

it('un 08 necesita su variante y la variante solo va en un 08', function (): void {
    $robo = (new CasosEsquema)->validar(['rp' => '11', 'marca_08' => 'Sí', 'marca_recupero_robo' => 'Sí']);

    expect($robo->normalizados['variante_08'])->toBe('recupero_robo')
        ->and(motivosDe(new CasosEsquema, ['rp' => '11', 'marca_08' => 'Sí']))->toBe(['falta_variante_08'])
        ->and(motivosDe(new CasosEsquema, ['rp' => '11', 'marca_ipv' => 'Sí', 'marca_pago_diferencia' => 'Sí']))->toBe(['invalido_variante_08']);
});

it('el trámite pasa en el estado en que está: recupero 1 finalizado, planilla enviada enviado, lo dudoso armando', function (): void {
    expect(CasosEsquema::estadoDelTramite('1', null))->toBe('finalizado')
        ->and(CasosEsquema::estadoDelTramite('2', 'Retirado · Se envió la planilla de individualización'))->toBe('enviado')
        ->and(CasosEsquema::estadoDelTramite('0', 'Retirado'))->toBe('armando')
        ->and(CasosEsquema::estadoDelTramite(null, null))->toBe('armando');
});

it('dos casos con el mismo RP en la planilla son duplicados', function (): void {
    expect((new CasosEsquema)->clavesDuplicado(['rp' => 77]))->toBe(['rp' => '77']);
});

it('el filtro por fecha usa la fecha del alta', function (): void {
    expect((new CasosEsquema)->fechaDeLaFila(['fecha' => '2020-01-01']))->toBe('2020-01-01')
        ->and((new CasosEsquema)->fechaDeLaFila(['fecha' => null]))->toBeNull();
});

it('una oblea con 8, 10 o sin ceros es la misma y conserva cómo vino', function (): void {
    $diez = (new StockEsquema)->validar(['pieza' => 'Alternador', 'rp' => '12', 'oblea' => '0009900007']);
    $sinCeros = (new StockEsquema)->validar(['pieza' => 'Alternador', 'rp' => '12', 'oblea' => '9900007']);

    expect($diez->esValida())->toBeTrue()
        ->and($diez->normalizados['oblea'])->toBe('0009900007')
        ->and($diez->normalizados['oblea_identidad'])->toBe($sinCeros->normalizados['oblea_identidad'])
        ->and((new StockEsquema)->clavesDuplicado($diez->normalizados))->toBe(['oblea' => '9900007']);
});

it('una pieza del stock sin RP necesita su código interno', function (): void {
    expect(motivosDe(new StockEsquema, ['pieza' => 'Alternador']))->toBe(['falta_rp'])
        ->and(motivosDe(new StockEsquema, ['pieza' => 'Alternador', 'codigo_interno' => 'X-1']))->toBe([])
        ->and(motivosDe(new StockEsquema, ['pieza' => 'Alternador', 'rp' => 'doce']))->toBe(['invalido_rp']);
});

it('una oblea ilegible se rechaza sin repetir su valor', function (): void {
    $motivos = (new StockEsquema)->validar(['pieza' => 'Alternador', 'rp' => '1', 'oblea' => '¿¿??'])->motivos;

    expect(array_map(static fn (Motivo $m): string => $m->codigo, $motivos))->toBe(['invalido_oblea'])
        ->and($motivos[0]->detalle)->not->toContain('¿¿??');
});

it('una posición necesita el RP, la zona y el sector', function (): void {
    expect(motivosDe(new PosicionesEsquema, ['rp' => '5', 'zona' => 'b', 'sector' => '3']))->toBe([])
        ->and((new PosicionesEsquema)->validar(['rp' => '5', 'zona' => 'b', 'sector' => '3'])->normalizados['zona'])->toBe('B')
        ->and(motivosDe(new PosicionesEsquema, ['rp' => '5', 'zona' => '', 'sector' => '']))->toBe(['falta_zona', 'falta_sector'])
        ->and(motivosDe(new PosicionesEsquema, ['rp' => '5', 'zona' => '7', 'sector' => '1']))->toBe(['invalido_zona']);
});

it('una venta del sistema viejo se identifica por la oblea sin ceros o por el RP y la pieza', function (): void {
    $conOblea = (new VentasSistemaViejoEsquema)->validar(['pieza' => 'Alternador', 'oblea' => '0009900007']);
    $sinOblea = (new VentasSistemaViejoEsquema)->validar(['pieza' => 'Cubierta', 'rp' => '40']);

    expect($conOblea->normalizados['clave'])->toBe('oblea:9900007')
        ->and($sinOblea->normalizados['clave'])->toBe('rp:40|cubierta')
        ->and((new VentasSistemaViejoEsquema)->clavesDuplicado($sinOblea->normalizados))->toBe([]);
});
