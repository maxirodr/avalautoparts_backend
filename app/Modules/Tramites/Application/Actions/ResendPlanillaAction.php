<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Application\Actions;

use App\Modules\Avisos\Contracts\TextoDeCorreo;
use App\Modules\Avisos\Contracts\TextosDeCorreo;
use App\Modules\Casos\Contracts\CasoLookup;
use App\Modules\Casos\Contracts\PapelDelCaso;
use App\Modules\Casos\Contracts\PapelesDelTramite;
use App\Modules\Tramites\Application\Services\ReenvioEnCurso;
use App\Modules\Tramites\Application\Services\TramiteBloqueado;
use App\Modules\Tramites\Domain\Enums\EnvioReiterativo;
use App\Modules\Tramites\Domain\Enums\MedioReenvio;
use App\Modules\Tramites\Domain\Models\Tramite;
use App\Modules\Tramites\Domain\Ports\CorreoAlRegistro;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use App\Shared\Exceptions\RequiereConfirmacion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * El sistema le vuelve a mandar la planilla al registro (§6.3, D-191), con la última firmada del caso: para corregirla se
 * sube otra antes. Nunca sale sin que una persona confirme (D-204), porque el trámite podría estar aprobado, y
 * confirmar dos veces manda un solo correo.
 */
final readonly class ResendPlanillaAction
{
    public const string PAPEL = 'formulario_baja_firmado';

    public const string TEXTO = 'reiterativo_baja';

    public function __construct(
        private TramiteBloqueado $tramites,
        private ReenvioEnCurso $reenvios,
        private PapelesDelTramite $papeles,
        private CasoLookup $casos,
        private TextosDeCorreo $textos,
        private CorreoAlRegistro $correo,
    ) {}

    public function execute(string $tramiteUuid, bool $confirmado, Actor $actor): Tramite
    {
        return DB::transaction(function () use ($tramiteUuid, $confirmado, $actor): Tramite {
            $tramite = $this->tramites->porUuid($tramiteUuid);
            $this->reenvios->controlarQueSeReitere($tramite);
            if ($this->reenvios->yaEstaHecho($tramite)) {
                return $tramite;
            }

            $casilla = $tramite->correo_registro
                ?? throw new ReglaDeNegocioException('falta_correo_registro', 'Falta cargar el correo del registro en el trámite.');
            $planilla = $this->planillaFirmada($tramite);
            $texto = $this->texto($tramite);

            if (! $confirmado) {
                throw new RequiereConfirmacion('confirmar_reenvio', "Fijate en la consulta del ente que el trámite no esté ya aprobado. Se le va a mandar a {$casilla} el archivo «{$planilla->nombre}». ¿Lo reenviamos?");
            }

            $reenvio = $this->reenvios->tomar($tramite, $actor->userId());
            $reenvio->forceFill([
                'medio' => MedioReenvio::Correo,
                'confirmado_por' => $actor->userId(),
                'confirmado_at' => CarbonImmutable::now(),
                'correo_registro' => $casilla,
                'documento_caso_id' => $planilla->documentoId,
                'envio_estado' => EnvioReiterativo::Pendiente,
                'envio_error' => null,
                'updated_by' => $actor->userId(),
            ])->save();
            $this->correo->encolar($reenvio->id, $texto->asunto, $texto->cuerpo);

            return $tramite;
        });
    }

    private function planillaFirmada(Tramite $tramite): PapelDelCaso
    {
        return $this->papeles->ultimos($tramite->caso_id, [self::PAPEL])[self::PAPEL]
            ?? throw new ReglaDeNegocioException('falta_planilla_firmada', 'Falta subir la planilla firmada y escaneada al caso.');
    }

    private function texto(Tramite $tramite): TextoDeCorreo
    {
        $caso = $this->casos->porId($tramite->caso_id);

        return $this->textos->armar(self::TEXTO, ['rp' => $caso->rp ?? '', 'dominio' => $caso->dominio ?? ''])
            ?? throw new ReglaDeNegocioException('falta_texto_reiterativo', 'El texto del reiterativo está desactivado: activalo en los textos de los avisos.');
    }
}
