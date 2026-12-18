<?php

declare(strict_types=1);

namespace App\Shared\Etiquetas;

/** Siembra la palabra inicial de cada estado declarado. Nunca pisa la que el cliente ya editó. */
final readonly class SincronizarEtiquetas
{
    public function __construct(
        private CatalogoEtiquetas $catalogo,
        private EtiquetasEstado $etiquetas,
    ) {}

    public function execute(): void
    {
        foreach ($this->catalogo->todos() as $maquina => $enum) {
            foreach ($enum::cases() as $orden => $estado) {
                EtiquetaEstado::query()->firstOrCreate(
                    ['maquina' => $maquina, 'valor' => (string) $estado->value],
                    ['etiqueta' => $estado->etiquetaInicial(), 'color' => $estado->colorInicial(), 'orden' => $orden],
                );
            }
        }

        $this->etiquetas->olvidar();
    }
}
