<?php

declare(strict_types=1);

namespace App\Modules\Casos\Http\Requests;

use App\Modules\Casos\Application\Data\ArchivoSubido;
use App\Shared\Archivos\Fotos\Recorte;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Una foto del vehículo, con el encuadre elegido si lo hubo. Se valida por contenido y con HEIC (las del iPhone):
 * la regla `image` de Laravel las rechaza (ADR-007 §4).
 */
final class FotoRequest extends FormRequest
{
    use LeeArchivoSubido;

    private const int MAXIMO_KB = 15 * 1024;

    private const string FORMATOS = 'image/jpeg,image/png,image/webp,image/heic,image/heif,image/heic-sequence,image/heif-sequence';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'foto' => ['required', 'file', 'max:'.self::MAXIMO_KB, 'mimetypes:'.self::FORMATOS],
            ...self::reglasDelRecorte(),
        ];
    }

    /** @return array<string, list<string>> */
    public static function reglasDelRecorte(): array
    {
        return [
            'recorte' => ['nullable', 'array:x,y,ancho,alto'],
            'recorte.x' => ['required_with:recorte', 'integer', 'min:0'],
            'recorte.y' => ['required_with:recorte', 'integer', 'min:0'],
            'recorte.ancho' => ['required_with:recorte', 'integer', 'min:1'],
            'recorte.alto' => ['required_with:recorte', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'foto.required' => 'Elegí la foto.',
            'foto.mimetypes' => 'El archivo no es una foto.',
            'foto.max' => 'La foto no puede pesar más de 15 MB.',
        ];
    }

    public function foto(): ArchivoSubido
    {
        return $this->leer('foto');
    }

    public function recorte(): ?Recorte
    {
        return self::recorteDe($this->validated('recorte'));
    }

    public static function recorteDe(mixed $r): ?Recorte
    {
        return is_array($r) ? new Recorte((int) $r['x'], (int) $r['y'], (int) $r['ancho'], (int) $r['alto']) : null;
    }
}
