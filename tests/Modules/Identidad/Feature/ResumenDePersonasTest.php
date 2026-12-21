<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

beforeEach(fn () => sembrarBase());

it('el número de cada sucursal coincide con lo que trae el filtro por esa sucursal', function (): void {
    $persona = usuarioConRolInicial('Facturación');
    foreach (['Centro' => true, 'Ruta' => false] as $sucursal => $principal) {
        DB::table('user_ubicacion')->insert(['user_id' => $persona->id, 'ubicacion_id' => ubicacion($sucursal)->id, 'principal' => $principal]);
    }
    actingAsRolInicial('Administrador');

    $porSucursal = collect($this->getJson('/api/v1/identidad/usuarios/resumen')->assertOk()->json('data.por_sucursal'))->pluck('personas', 'nombre');

    foreach (['Centro', 'Ruta'] as $sucursal) {
        $total = $this->getJson('/api/v1/identidad/usuarios?sucursal='.ubicacion($sucursal)->uuid)->assertOk()->json('meta.total');
        expect($porSucursal[$sucursal])->toBe($total)->toBe(1);
    }
});
