<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Http\Requests\Concerns;

use App\Modules\Tramites\Application\Data\PapelSubido;
use Illuminate\Http\UploadedFile;

/** Un PDF o una foto que acompaña al pedido, en el campo `archivo`. */
trait ConPapel
{
    /** @return list<string> */
    private function reglasDelPapel(): array
    {
        return ['file', 'max:10240', 'mimetypes:application/pdf,image/jpeg,image/png,image/webp'];
    }

    public function papel(): ?PapelSubido
    {
        $archivo = $this->file('archivo');

        return $archivo instanceof UploadedFile
            ? new PapelSubido((string) $archivo->get(), (string) $archivo->getMimeType(), $archivo->getClientOriginalName())
            : null;
    }
}
