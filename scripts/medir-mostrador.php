<?php

declare(strict_types=1);

/*
| Mide GET /api/v1/stock/mostrador con volumen inventado (E1-STK-02, ADR-008 §6). Local y aparte de la suite:
|   php artisan migrate --seed --force && php scripts/medir-mostrador.php
| Usa la base del .env: tiene que ser local y no tener casos cargados (o ya tener este volumen).
| Un vendedor ficticio por tipo de búsqueda: mide también los permisos y respeta el límite de pedidos por persona.
| Informa p50, p95 y máximo de cada tipo de búsqueda, en el servidor, y el EXPLAIN de cada una.
*/

use App\Models\User;
use App\Modules\Identidad\Infrastructure\VersionPermisos;
use App\Modules\Stock\Database\Seeders\MostradorVolumenSeeder;
use App\Modules\Stock\Domain\Models\MostradorPieza;
use Illuminate\Contracts\Console\Kernel as Consola;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Consola::class)->bootstrap();

if ($app->isProduction() || ! in_array(DB::connection()->getConfig('host'), ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Solo en una base local.\n");
    exit(1);
}

$cronometrar = static function (string $que, callable $hacer): void {
    $inicio = hrtime(true);
    $hacer();
    printf("%s: %.1f s\n", $que, (hrtime(true) - $inicio) / 1e9);
};

if (! DB::table('casos')->exists()) {
    $cronometrar('Carga del volumen', static fn () => (new MostradorVolumenSeeder)->run());
}
if (MostradorPieza::query()->count() !== DB::table('piezas')->count()) {
    $cronometrar('mostrador:reconstruir', static fn () => Artisan::call('mostrador:reconstruir'));
}
DB::statement('ANALYZE TABLE mostrador_piezas');
printf("Filas en el mostrador: %d\n\n", MostradorPieza::query()->count());

$rolId = DB::table('roles')->where('nombre', 'Vendedor')->value('id');
$vendedor = static function (int $n) use ($rolId): User {
    $persona = User::query()->firstOrCreate(['usuario' => "medicion{$n}"], ['name' => "Medición {$n}", 'email' => "medicion{$n}@e2e.test", 'password' => 'x', 'activo' => true]);
    $persona->roles()->syncWithoutDetaching([$rolId]);

    return $persona;
};
$vendedores = array_map($vendedor, range(1, 11));
$app->make(VersionPermisos::class)->incrementar();

$al = static fn (string $columna): mixed => DB::table('mostrador_piezas')->whereNotNull($columna)
    ->where('pieza_id', '>=', random_int(1, (int) DB::table('mostrador_piezas')->max('pieza_id') - 1000))->value($columna);
$busquedas = [
    'pieza' => static fn (): array => ['pieza_catalogo_id' => $al('pieza_catalogo_id')],
    'pieza + modelo + año' => static fn (): array => ['pieza_catalogo_id' => $al('pieza_catalogo_id'), 'modelo_id' => $al('modelo_id'), 'anio' => $al('anio')],
    'RP' => static fn (): array => ['rp' => $al('rp')],
    'oblea' => static fn (): array => ['oblea' => 'AB0000'.random_int(1000, 9999)],
    'código histórico' => static fn (): array => ['codigo_historico' => '*'.random_int(1, 9999).'*'],
    'marca' => static fn (): array => ['marca_id' => $al('marca_id')],
    'marca + modelo + año + versión + combustible' => static fn (): array => [
        'marca_id' => $al('marca_id'), 'modelo_id' => $al('modelo_id'), 'anio' => $al('anio'), 'version' => $al('version'), 'combustible' => $al('combustible'),
    ],
    'año solo' => static fn (): array => ['anio' => $al('anio')],
    'ubicación' => static fn (): array => ['ubicacion_id' => $al('ubicacion_id')],
    'ubicación + sector' => static fn (): array => ['ubicacion_id' => $al('ubicacion_id'), 'sector_id' => $al('sector_id')],
    'sin filtros' => static fn (): array => [],
];

$kernel = $app->make(Kernel::class);
$repeticiones = (int) ($argv[1] ?? 20);
$todas = [];
$percentil = static function (array $tiempos, float $p): float {
    sort($tiempos);

    return $tiempos[(int) ceil($p * count($tiempos)) - 1];
};
foreach ($busquedas as $nombre => $filtros) {
    $persona = array_shift($vendedores) ?? throw new RuntimeException('Falta un vendedor ficticio.');
    $tiempos = [];
    for ($i = 0; $i < $repeticiones; $i++) {
        $request = Request::create('/api/v1/stock/mostrador?'.http_build_query($filtros()), 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
        Auth::forgetGuards();
        Auth::guard('web')->setUser($persona);
        Auth::shouldUse('web');
        DB::flushQueryLog();
        DB::enableQueryLog();
        $inicio = hrtime(true);
        $respuesta = $kernel->handle($request);
        $tiempos[] = (hrtime(true) - $inicio) / 1e6;
        if ($respuesta->getStatusCode() !== 200) {
            fwrite(STDERR, "{$nombre}: respondió {$respuesta->getStatusCode()} {$respuesta->getContent()}\n");
            exit(1);
        }
    }
    $todas = [...$todas, ...$tiempos];
    $consulta = collect(DB::getQueryLog())->first(static fn (array $q): bool => str_contains($q['query'], 'select * from `mostrador_piezas`')) ?? collect(DB::getQueryLog())->last(static fn (array $q): bool => str_contains($q['query'], 'mostrador_piezas'));
    DB::disableQueryLog();
    $plan = DB::select('EXPLAIN '.$consulta['query'], $consulta['bindings'])[0];
    printf("%-46s p50 %6.0f ms  p95 %6.0f ms  máx %6.0f ms  | %s, %s, %s filas\n", $nombre, $percentil($tiempos, .5), $percentil($tiempos, .95), max($tiempos), $plan->type, $plan->key ?? 'sin índice', $plan->rows);
}
printf("\nTODAS (%d): p50 %.0f ms  p95 %.0f ms  máx %.0f ms\n", count($todas), $percentil($todas, .5), $percentil($todas, .95), max($todas));
