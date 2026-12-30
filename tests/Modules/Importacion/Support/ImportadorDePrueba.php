<?php

declare(strict_types=1);

namespace Tests\Modules\Importacion\Support;

use App\Modules\Importacion\Application\Services\CatalogoImportadores;
use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Esquemas\Columna;
use App\Modules\Importacion\Domain\Esquemas\EsquemaConFecha;
use App\Modules\Importacion\Domain\Esquemas\EsquemaImportacion;
use App\Modules\Importacion\Domain\Esquemas\Motivo;
use App\Modules\Importacion\Domain\Esquemas\ResultadoValidacion;
use App\Modules\Importacion\Domain\Esquemas\ValidadorFila;
use App\Modules\Importacion\Domain\Ports\ContextoDeCorrida;
use App\Modules\Importacion\Domain\Ports\DestinoImportacion;
use App\Modules\Importacion\Domain\Ports\EntidadAplicada;

/**
 * Un importador de prueba para lo que es de la herramienta y no de una planilla: el contexto de la corrida,
 * los avisos por fila y el filtro por fecha. Columnas: Nombre, Fecha, Revisar (Sí/No).
 */
final class ImportadorDePrueba implements DestinoImportacion, EsquemaConFecha, EsquemaImportacion
{
    public const TipoImportacion TIPO = TipoImportacion::BajasConcluidas;

    /** @var list<ContextoDeCorrida> */
    public array $corridas = [];

    private int $siguienteId = 1;

    public static function instalar(): self
    {
        $importador = new self;
        app()->instance(self::class, $importador);
        app()->instance(CatalogoImportadores::class, new CatalogoImportadores(app(), [
            self::TIPO->value => ['esquema' => self::class, 'destino' => self::class],
        ]));

        return $importador;
    }

    public function tipo(): TipoImportacion
    {
        return self::TIPO;
    }

    public function columnas(): array
    {
        return [new Columna('nombre', ['nombre'], true), new Columna('fecha', ['fecha']), new Columna('revisar', ['revisar'])];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        return (new ValidadorFila($valores))->texto('nombre', 40, true)->fecha('fecha')->siNo('revisar')->resultado();
    }

    public function clavesDuplicado(array $normalizados): array
    {
        return [];
    }

    public function fechaDeLaFila(array $normalizados): ?string
    {
        $fecha = $normalizados['fecha'] ?? null;

        return is_string($fecha) ? $fecha : null;
    }

    public function aplicar(array $normalizados, ContextoDeCorrida $corrida): EntidadAplicada
    {
        $this->corridas[] = $corrida;
        $avisos = ($normalizados['revisar'] ?? null) === true ? [new Motivo('revisar_a_mano', 'Entró, pero hay que revisarla.')] : [];

        return new EntidadAplicada('pruebas', $this->siguienteId++, $avisos);
    }
}
