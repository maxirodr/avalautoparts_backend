<?php

declare(strict_types=1);

namespace Tests\Modules\Stock\Support;

use App\Modules\Predio\Domain\Models\Ubicacion;
use App\Modules\Stock\Application\Actions\RecibirEnDepositoAction;
use App\Modules\Stock\Application\Actions\UbicarPiezaAction;
use App\Modules\Stock\Domain\Enums\EstadoConservacion;
use App\Modules\Stock\Domain\Models\Estanteria;
use App\Modules\Stock\Domain\Models\Pieza;
use Illuminate\Support\Facades\DB;

/** Un depósito ficticio con su estantería y piezas ya ubicadas, por los casos de uso reales. */
final class Deposito
{
    public static function en(string $ubicacion, string $estante): Estanteria
    {
        $lugar = ubicacion($ubicacion);
        DB::table('ubicaciones_funciones')->insertOrIgnore(['ubicacion_id' => $lugar->id, 'funcion' => 'guarda_autopartes']);

        return Estanteria::query()->create(['ubicacion_id' => $lugar->id, 'nombre' => $estante, 'tipo' => 'estanteria', 'activo' => true]);
    }

    /** Una pieza recibida en el depósito de esa estantería y ubicada en ella. */
    public static function piezaEn(Estanteria $estante, int $casoId, int $rp, bool $conDocumentacion = true): Pieza
    {
        $pieza = self::piezaRecibida($estante->ubicacion_id, $casoId, $rp, $conDocumentacion);

        return app(UbicarPiezaAction::class)->execute($pieza, $estante, EstadoConservacion::Bueno, null, usuarioConPermisos([])->id);
    }

    /** Recibida en ese depósito y todavía sin estantería. */
    public static function piezaRecibida(int $depositoId, int $casoId, int $rp, bool $conDocumentacion = true): Pieza
    {
        $pieza = Piezas::nueva(casoId: $casoId, rp: $rp, conDocumentacion: $conDocumentacion);
        app(RecibirEnDepositoAction::class)->execute($depositoId, (string) Ubicacion::query()->whereKey($depositoId)->value('nombre'), [$pieza->uuid], usuarioConPermisos([])->id);

        return $pieza->refresh();
    }
}
