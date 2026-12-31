<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Rules\Texto;

/**
 * E2-IMP-01 · La planilla del buscador (§10, §11 Entrega 2, H-SIS-16): lo que el buscador tiene anotado de cada
 * vehículo. Cada renglón dice, de un vehículo (su RP), si una pieza sigue puesta, cuántas y en qué estado.
 *
 * El archivo de Aval todavía no llegó y su forma no está en el material (dudas DN-104): estas columnas son el
 * supuesto de arranque, con los encabezados que ya usan las otras planillas. Lo que haya que ajustar cuando llegue
 * está en el README del módulo.
 */
final class PlanillaBuscadorEsquema implements EsquemaImportacion
{
    private const int CANTIDAD_MAXIMA = 99;

    /** Cómo se escribe en una planilla que la pieza está o no está. */
    private const array ESTA = ['si', 's', '1', 'x', 'true', 'verdadero', 'esta', 'ok', 'tiene', 'hay', 'disponible'];

    private const array NO_ESTA = ['no', 'n', '0', 'false', 'falso', 'no esta', 'falta', 'faltante', 'no tiene', 'no hay'];

    /** Lo que se lee en la planilla → la escala del sistema (§6.4). */
    private const array CONSERVACION = [
        'muy bueno' => 'muy_bueno', 'muy buena' => 'muy_bueno', 'muy bien' => 'muy_bueno', 'mb' => 'muy_bueno', 'excelente' => 'muy_bueno',
        'bueno' => 'bueno', 'buena' => 'bueno', 'bien' => 'bueno', 'b' => 'bueno',
        'regular' => 'regular', 'r' => 'regular',
        'malo' => 'malo', 'mala' => 'malo', 'mal' => 'malo', 'm' => 'malo',
    ];

    public function tipo(): TipoImportacion
    {
        return TipoImportacion::PlanillaBuscador;
    }

    public function columnas(): array
    {
        return [
            new Columna('rp', ['rp', 'alta 04d', 'alta04d', 'nro alta', 'numero interno', 'nro interno'], requerida: true),
            new Columna('pieza', ['pieza', 'repuesto', 'autoparte'], requerida: true),
            new Columna('esta', ['esta', 'estado', 'tiene', 'hay', 'disponible']),
            new Columna('cantidad', ['cantidad', 'cant', 'unidades']),
            new Columna('conservacion', ['conservacion', 'estado de conservacion', 'condicion', 'calidad']),
            new Columna('observacion', ['observacion', 'observaciones', 'comentario', 'comentarios', 'nota', 'notas', 'detalle']),
            new Columna('dominio', ['dominio', 'patente']),
        ];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        $resultado = (new ValidadorFila($valores))
            ->entero('rp', requerido: true)
            ->texto('pieza', 120, requerido: true)
            ->texto('observacion', 255)
            ->texto('dominio', 20)
            ->resultado();
        $normalizados = $resultado->normalizados;
        $motivos = $resultado->motivos;

        $conservacion = self::conservacion($valores['conservacion'] ?? '', $motivos);
        $esta = self::esta($valores['esta'] ?? '', $conservacion, $motivos);
        $cantidad = self::cantidad($valores['cantidad'] ?? '', $motivos);
        if ($esta === false && $cantidad !== null && $cantidad > 0) {
            $motivos[] = Motivo::invalido('cantidad', 'el renglón dice que la pieza no está y a la vez trae una cantidad');
        }

        // Figurar en la planilla sin aclarar nada es que está; una cantidad en cero es que no está.
        $normalizados['esta'] = ($esta ?? true) && $cantidad !== 0;
        $normalizados['cantidad'] = $normalizados['esta'] ? $cantidad : null;
        $normalizados['conservacion'] = $normalizados['esta'] ? $conservacion : null;
        $normalizados['clave'] = self::clave($normalizados);

        return new ResultadoValidacion($normalizados, $motivos);
    }

    /** Un vehículo lleva cada pieza en un solo renglón, con su cantidad: dos renglones de la misma pieza se contradicen. */
    public function clavesDuplicado(array $normalizados): array
    {
        $clave = $normalizados['clave'] ?? null;

        return is_string($clave) ? ['rp_y_pieza' => $clave] : [];
    }

    /** @param  array<string, scalar|list<string>|null>  $normalizados */
    private static function clave(array $normalizados): ?string
    {
        $rp = $normalizados['rp'] ?? null;
        $pieza = $normalizados['pieza'] ?? null;

        return is_int($rp) && is_string($pieza) ? "{$rp}|".Texto::claveNombre($pieza) : null;
    }

    /** @param  list<Motivo>  $motivos */
    private static function conservacion(string $celda, array &$motivos): ?string
    {
        $valor = Texto::claveNombre($celda);
        if ($valor === '') {
            return null;
        }
        if (! isset(self::CONSERVACION[$valor])) {
            $motivos[] = Motivo::invalido('conservacion', 'se espera Muy bueno, Bueno, Regular o Malo');
        }

        return self::CONSERVACION[$valor] ?? null;
    }

    /**
     * Sí o No. Si en esa columna viene el estado de la pieza («Bueno»), la pieza está y ese es su estado.
     *
     * @param  list<Motivo>  $motivos
     */
    private static function esta(string $celda, ?string &$conservacion, array &$motivos): ?bool
    {
        $valor = Texto::claveNombre($celda);
        if ($valor === '') {
            return null;
        }
        if (isset(self::CONSERVACION[$valor])) {
            $conservacion ??= self::CONSERVACION[$valor];

            return true;
        }
        if (in_array($valor, self::ESTA, true)) {
            return true;
        }
        if (in_array($valor, self::NO_ESTA, true)) {
            return false;
        }
        $motivos[] = Motivo::invalido('esta', 'se espera Sí o No');

        return null;
    }

    /** @param  list<Motivo>  $motivos */
    private static function cantidad(string $celda, array &$motivos): ?int
    {
        $valor = Texto::limpio($celda);
        if ($valor === '') {
            return null;
        }
        if (preg_match('/^\d{1,2}$/', $valor) !== 1 || (int) $valor > self::CANTIDAD_MAXIMA) {
            $motivos[] = Motivo::invalido('cantidad', 'se espera un número entero');

            return null;
        }

        return (int) $valor;
    }
}
