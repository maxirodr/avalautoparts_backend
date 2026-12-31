<?php

declare(strict_types=1);

namespace App\Modules\Ordenes\Application\Actions;

use App\Modules\Ordenes\Application\Data\FotoSubida;
use App\Modules\Ordenes\Application\Services\FotosDeOrdenes;
use App\Modules\Ordenes\Domain\Enums\EstadoConsulta;
use App\Modules\Ordenes\Domain\Models\ConsultaBuscador;
use App\Modules\Ordenes\Domain\Models\MensajeConsulta;
use App\Modules\Ordenes\Events\ConsultaBuscadorRespondida;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Un mensaje en el hilo (C.5): el buscador contesta con texto y foto, el vendedor repregunta. La primera respuesta del
 * buscador marca la consulta como respondida y le avisa al vendedor; a partir de ahí, la consulta es de ese buscador.
 */
final readonly class ResponderConsultaAction
{
    public function __construct(private FotosDeOrdenes $fotos) {}

    public function execute(ConsultaBuscador $consulta, ?string $texto, ?FotoSubida $foto, bool $comoBuscador, Actor $actor): MensajeConsulta
    {
        $texto = $texto === null || trim($texto) === '' ? null : trim($texto);
        if ($texto === null && $foto === null) {
            throw new ReglaDeNegocioException('mensaje_vacio', 'Escribí algo o mandá una foto.');
        }

        return DB::transaction(function () use ($consulta, $texto, $foto, $comoBuscador, $actor): MensajeConsulta {
            $consulta = ConsultaBuscador::query()->whereKey($consulta->id)->lockForUpdate()->firstOrFail();
            if ($consulta->estado === EstadoConsulta::Cerrada) {
                throw new ReglaDeNegocioException('consulta_cerrada', 'Esa consulta ya está cerrada.');
            }

            $mensaje = MensajeConsulta::query()->create([
                'consulta_id' => $consulta->id,
                'autor_id' => $actor->userId(),
                'de_buscador' => $comoBuscador,
                'texto' => $texto,
                'archivo_id' => $foto === null ? null : $this->fotos->guardar($foto, 'foto_consulta', 'consulta_buscador', $consulta->uuid, $actor->userId()),
                'created_at' => CarbonImmutable::now(),
            ]);

            if ($comoBuscador && $consulta->estado === EstadoConsulta::Abierta) {
                $consulta->forceFill([
                    'estado' => EstadoConsulta::Respondida,
                    'respondida_at' => CarbonImmutable::now(),
                    'buscador_id' => $actor->userId(),
                ])->save();
                event(new ConsultaBuscadorRespondida($consulta->id, $consulta->uuid, $consulta->caso_id, $consulta->vendedor_id, $actor->userId()));
            }

            return $mensaje;
        });
    }
}
