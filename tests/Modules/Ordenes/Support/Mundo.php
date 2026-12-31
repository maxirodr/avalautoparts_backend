<?php

declare(strict_types=1);

namespace Tests\Modules\Ordenes\Support;

use App\Models\User;
use App\Modules\Identidad\Domain\Models\Autorizacion;
use App\Modules\Ordenes\Contracts\OrdenesParametro;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\OrdenDesarme;
use App\Modules\Predio\Domain\Models\Sector;
use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Stock\Domain\Enums\ConfirmacionPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Tramites\Domain\Models\PiezaCatalogo;
use App\Shared\Archivos\Fotos\FotoProcesada;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Archivos\Fotos\Recorte;
use App\Shared\Auth\Actor;
use App\Shared\Parametros\Parametros;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use LogicException;
use Tests\Modules\Stock\Support\Piezas;

/**
 * El predio ficticio de los tests de Órdenes: qué se hace en cada ubicación, vehículos parados en un lugar, piezas
 * puestas y personas trabajando hoy en una sucursal. Todo inventado (RP desde 95001).
 */
final class Mundo
{
    public const string CAJA_DE_VELOCIDADES = '0070';

    private const array FUNCIONES = [
        'Centro' => ['vende'],
        'Ruta' => ['vende', 'guarda_autopartes'],
        'Parque Industrial' => ['desarma_exterior', 'desarma_interior', 'guarda_autos'],
        'La Loma' => ['desarma_exterior', 'guarda_autos'],
        'Garrafas' => ['guarda_autos'],
    ];

    /** @var array<string, Sector> */
    private static array $sectores = [];

    /** Las funciones de cada ubicación (las edita el cliente; acá, las del documento §6.4 y §6.5). */
    public static function armar(): void
    {
        self::$sectores = [];
        foreach (self::FUNCIONES as $nombre => $funciones) {
            foreach ($funciones as $funcion) {
                DB::table('ubicaciones_funciones')->insertOrIgnore(['ubicacion_id' => ubicacion($nombre)->id, 'funcion' => $funcion]);
            }
        }
    }

    /** Deja el vehículo parado en esa ubicación (un sector amplio por predio). Llamarlo de nuevo lo mueve. */
    public static function vehiculoEn(int $casoId, string $predio): void
    {
        casoConId($casoId, 95000 + $casoId);
        self::$sectores[$predio] ??= sectorDePrueba(letra: 'T', numero: 1, tope: 50, topeZona: 50, predio: $predio);
        ubicarVehiculo($casoId, self::$sectores[$predio]);
    }

    /** Una pieza puesta en el vehículo. Sin documentación no espera ningún trámite; con documentación, sí. */
    public static function pieza(int $casoId, bool $conDocumentacion = false, ?string $codigo = null, ConfirmacionPieza $confirmacion = ConfirmacionPieza::Confirmada): Pieza
    {
        $catalogoId = $codigo === null ? null : PiezaCatalogo::query()->where('codigo_oficial', $codigo)->value('id');

        return Piezas::nueva(casoId: $casoId, rp: 95000 + $casoId, conDocumentacion: $conDocumentacion, confirmacion: $confirmacion, catalogoId: $catalogoId);
    }

    /** Entra con ese rol de la matriz de arranque y elige la sucursal donde trabaja hoy. */
    public static function entra(string $rol, ?string $sucursal = null): User
    {
        return self::como(usuarioConRolInicial($rol), $sucursal);
    }

    public static function como(User $persona, ?string $sucursal = null): User
    {
        test()->actingAs($persona);
        test()->withSession([Actor::SESION_SUCURSAL => $sucursal === null ? null : ubicacion($sucursal)->id]);

        return $persona;
    }

    public static function parametro(OrdenesParametro $parametro, mixed $valor): void
    {
        DB::table('parametros')->where('clave', $parametro->value)->update(['valor' => json_encode($valor)]);
        app(Parametros::class)->olvidar();
    }

