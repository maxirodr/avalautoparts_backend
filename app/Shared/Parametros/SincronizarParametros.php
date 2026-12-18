<?php

declare(strict_types=1);

namespace App\Shared\Parametros;

/**
 * Siembra los parámetros que declaran los módulos con su valor inicial. Idempotente (corre en cada deploy):
 * agrega los nuevos y actualiza tipo y descripción, pero **nunca pisa un valor** que ya está en la base.
 */
final readonly class SincronizarParametros
{
    public function __construct(
        private CatalogoParametros $catalogo,
        private Parametros $parametros,
    ) {}

    public function execute(): int
    {
        $nuevos = 0;

        foreach ($this->catalogo->todos() as $declarado) {
            $parametro = Parametro::query()->firstOrNew(['clave' => $declarado->clave]);

            if (! $parametro->exists) {
                $parametro->valor = $declarado->valorInicial;
                $parametro->vigente_desde = now();
                $nuevos++;
            }

            $parametro->modulo = $declarado->modulo();
            $parametro->tipo = $declarado->tipo;
            $parametro->descripcion = $declarado->descripcion;
            $parametro->save();
        }

        $this->parametros->olvidar();

        return $nuevos;
    }
}
