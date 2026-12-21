<?php

declare(strict_types=1);

namespace App\Shared\Archivos;

use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Guarda y lee archivos en el disco privado (ADR-007 §2–§3). El código solo conoce este servicio: pasar a un
 * almacenamiento S3 es cambiar `archivos.disco`. Idempotente: el mismo contenido para el mismo propietario
 * devuelve el archivo que ya existe.
 */
final readonly class AlmacenArchivos
{
    public function __construct(private Filesystems $discos) {}

    public function guardar(ArchivoNuevo $nuevo): Archivo
    {
        $sha256 = hash('sha256', $nuevo->contenido);

        $existente = Archivo::query()->where([
            'propietario_tipo' => $nuevo->propietarioTipo,
            'propietario_uuid' => $nuevo->propietarioUuid,
            'sha256' => $sha256,
        ])->first();

        if ($existente !== null) {
            return $existente;
        }

        $disco = $this->disco();
        $ruta = sprintf('%s/%s/%s/%s', $nuevo->propietarioModulo, $nuevo->tipo, now()->format('Y/m'), Str::uuid7()->toString());

        if (! $this->discos->disk($disco)->put($ruta, $nuevo->contenido)) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        return Archivo::query()->create([
            'disco' => $disco,
            'ruta' => $ruta,
            'nombre_original' => $nuevo->nombreOriginal === null ? null : mb_substr($nuevo->nombreOriginal, 0, 255),
            'mime' => $nuevo->mime,
            'bytes' => strlen($nuevo->contenido),
            'sha256' => $sha256,
            'ancho' => $nuevo->ancho,
            'alto' => $nuevo->alto,
            'tipo' => $nuevo->tipo,
            'propietario_modulo' => $nuevo->propietarioModulo,
            'propietario_tipo' => $nuevo->propietarioTipo,
            'propietario_uuid' => $nuevo->propietarioUuid,
            'subido_por' => $nuevo->subidoPor,
            'derivado_de_id' => $nuevo->derivadoDeId,
            'created_by' => $nuevo->subidoPor,
        ]);
    }

    public function contenido(Archivo $archivo): string
    {
        return (string) $this->discos->disk($archivo->disco)->get($archivo->ruta);
    }

    /**
     * La respuesta que lo entrega, ya autorizado por el módulo dueño (ADR-007 §2): privado en caché,
     * sin adivinar el tipo, y como descarga todo lo que no sea imagen.
     */
    public function respuesta(Archivo $archivo, bool $miniatura = false): StreamedResponse
    {
        // Hasta que la cola genera la miniatura, se entrega la foto entera (ADR-007 §4).
        $chica = $miniatura && $archivo->thumbnail_ruta !== null;
        $ruta = $chica ? $archivo->thumbnail_ruta : $archivo->ruta;
        $nombre = $archivo->nombre_original ?? ($archivo->uuid.($archivo->esImagen() ? '.jpg' : ''));

        return $this->discos->disk($archivo->disco)->response($ruta, $nombre, [
            'Content-Type' => $chica ? 'image/jpeg' : $archivo->mime,
            'Cache-Control' => 'private, max-age=3600',
            'ETag' => '"'.$archivo->sha256.($chica ? '-mini' : '').'"',
            'X-Content-Type-Options' => 'nosniff',
        ], $archivo->esImagen() ? 'inline' : 'attachment');
    }

    public function guardarMiniatura(Archivo $archivo, string $jpeg): void
    {
        $ruta = $archivo->ruta.'-mini';

        if (! $this->discos->disk($archivo->disco)->put($ruta, $jpeg)) {
            throw new RuntimeException('No se pudo guardar la miniatura.');
        }

        $archivo->update(['thumbnail_ruta' => $ruta]);
    }

    /** Borra el contenido físico de un archivo que ya no está en la base (la foto original pasada su plazo). */
    public function borrarContenido(Archivo $archivo): void
    {
        $this->discos->disk($archivo->disco)->delete(array_filter([$archivo->ruta, $archivo->thumbnail_ruta]));
    }

    private function disco(): string
    {
        $disco = config('archivos.disco');

        return is_string($disco) && $disco !== '' ? $disco : 'local';
    }
}
