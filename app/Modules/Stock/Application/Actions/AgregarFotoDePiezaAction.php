<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Contracts\StockParametro;
use App\Modules\Stock\Domain\Models\FotoPieza;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\FotoDePiezaAgregada;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Archivos\Fotos\GenerarMiniatura;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Parametros\Parametros;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\DB;

/** Suma una foto propia a la pieza, hasta el tope (§6.4: tres). La misma foto dos veces devuelve la que ya estaba. */
final readonly class AgregarFotoDePiezaAction
{
    public const string ARCHIVO = 'foto_pieza';

    public function __construct(
        private ProcesadorFotos $procesador,
        private AlmacenArchivos $almacen,
        private Parametros $parametros,
        private Dispatcher $cola,
    ) {}

    public function execute(Pieza $pieza, string $contenido, string $mime, ?int $actorId): FotoPieza
    {
        $procesada = $this->procesador->normalizar($contenido, $mime);

        return DB::transaction(function () use ($pieza, $procesada, $actorId): FotoPieza {
            Pieza::query()->whereKey($pieza->id)->lockForUpdate()->sole();
            $archivo = $this->almacen->guardar(new ArchivoNuevo(
                contenido: $procesada->contenido,
                mime: $procesada->mime,
                tipo: self::ARCHIVO,
                propietarioModulo: 'stock',
                propietarioTipo: 'pieza',
                propietarioUuid: $pieza->uuid,
                subidoPor: $actorId,
                ancho: $procesada->ancho,
                alto: $procesada->alto,
            ));

            $fotos = FotoPieza::query()->where('pieza_id', $pieza->id)->get();
            $existente = $fotos->firstWhere('archivo_id', $archivo->id);
            if ($existente !== null) {
                return $existente;
            }

            $tope = $this->parametros->entero(StockParametro::FotosPiezaMax);
            if ($fotos->count() >= $tope) {
                throw new ReglaDeNegocioException('tope_de_fotos', "Esta pieza ya tiene sus {$tope} fotos.");
            }

            $this->cola->dispatch(new GenerarMiniatura($archivo->id));
            event(new FotoDePiezaAgregada($pieza->id, $pieza->caso_id));

            return FotoPieza::query()->create([
                'pieza_id' => $pieza->id,
                'archivo_id' => $archivo->id,
                'orden' => $fotos->count() + 1,
                'created_by' => $actorId,
            ]);
        });
    }
}
