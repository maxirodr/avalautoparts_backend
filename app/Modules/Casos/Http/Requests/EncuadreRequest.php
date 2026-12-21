<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Shared\Archivos\Fotos\Recorte;
use Illuminate\Foundation\Http\FormRequest;

final class EncuadreRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return FotoRequest::reglasDelRecorte();
    }

    public function recorte(): ?Recorte
    {
        return FotoRequest::recorteDe($this->validated('recorte'));
    }
}
