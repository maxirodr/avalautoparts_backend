<?php

declare(strict_types=1);

namespace App\Modules\Casos\Application\Actions;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Modules\Casos\Application\Services\PaseAlHistorico;
use App\Modules\Casos\Domain\Enums\TipoCaso;
use App\Modules\Casos\Domain\Models\Caso;
use App\Modules\Casos\Domain\Models\DocumentoCaso;
use App\Modules\Casos\Domain\Models\TipoDocumento;
use App\Modules\Casos\Domain\Rules\DocumentosFaltantes;
use App\Modules\Casos\Events\DocumentoDelMotorCargado;
use App\Shared\Archivos\AlmacenArchivos;
use App\Shared\Archivos\ArchivoNuevo;
use App\Shared\Auth\Actor;
use App\Shared\Exceptions\ReglaDeNegocioException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;

/**
 * Sube un documento del caso (§6.1): título, formulario firmado, certificado de baja, planilla del ente, factura del
 * proveedor… Queda quién lo subió y cuándo. Subir el mismo archivo dos veces no lo duplica.
 */
final readonly class UploadDocumentoCasoAction
{
    public const array MIMES = ['application/pdf', 'image/jpeg', 'image/png'];

    public const string ARCHIVO_DOCUMENTO = 'documento_caso';

    public const string FORMULARIO_DEL_MOTOR = 'formulario_motor';

    public function __construct(
        private AlmacenArchivos $archivos,
        private Dispatcher $eventos,
        private PaseAlHistorico $historico,
    ) {}

    public function execute(string $casoUuid, string $tipoCodigo, ArchivoSubido $subido, ?string $observacion, Actor $actor): DocumentoCaso
    {
        if (! in_array($subido->mime, self::MIMES, true)) {
            throw new ReglaDeNegocioException('documento_formato', 'El documento tiene que ser un PDF o una imagen JPG o PNG.');
        }

        // La factura del proveedor lleva número, fecha e importe, y puede cubrir varios vehículos.
        if ($tipoCodigo === DocumentosFaltantes::FACTURA_PROVEEDOR) {
            throw new ReglaDeNegocioException('documento_es_factura', 'La factura del proveedor se carga en los pagos del vehículo.');
        }

        $tipo = TipoDocumento::query()->where('codigo', $tipoCodigo)->where('activo', true)->first()
            ?? throw new ReglaDeNegocioException('documento_tipo_invalido', 'Ese tipo de documento no existe.');

        return DB::transaction(function () use ($casoUuid, $tipo, $subido, $observacion, $actor): DocumentoCaso {
            $caso = Caso::query()->where('uuid', $casoUuid)->lockForUpdate()->firstOrFail();
            $esDelMotor = $tipo->codigo === self::FORMULARIO_DEL_MOTOR;

            if ($esDelMotor && $caso->tipo_caso !== TipoCaso::Baja04cam) {
                throw new ReglaDeNegocioException('documento_no_corresponde', 'El formulario del motor solo lo lleva un 04CAM.');
            }

            $archivo = $this->archivos->guardar(new ArchivoNuevo(
                contenido: $subido->contenido,
                mime: $subido->mime,
                tipo: self::ARCHIVO_DOCUMENTO,
                propietarioModulo: 'casos',
                propietarioTipo: 'caso',
                propietarioUuid: $caso->uuid,
                nombreOriginal: $subido->nombreOriginal,
                subidoPor: $actor->userId(),
            ));

            $existente = DocumentoCaso::query()->where(['caso_id' => $caso->id, 'archivo_id' => $archivo->id])->first();

            $documento = $existente ?? DocumentoCaso::query()->create([
                'caso_id' => $caso->id,
                'tipo_documento_id' => $tipo->id,
                'archivo_id' => $archivo->id,
                'observacion' => $observacion,
                'created_by' => $actor->userId(),
                'updated_by' => $actor->userId(),
            ]);

            if ($esDelMotor) {
                $this->eventos->dispatch(new DocumentoDelMotorCargado($caso->id, $actor->userId()));
            }
            // La constancia de compactación cierra el caso, salvo que le quede algo abierto (§6.4).
            if ($tipo->codigo === PaseAlHistorico::CONSTANCIA) {
                $this->historico->evaluar($caso, $actor->userId());
            }

            return $documento;
        });
    }
}
