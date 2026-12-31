<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Actions;

use App\Modules\Stock\Application\Services\HistorialDePieza;
use App\Modules\Stock\Application\Services\LugarDePieza;
use App\Modules\Stock\Domain\Enums\EstadoFaltante;
use App\Modules\Stock\Domain\Enums\MaquinaPieza;
use App\Modules\Stock\Domain\Enums\OrigenFaltante;
use App\Modules\Stock\Domain\Models\Faltante;
use App\Modules\Stock\Domain\Models\Pieza;
use App\Modules\Stock\Events\FaltanteRegistrado;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Archivos\Fotos\GenerarMiniatura;
use App\Shared\Archivos\Fotos\ProcesadorFotos;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\DB;

/**
 * La pieza no está donde el sistema dice (§6.4): queda anotada con su motivo, la foto si corresponde, dónde decía el
 * sistema que estaba y quién la cargó. El `uuid` lo genera el celular: un reenvío sin respuesta no la carga dos veces.
 * Una pieza tiene una sola diferencia abierta a la vez: registrarla de nuevo devuelve la que ya está.
 */
final readonly class RegistrarFaltanteAction
{
    public const string ARCHIVO = 'foto_faltante';

    public const string PROPIETARIO = 'faltante';

    public function __construct(
        private LugarDePieza $lugares,
        private HistorialDePieza $historial,
        private ProcesadorFotos $procesador,
        private AlmacenArchivos $almacen,
        private Dispatcher $cola,
    ) {}

    /** Lo que registra quien la buscó y no la encontró, desde el celular. */
    public function desdeElCelular(Pieza $pieza, string $uuid, string $motivo, ?string $foto, ?string $mime, int $actorId): Faltante
    {
        $procesada = $foto === null ? null : $this->procesador->normalizar($foto, (string) $mime);

        return DB::transaction(function () use ($pieza, $uuid, $motivo, $procesada, $actorId): Faltante {
            $pieza = Pieza::query()->with('estanteria')->whereKey($pieza->id)->lockForUpdate()->sole();
            $existente = $this->yaRegistrado($pieza, $uuid);
            if ($existente !== null) {
                return $existente;
            }
            $this->controlar($pieza);

            $archivo = $procesada === null ? null : $this->almacen->guardar(new ArchivoNuevo(
                contenido: $procesada->contenido,
                mime: $procesada->mime,
                tipo: self::ARCHIVO,
                propietarioModulo: 'stock',
                propietarioTipo: self::PROPIETARIO,
                propietarioUuid: $uuid,
                subidoPor: $actorId,
                ancho: $procesada->ancho,
                alto: $procesada->alto,
            ));
            if ($archivo !== null) {
                $this->cola->dispatch(new GenerarMiniatura($archivo->id));
            }

            return $this->registrar($pieza, OrigenFaltante::Registro, $motivo, $actorId, archivoId: $archivo?->id, uuid: $uuid);
        });
    }

    /** Dentro de la transacción de quien la llama (la recepción de un remito), con la pieza ya tomada. */
    public function registrar(
        Pieza $pieza,
        OrigenFaltante $origen,
        string $motivo,
        int $actorId,
        ?string $elSistemaDecia = null,
        ?int $archivoId = null,
        ?int $remitoId = null,
        ?string $uuid = null,
    ): Faltante {
        $existente = $this->yaRegistrado($pieza, $uuid);
        if ($existente !== null) {
            return $existente;
        }
        $this->controlar($pieza);

        $faltante = Faltante::query()->create(array_filter([
            'uuid' => $uuid,
            'pieza_id' => $pieza->id,
            'origen' => $origen,
            'remito_interno_id' => $remitoId,
            'motivo' => trim($motivo),
            'archivo_id' => $archivoId,
            'el_sistema_decia' => $elSistemaDecia ?? mb_substr($this->lugares->texto($pieza), 0, 160),
            'estado' => EstadoFaltante::Abierto,
            'created_by' => $actorId,
        ], static fn (mixed $valor): bool => $valor !== null));

        $this->historial->anotar($pieza, MaquinaPieza::Faltante, null, 'registrado', $actorId, mb_substr(trim($motivo), 0, 255), self::PROPIETARIO, $faltante->uuid);
        event(new FaltanteRegistrado($faltante->uuid, $pieza->uuid, $pieza->caso_id, $origen->value));

        return $faltante;
    }

    private function yaRegistrado(Pieza $pieza, ?string $uuid): ?Faltante
    {
        $mismo = $uuid === null ? null : Faltante::query()->where('uuid', $uuid)->first();

        return $mismo ?? Faltante::query()->where('pieza_id', $pieza->id)->where('estado', '!=', EstadoFaltante::Resuelto)->first();
    }

    private function controlar(Pieza $pieza): void
    {
        if (! $pieza->situacion->visibleEnMostrador()) {
            throw new ReglaDeNegocioException('pieza_fuera_del_stock', 'Esa pieza ya no está en el stock.');
        }
    }
}
