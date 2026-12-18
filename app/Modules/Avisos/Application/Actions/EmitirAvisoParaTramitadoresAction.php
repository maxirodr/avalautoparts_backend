<?php

declare(strict_types=1);

namespace App\Modules\Avisos\Application\Actions;

use App\Modules\Avisos\Contracts\AvisoParaTramitadores;
use App\Modules\Avisos\Domain\Enums\Canal;
use App\Modules\Avisos\Domain\Enums\EstadoDestinatario;
use App\Modules\Avisos\Domain\Models\Aviso;
use App\Modules\Avisos\Domain\Models\ConfiguracionTramitador;
use App\Modules\Avisos\Domain\Models\PlantillaAviso;
use App\Modules\Avisos\Domain\Ports\CorreoDeAvisos;
use App\Modules\Avisos\Domain\Rules\TextoConVariables;
use App\Modules\Casos\Contracts\DirectorioTramitadores;
use App\Modules\Casos\Contracts\TramitadorDeCompania;
use Illuminate\Support\Facades\DB;

/**
 * Correo de avance del caso a los tramitadores que la compañía eligió para ese aviso (§6.1),
 * con el texto de la plantilla. Cada envío queda registrado en `avisos_destinatarios`.
 */
final readonly class EmitirAvisoParaTramitadoresAction
{
    public function __construct(
        private CorreoDeAvisos $correo,
        private DirectorioTramitadores $directorio,
    ) {}

    public function execute(AvisoParaTramitadores $data): ?string
    {
        $existente = Aviso::query()->where('idempotency_key', $data->idempotencyKey)->value('uuid');
        if (is_string($existente)) {
            return $existente;
        }

        $plantilla = PlantillaAviso::query()
            ->where('tipo_aviso', $data->tipoAviso)->where('canal', Canal::Email)->where('activo', true)
            ->first();
        $tramitadores = $plantilla === null ? [] : $this->destinatarios($data->companiaId, $data->tipoAviso);

        if ($plantilla === null || $tramitadores === []) {
            return null;
        }

        return DB::transaction(function () use ($data, $plantilla, $tramitadores): string {
            $aviso = Aviso::query()->createOrFirst(['idempotency_key' => $data->idempotencyKey], [
                'tipo' => $data->tipoAviso,
                'titulo' => mb_substr(TextoConVariables::armar($plantilla->asunto, $data->variables), 0, 160),
                'cuerpo' => TextoConVariables::armar($plantilla->cuerpo, $data->variables),
                'sujeto_tipo' => $data->sujeto?->tipo,
                'sujeto_uuid' => $data->sujeto?->uuid,
                'evento_id' => $data->eventoId,
            ]);

            if (! $aviso->wasRecentlyCreated) {
                return $aviso->uuid;
            }

            foreach ($tramitadores as $tramitador) {
                $destinatario = $aviso->destinatarios()->create([
                    'compania_id' => $data->companiaId,
                    'tramitador_id' => $tramitador->id,
                    'email' => $tramitador->email,
                    'canal' => Canal::Email,
                    'estado' => EstadoDestinatario::Pendiente,
                ]);
                $this->correo->encolar($destinatario->id);
            }

            return $aviso->uuid;
        });
    }

    /** @return list<TramitadorDeCompania> */
    private function destinatarios(int $companiaId, string $tipoAviso): array
    {
        $configurados = ConfiguracionTramitador::query()
            ->where('compania_id', $companiaId)->where('tipo_aviso', $tipoAviso)
            ->pluck('tramitador_id')->map(fn (mixed $id): int => (int) $id)->all();

        if ($configurados === []) {
            return [];
        }

        return array_values(array_filter(
            $this->directorio->tramitadoresDe($companiaId),
            fn (TramitadorDeCompania $t): bool => $t->activo && trim($t->email) !== '' && in_array($t->id, $configurados, true),
        ));
    }
}
