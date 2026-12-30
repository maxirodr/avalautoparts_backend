<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\Actions;

use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Domain\Enums\EstadoFila;
use App\Modules\Importacion\Domain\Enums\EstadoImportacion;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Exceptions\FilaRechazadaException;
use App\Modules\Importacion\Domain\Exceptions\ImportacionException;
use App\Modules\Importacion\Domain\Models\Importacion;
use App\Modules\Importacion\Domain\Models\ImportacionFila;
use App\Modules\Importacion\Domain\Ports\CierreDeCorrida;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\DestinoImportacion;
use App\Modules\Importacion\Events\ImportacionAplicada;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;

/**
 * Confirmar: carga las filas válidas en su módulo destino, cada una en su propia transacción
 * (ninguna fila queda cargada a medias; la que el destino rechaza va al informe con su motivo).
 *
 * Idempotente: una corrida aplicada no se vuelve a aplicar; una que se cortó a mitad de camino
 * se retoma desde las filas que faltan.
 */
final readonly class ApplyImportacionAction
{
    private const int FILAS_POR_LOTE = 200;

    public function __construct(
        private CatalogoImportadores $catalogo,
        private Dispatcher $eventos,
    ) {}

    public function execute(string $importacionUuid, ?int $usuarioId = null): Importacion
    {
        $importacion = Importacion::query()->where('uuid', $importacionUuid)->first()
            ?? throw ImportacionException::inexistente($importacionUuid);

        if ($importacion->estado === EstadoImportacion::Aplicada) {
            return $importacion;
        }

        if (! $importacion->estado->admiteAplicar()) {
            throw ImportacionException::estadoNoAdmite($importacion->estado->value, 'aplicarse');
        }

        $destino = $this->catalogo->destino($importacion->tipo);
        $this->marcarAplicando($importacion, $usuarioId);
        $corrida = new ContextoDeCorrida($importacion->id, $importacion->ubicacion_id === null ? null : $importacion->ubicacion_id, $usuarioId);

        ImportacionFila::query()
            ->where('importacion_id', $importacion->id)
            ->where('estado', EstadoFila::Valida->value)
            ->chunkById(self::FILAS_POR_LOTE, function ($filas) use ($destino, $corrida): void {
                foreach ($filas as $fila) {
                    $this->aplicarFila($destino, $corrida, $fila->id);
                }
            });

        if ($destino instanceof CierreDeCorrida) {
            $destino->alCerrar($corrida);
        }

        return $this->cerrar($importacion, $usuarioId);
    }

    private function marcarAplicando(Importacion $importacion, ?int $usuarioId): void
    {
        DB::transaction(function () use ($importacion, $usuarioId): void {
            $bloqueada = Importacion::query()->whereKey($importacion->id)->lockForUpdate()->firstOrFail();

            if (! $bloqueada->estado->admiteAplicar()) {
                throw ImportacionException::estadoNoAdmite($bloqueada->estado->value, 'aplicarse');
            }

            $bloqueada->update(['estado' => EstadoImportacion::Aplicando, 'updated_by' => $usuarioId]);
        });
    }

    private function aplicarFila(DestinoImportacion $destino, ContextoDeCorrida $corrida, int $filaId): void
    {
        try {
            DB::transaction(function () use ($destino, $corrida, $filaId): void {
                $fila = ImportacionFila::query()
                    ->whereKey($filaId)
                    ->where('estado', EstadoFila::Valida->value)
                    ->lockForUpdate()
                    ->first();

                if ($fila === null) {
                    return;
                }

                $entidad = $destino->aplicar($fila->normalizados ?? [], $corrida);
                $fila->update([
                    'estado' => EstadoFila::Aplicada,
                    'entidad' => $entidad->entidad,
                    'entidad_id' => $entidad->id,
                    'avisos' => $entidad->avisos === [] ? null : array_map(static fn (Motivo $m): array => $m->toArray(), $entidad->avisos),
                ]);
            });
        } catch (FilaRechazadaException $e) {
            ImportacionFila::query()->whereKey($filaId)->update([
                'estado' => EstadoFila::Error->value,
                'errores' => json_encode([$e->motivo->toArray()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
        }
    }

    private function cerrar(Importacion $importacion, ?int $usuarioId): Importacion
    {
        $conteos = ImportacionFila::query()
            ->where('importacion_id', $importacion->id)
            ->selectRaw('estado, count(*) as filas')
            ->groupBy('estado')
            ->pluck('filas', 'estado');

        $aplicadas = (int) ($conteos[EstadoFila::Aplicada->value] ?? 0);
        $rechazadas = (int) ($conteos[EstadoFila::Error->value] ?? 0);
        $conAviso = ImportacionFila::query()->where('importacion_id', $importacion->id)->whereNotNull('avisos')->count();

        $importacion->refresh()->update([
            'filas_con_aviso' => $conAviso,
            'estado' => EstadoImportacion::Aplicada,
            'filas_ok' => $aplicadas,
            'filas_error' => $rechazadas,
            'aplicada_at' => now(),
            'updated_by' => $usuarioId,
        ]);

        $this->eventos->dispatch(new ImportacionAplicada($importacion->uuid, $importacion->tipo->value, $aplicadas, $rechazadas));

        return $importacion;
    }
}
