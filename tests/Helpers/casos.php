<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Casos\Application\Actions\RegisterCasoAction;
use App\Modules\Casos\Application\Data\FichaCasoData;
use App\Modules\Casos\Application\Data\VehiculoData;
use App\Modules\Casos\Contracts\PiezaPedidaData;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Enums\Variante08;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\Compania;
use App\Modules\Casos\Domain\Models\Tramitador;
use App\Shared\Auth\Actor;
use App\Shared\Auth\Origen;
use App\Shared\Secuencias\Secuencias;
use Illuminate\Http\UploadedFile;

/*
| Casos de prueba, siempre con datos inventados: dominios ZZ999ZZ, RP desde 900001 (plan de pruebas).
*/

const RP_DE_PRUEBA = 900001;

/** Deja la secuencia en el rango inventado: el próximo caso toma el RP 900001. */
function rpDesdeElRangoDePrueba(): void
{
    app(Secuencias::class)->continuarDesde('rp', RP_DE_PRUEBA);
}

/** @param  list<PiezaPedidaData>  $piezas */
function fichaDePrueba(
    TipoCaso $tipo = TipoCaso::Baja04d,
    string $dominio = 'ZZ999ZZ',
    ?Compania $compania = null,
    ?Tramitador $tramitador = null,
    array $piezas = [],
    array $formularios = [],
    ?string $chasis = null,
): FichaCasoData {
    return new FichaCasoData(
        tipoCaso: $tipo,
        variante08: $tipo->es08() ? Variante08::RecuperoRobo : null,
        companiaUuid: $compania?->uuid,
        tramitadorUuid: $tramitador?->uuid,
        numeroSiniestro: 'SIN-E2E-0001',
        vehiculo: new VehiculoData($dominio, null, null, null, 2019, null, null, false, null, null, null, null, $chasis),
        formularios: $formularios,
        piezasPedidas: $piezas,
        retiroProvinciaId: null,
        retiroLocalidad: null,
        datosRetiro: null,
        comentario: null,
    );
}

function casoDePrueba(TipoCaso $tipo = TipoCaso::Baja04d, string $dominio = 'ZZ999ZZ', ?Compania $compania = null, ?Tramitador $tramitador = null): Caso
{
    return app(RegisterCasoAction::class)->execute(fichaDePrueba($tipo, $dominio, $compania, $tramitador), actorDePrueba());
}

function companiaDePrueba(string $razonSocial = 'Aseguradora Ficticia SA', array $datos = []): Compania
{
    return Compania::query()->create(['razon_social' => $razonSocial, 'emails' => ['siniestros@e2e.test'], ...$datos]);
}

function tramitadorDePrueba(Compania $compania, string $email = 'tramitador@e2e.test'): Tramitador
{
    return Tramitador::query()->create(['compania_id' => $compania->id, 'nombre' => 'Tramitador Ficticio', 'email' => $email]);
}

/** Alguien que ejecuta una Action directo desde el test, sin pasar por HTTP. */
function actorDePrueba(): Actor
{
    return new Actor(User::factory()->create(), Origen::sistema());
}

/** Archivo subido de verdad: el `UploadedFile::fake()` informa el tipo según el nombre y no prueba el contenido. */
function archivoSubido(string $nombre, string $contenido): UploadedFile
{
    $ruta = (string) tempnam(sys_get_temp_dir(), 'e2e');
    file_put_contents($ruta, $contenido);

    return new UploadedFile($ruta, $nombre, null, null, true);
}
