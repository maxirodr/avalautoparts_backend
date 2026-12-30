<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Domain\Esquemas;

use App\Modules\Importacion\Domain\Enums\TipoImportacion;
use App\Modules\Importacion\Domain\Rules\Texto;

/**
 * E1-IMP-03 · Casos y vehículos del sistema actual (listado del 04D más los datos del alta; modelo-datos §16.1).
 *
 * - `Alta 04d` es el RP del caso y no se renumera (crit. 3); dos filas con el mismo RP no se cargan.
 * - El tipo sale de las marcas del alta (F04D, IPV, baja definitiva, alta de motor, 08): una sola; dos → a revisión.
 * - El trámite pasa en el estado en que está (crit. 1): `Recupero` 1 = finalizado; si no, enviado cuando el
 *   `Tracking` ya registró la planilla enviada; lo dudoso queda armando.
 * - `Fecha` es la del alta: con el filtro por fecha de la corrida, lo anterior queda salteado (crit. 2).
 */
final class CasosEsquema implements EsquemaConFecha, EsquemaImportacion
{
    /** Marca del alta → tipo de caso de Casos. */
    public const array TIPOS = [
        'marca_f04d' => 'baja_04d',
        'marca_ipv' => 'ipv',
        'marca_baja_definitiva' => 'baja_04c',
        'marca_alta_motor' => 'baja_04cam',
        'marca_08' => 'formulario_08',
    ];

    public const array VARIANTES_08 = ['marca_recupero_robo' => 'recupero_robo', 'marca_pago_diferencia' => 'pago_diferencia'];

    public const array TIPOS_VEHICULO = ['auto' => 'auto', 'automovil' => 'auto', 'camioneta' => 'camioneta', 'pick up' => 'camioneta', 'pickup' => 'camioneta', 'camion' => 'camion'];

    public function tipo(): TipoImportacion
    {
        return TipoImportacion::Casos;
    }

    public function columnas(): array
    {
        return [
            new Columna('rp', ['alta 04d', 'alta04d', 'rp', 'cod 04d', 'codigo 04d', 'nro alta'], requerida: true),
            new Columna('fecha', ['fecha', 'fecha alta']),
            new Columna('tracking', ['tracking']),
            new Columna('recupero', ['recupero']),
            new Columna('numero_04d', ['nro 04d', 'nro04d', 'numero 04d', 'nro formulario 04d']),
            new Columna('siniestro', ['nro siniestro', 'numero siniestro', 'siniestro']),
            new Columna('marca', ['marca', 'marca auto']),
            new Columna('modelo', ['modelo', 'modelo auto']),
            new Columna('submodelo', ['submodelo', 'sub modelo']),
            new Columna('dominio', ['dominio', 'patente']),
            new Columna('empresa', ['empresa', 'compania', 'aseguradora']),
            new Columna('localidad', ['localidad']),
            new Columna('datos_retiro', ['datos retiro']),
            new Columna('tipo_vehiculo', ['tipo', 'tipo vehiculo']),
            new Columna('marca_motor', ['marca motor']),
            new Columna('numero_motor', ['numero motor', 'nro motor']),
            new Columna('marca_chasis', ['marca chasis']),
            new Columna('numero_chasis', ['numero chasis', 'nro chasis']),
            new Columna('comentario', ['comentario']),
            new Columna('fecha_historico', ['fecha historico']),
            new Columna('marca_f04d', ['f04d', 'chkf04d']),
            new Columna('marca_ipv', ['ipv', 'chkipv']),
            new Columna('marca_baja_definitiva', ['baja definitiva', 'chkbajadefinitiva']),
            new Columna('marca_alta_motor', ['alta motor', 'chkaltamotor']),
            new Columna('marca_08', ['formulario 08', 'formulario cero ocho', 'chkformularioceroocho']),
            new Columna('marca_recupero_robo', ['recupero robo', 'recupero de robo', 'chkrecuperorobo']),
            new Columna('marca_pago_diferencia', ['pago diferencia', 'pago por diferencia', 'chkpagodiferencia']),
            new Columna('marca_complicado', ['caso complicado', 'complicado', 'chkcasocomplicado']),
        ];
    }

