<?php

declare(strict_types=1);

namespace App\Modules\Casos\Infrastructure\Contracts;

use App\Modules\Casos\Application\Actions\UploadDocumentoCasoAction;
use App\Modules\Casos\Contracts\DocumentoDelMotor;
use App\Modules\Casos\Domain\Enums\ParteFormulario;
use App\Modules\Casos\Domain\Models\DocumentoCaso;
use App\Modules\Casos\Domain\Models\FormularioBaja;
use App\Modules\Casos\Domain\Models\TipoDocumento;

final class DocumentoDelMotorEnBase implements DocumentoDelMotor
{
    public function numeroDe(int $casoId): ?string
    {
        return FormularioBaja::query()->where(['caso_id' => $casoId, 'parte' => ParteFormulario::Motor->value])->first()?->numero_formulario;
    }

    public function escaneadoDe(int $casoId): ?int
    {
        return DocumentoCaso::query()
            ->where('caso_id', $casoId)
            ->whereIn('tipo_documento_id', TipoDocumento::query()->select('id')->where('codigo', UploadDocumentoCasoAction::FORMULARIO_DEL_MOTOR))
            ->latest('id')
            ->first()?->id;
    }
}