    /** Las fotos se guardan sin pasar por Imagick (lo prueba Shared): acá importa quién las manda y quién las ve. */
    public static function fotosDeMentira(): void
    {
        Storage::fake('local');
        app()->instance(ProcesadorFotos::class, new class implements ProcesadorFotos
        {
            public function normalizar(string $contenido, string $mime): FotoProcesada
            {
                return new FotoProcesada('n:'.sha1($contenido), 'image/jpeg', 800, 600, 800, 600);
            }

            public function a3x2(string $contenido, string $mime, ?Recorte $recorte = null): FotoProcesada
            {
                throw new LogicException('Las fotos de las órdenes no se recortan.');
            }

            public function miniatura(string $contenido, string $mime): string
            {
                return 'mini:'.$contenido;
            }
        });
    }

    public static function foto(string $relleno = 'una'): UploadedFile
    {
        return archivoSubido('foto.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00{$relleno}\xFF\xD9");
    }

    /** Quién recibió por el sistema un aviso de ese tipo. @return list<int> */
    public static function recibieron(string $tipo): array
    {
        return DB::table('avisos_destinatarios')->join('avisos', 'avisos.id', '=', 'aviso_id')
            ->where('tipo', $tipo)->where('canal', 'sistema')->orderBy('user_id')->pluck('user_id')->map(fn ($id): int => (int) $id)->all();
    }

    /** El pedido de autorización que espera sobre esa orden. */
    public static function autorizacion(OrdenDesarme $orden, string $tipo): Autorizacion
    {
        return Autorizacion::query()->where(['tipo' => $tipo, 'sujeto_tipo' => 'orden_desarme', 'sujeto_id' => $orden->id])->sole();
    }

    /** Quien desarma toma la orden. Deja la sesión en esa persona. */
    public static function tomada(OrdenDesarme $orden, string $rol = 'Predio', ?string $sucursal = null): User
    {
        $persona = self::entra($rol, $sucursal ?? Ubicacion::query()->findOrFail($orden->ubicacion_id)->nombre);
        test()->postJson("/api/v1/ordenes/{$orden->uuid}/tomar")->assertOk();

        return $persona;
    }

    /** @param  array<string, mixed>  $extra */
    public static function pedir(Pieza $pieza, array $extra = []): TestResponse
    {
        return test()->postJson('/api/v1/ordenes', ['uuid' => (string) Str::uuid7(), 'pieza_uuid' => $pieza->uuid, ...$extra]);
    }

    /** El vendedor pide la pieza y devuelve la orden. Deja la sesión en el vendedor. */
    public static function ordenPedida(Pieza $pieza, ?User $vendedor = null, array $extra = []): OrdenDesarme
    {
        $vendedor === null ? self::entra('Vendedor', 'Centro') : self::como($vendedor, 'Centro');
        $uuid = self::pedir($pieza, $extra)->assertCreated()->json('data.uuid');

        return OrdenDesarme::query()->where('uuid', $uuid)->sole();
    }

    /** El vendedor consulta por una pieza del catálogo en ese vehículo. Deja la sesión en el vendedor. */
    public static function consultaHecha(int $casoId, ?Pieza $pieza = null, ?User $vendedor = null, string $texto = '¿Está y en qué estado?'): ConsultaBuscador
    {
        $vendedor === null ? self::entra('Vendedor', 'Centro') : self::como($vendedor, 'Centro');
        $catalogo = $pieza === null ? PiezaCatalogo::factory()->create() : PiezaCatalogo::query()->findOrFail($pieza->pieza_catalogo_id);
        $uuid = test()->postJson('/api/v1/ordenes/consultas', [
            'uuid' => (string) Str::uuid7(),
            'caso_uuid' => casoConId($casoId)->uuid,
            'pieza_catalogo_uuid' => $catalogo->uuid,
            'pieza_uuid' => $pieza?->uuid,
            'texto' => $texto,
        ])->assertCreated()->json('data.uuid');

        return ConsultaBuscador::query()->where('uuid', $uuid)->sole();
    }
}