    public function validar(array $valores): ResultadoValidacion
    {
        $validador = (new ValidadorFila($valores))
            ->entero('rp', requerido: true)
            ->fecha('fecha')
            ->texto('tracking', 2000)
            ->texto('recupero', 10)
            ->texto('numero_04d', 40)
            ->texto('siniestro', 40)
            ->texto('marca', 80)
            ->texto('modelo', 80)
            ->texto('submodelo', 80)
            ->texto('dominio', 20)
            ->texto('empresa', CompaniasEsquema::LARGO_RAZON_SOCIAL)
            ->texto('localidad', 80)
            ->parrafo('datos_retiro', 2000)
            ->texto('tipo_vehiculo', 20)
            ->texto('marca_motor', 40)
            ->texto('numero_motor', 40)
            ->texto('marca_chasis', 40)
            ->texto('numero_chasis', 40)
            ->parrafo('comentario', 4000)
            ->fecha('fecha_historico');

        foreach ([...array_keys(self::TIPOS), ...array_keys(self::VARIANTES_08), 'marca_complicado'] as $marca) {
            $validador->siNo($marca);
        }

        $resultado = $validador
            ->unaMarcada('tipo_caso', array_keys(self::TIPOS))
            ->unaMarcada('variante_08', array_keys(self::VARIANTES_08), requerida: false)
            ->resultado();

        return $this->completar($resultado);
    }

    public function clavesDuplicado(array $normalizados): array
    {
        return is_int($normalizados['rp'] ?? null) ? ['rp' => (string) $normalizados['rp']] : [];
    }

    public function fechaDeLaFila(array $normalizados): ?string
    {
        $fecha = $normalizados['fecha'] ?? null;

        return is_string($fecha) ? $fecha : null;
    }

    /** Traduce las marcas a los valores de Casos y Tramites, y suma los motivos que dependen de varias columnas. */
    private function completar(ResultadoValidacion $resultado): ResultadoValidacion
    {
        $normalizados = $resultado->normalizados;
        $motivos = $resultado->motivos;
        $marcaTipo = $normalizados['tipo_caso'] ?? null;
        $marcaVariante = $normalizados['variante_08'] ?? null;
        $normalizados['tipo_caso'] = is_string($marcaTipo) ? self::TIPOS[$marcaTipo] : null;
        $normalizados['variante_08'] = is_string($marcaVariante) ? self::VARIANTES_08[$marcaVariante] : null;

        if ($normalizados['tipo_caso'] === 'formulario_08' && $normalizados['variante_08'] === null) {
            $motivos[] = Motivo::faltaDato('variante_08');
        }

        if ($normalizados['tipo_caso'] !== null && $normalizados['tipo_caso'] !== 'formulario_08' && $normalizados['variante_08'] !== null) {
            $motivos[] = Motivo::invalido('variante_08', 'solo corresponde a un 08');
        }

        $tipoVehiculo = $normalizados['tipo_vehiculo'] ?? null;
        $normalizados['tipo_vehiculo'] = is_string($tipoVehiculo) ? (self::TIPOS_VEHICULO[Texto::claveNombre($tipoVehiculo)] ?? null) : null;

        if (is_string($tipoVehiculo) && $normalizados['tipo_vehiculo'] === null) {
            $motivos[] = Motivo::invalido('tipo_vehiculo', 'se espera auto, camioneta o camión');
        }

        $normalizados['estado_tramite'] = self::estadoDelTramite($normalizados['recupero'] ?? null, $normalizados['tracking'] ?? null);

        return new ResultadoValidacion($normalizados, $motivos);
    }

    /** modelo-datos §16.1: `recupero` 1 = finalizado; si no, enviado cuando el tracking registró la planilla enviada. */
    public static function estadoDelTramite(mixed $recupero, mixed $tracking): string
    {
        if (is_string($recupero) && trim($recupero) === '1') {
            return 'finalizado';
        }

        $texto = is_string($tracking) ? Texto::claveNombre($tracking) : '';

        return str_contains($texto, 'planilla') && preg_match('/\benvi(o|ada|ado)\b/', $texto) === 1 ? 'enviado' : 'armando';
    }
}
