<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tramites;

/**
 * Planillas del ente inventadas con la FORMA de las reales (ADR-009 §6, plan de pruebas §5):
 * dos columnas, varias hojas, descripciones en uno a cuatro renglones centradas sobre su número,
 * números de un bloque contiguo impresos fuera de orden, condición entre paréntesis, nombres
 * escritos distinto que el catálogo, encabezado de impresión del navegador en cada hoja.
 * Todos los datos son ficticios: dominio ZZ999ZZ, obleas 0099000NNN / AB000000NN.
 */
final class PlanillasFicticias
{
    public const string DOMINIO = 'ZZ999ZZ';

    public const string CERTIFICADO = '9999000001';

    public const string CONTROL_04D = '9999000002';

    public const string TRAMITE_IPV = 'RD0000009999';

    /**
     * Cómo escribe el ente algunas piezas (código del catálogo → texto impreso): con la condición,
     * sin ella, abreviado, sin tildes, junto, o con el nombre de un alias.
     */
    private const array GRAFIAS_04D = [
        '0080' => 'CAPOT',
        '0180' => 'MODULO DE INYECCION',
        '0200' => 'MOTOR SEMI ARMADO',
        '0210' => 'PORTON TRASERO',
        '0221' => 'PUERTA DELANTERA DERECHA',
        '0222' => 'PUERTA DELANTERA IZQUIERDA',
        '0230' => 'RADIADOR',
        '0540' => 'COMANDO DE LUCES Y LIMPIAPARABRISAS',
        '0855' => 'LEVANTA CRISTALES ELECTRICO TRASERO IZQ.',
        '1010' => 'PALANCA DE FRENO DE MANO CON CABLE ACERO',
    ];

    private const array GRAFIAS_IPV = [
        '0080' => 'CAPOT (SIN LA TRABA)',
        '0200' => 'MOTOR SEMI ARMADO (NO SE PERMITE DESPIEZADO)',
        '0210' => 'PORTÓN TRASERO (SIN CERRADURA Y SIN TRABA)',
        '0640' => 'EJE TRASERO (SIN PUNTA Y SIN SISTEMA DE FRENO)',
        '0731' => 'FARO AUXILIAR DERECHO',
        '0732' => 'FARO AUXILIAR IZQUIERDO',
        '0855' => 'LEVANTA CRISTALES ELÉCTRICO TRASERO IZQ',
        '1251' => 'SISTEMA DE AMORTIGUACION DE CABINA DELANTERO DER',
    ];

    /**
     * Baja física: 41 piezas en dos hojas, descripción → número (10 dígitos).
     *
     * @return array{hojas: HojasFicticias, renglones: list<array{numero: string, descripcion: string, codigo: string}>}
     */
    public static function baja04d(): array
    {
        $renglones = self::renglones(41, self::GRAFIAS_04D, static fn (int $n): string => sprintf('0099000%03d', 100 + $n));
        $hojas = (new HojasFicticias)->hojas(2);

        $hojas->texto(1, 120, 40, 'PLANILLA DE INDIVIDUALIZACOIN DE AUTOPARTES AUTORIZADAS', 11);
        $hojas->texto(1, 48, 62.5, 'NUMERO DE CERTIFICADO DE BAJA:')
            ->texto(1, 216, 62.5, 'NUMERO DE CONTROL FORM. 04D:')
            ->texto(1, 399, 62.5, 'DOMINIO DADO DE BAJA:')
            ->texto(1, 98, 71.5, self::CERTIFICADO)
            ->texto(1, 262, 71.5, self::CONTROL_04D)
            ->texto(1, 434, 71.5, self::DOMINIO);

        foreach ([0, 250] as $desplazamiento) {
            $hojas->texto(1, 57 + $desplazamiento, 91, 'DESCRIPCION')
                ->texto(1, 143 + $desplazamiento, 91, 'NUMERO')
                ->texto(1, 60 + $desplazamiento, 100, 'DE LA PIEZA')
                ->texto(1, 141 + $desplazamiento, 100, 'ETIQUETA')
                ->texto(1, 216 + $desplazamiento, 95.5, 'ETIQUETA');
        }

        foreach ([1, 2] as $pagina) {
            $hojas->texto($pagina, 24, 15, '01/01/99, 00:00')
                ->texto($pagina, 315, 15, 'about:blank')
                ->texto($pagina, 24, 818, 'about:blank')
                ->texto($pagina, 560, 818, "{$pagina}/2");
        }

        foreach ($renglones as $i => $renglon) {
            $pagina = $i < 36 ? 1 : 2;
            $fila = intdiv($pagina === 1 ? $i : $i - 36, 2);
            $y = ($pagina === 1 ? 127.0 : 43.0) + 37.0 * $fila;
            $izquierda = $i % 2 === 0;

            $hojas->texto($pagina, $izquierda ? 139 : 388, $y, $renglon['numero']);
            $lineas = self::partir($renglon['descripcion'], 16);
            foreach ($lineas as $l => $linea) {
                $hojas->texto($pagina, $izquierda ? 40 : 290, $y + ($l - (count($lineas) - 1) / 2) * 9, $linea);
            }
        }

        return ['hojas' => $hojas, 'renglones' => $renglones];
    }

    /**
     * Baja digital: 86 piezas en una hoja (y una segunda hoja solo con el encabezado, como la real),
     * número (2 letras + 8 dígitos) → descripción.
     *
     * @return array{hojas: HojasFicticias, renglones: list<array{numero: string, descripcion: string, codigo: string}>}
     */
    public static function ipv(): array
    {
        $renglones = self::renglones(86, self::GRAFIAS_IPV, static fn (int $n): string => sprintf('AB%08d', $n));
        $hojas = (new HojasFicticias)->hojas(2);

        foreach ([1, 2] as $pagina) {
            $hojas->texto($pagina, 137, 62, 'LISTADO DE PIEZAS RECUPERADAS', 10)
                ->texto($pagina, 443, 62, 'Trámite: '.self::TRAMITE_IPV, 6.5)
                ->texto($pagina, 443, 69.5, 'Fecha: 1/1/2099', 6.5)
                ->texto($pagina, 135, 73, 'BAJA CON RECUPERACION DE PIEZAS LEY N° 25761', 7.4)
                ->texto($pagina, 40, 806, 'Listado de piezas recuperadas', 7.4);
        }

        $hojas->texto(1, 34, 101, 'DOMINIO: '.self::DOMINIO, 8)
            ->texto(1, 34, 111, 'RAZÓN SOCIAL DESARMADERO:DESARMADERO FICTICIO CUIT:20000000019', 8)
            ->texto(1, 34, 130, 'DATOS DEL AUTOMOTOR', 8);

        $automotor = [
            ['DOMINIO:', self::DOMINIO, 'MARCA MOTOR:', 'MARCA DE PRUEBA'],
            ['MARCA:', 'MARCA DE PRUEBA', 'N° MOTOR:', 'MOTOR FICTICIO 001'],
            ['TIPO:', 'PICK-UP', 'MARCA CHASIS:', 'MARCA DE PRUEBA'],
            ['MODELO:', 'MODELO FICTICIO 4X2', 'N° CHASIS:', 'CHASISFICTICIO0001'],
            ['AÑO:', '2099', null, null],
        ];
        foreach ($automotor as $i => [$etiqueta, $valor, $etiquetaDerecha, $valorDerecha]) {
            $y = 142 + 9 * $i;
            $hojas->texto(1, 34, $y, $etiqueta, 8)->texto(1, 105, $y, $valor, 8);
            if ($etiquetaDerecha !== null && $valorDerecha !== null) {
                $hojas->texto(1, 298, $y, $etiquetaDerecha, 8)->texto(1, 369, $y, $valorDerecha, 8);
            }
        }

        $hojas->texto(1, 32, 199, 'LISTADO DE PIEZAS Y NÚMERO DE SERIE', 8)
            ->texto(1, 103, 212, 'NÚMERO DE SERIE Y DESCRIPCIÓN', 8)
            ->texto(1, 368, 212, 'NÚMERO DE SERIE Y DESCRIPCIÓN', 8);

        foreach ($renglones as $i => $renglon) {
            $izquierda = $i < 43;
            $y = 226 + 9.9 * ($izquierda ? $i : $i - 43);
            $hojas->texto(1, $izquierda ? 34 : 297, $y, $renglon['numero'], 7)
                ->texto(1, $izquierda ? 92 : 355, $y, $renglon['descripcion'], 7);
        }

        return ['hojas' => $hojas, 'renglones' => $renglones];
    }

    /**
     * Piezas del catálogo (las primeras `cantidad` que aplican a autos, con la grafía del ente donde
     * la hay), en orden alfabético, con números de un bloque contiguo: los últimos cuatro del bloque
     * quedan intercalados en el medio, como en las planillas reales.
     *
     * @param  array<string, string>  $grafias
     * @param  callable(int): string  $numero
     * @return list<array{numero: string, descripcion: string, codigo: string}>
     */
    private static function renglones(int $cantidad, array $grafias, callable $numero): array
    {
        /** @var list<array{codigo: string, descripcion: string, clase: string|null}> $catalogo */
        $catalogo = require dirname(__DIR__, 3).'/app/Modules/Tramites/Database/Seeders/data/piezas_catalogo_oficial.php';

        $elegidas = [];
        foreach ($catalogo as $pieza) {
            if (isset($grafias[$pieza['codigo']])) {
                $elegidas[$pieza['codigo']] = $pieza;
            }
        }
        foreach ($catalogo as $pieza) {
            if (count($elegidas) >= $cantidad) {
                break;
            }
            if ($pieza['clase'] === 'APC' && ! str_contains($pieza['descripcion'], '(')) {
                $elegidas[$pieza['codigo']] = $pieza;
            }
        }

        $renglones = array_map(static fn (array $pieza): array => [
            'descripcion' => $grafias[$pieza['codigo']] ?? $pieza['descripcion'],
            'codigo' => $pieza['codigo'],
        ], array_values($elegidas));
        usort($renglones, static fn (array $a, array $b): int => strcmp($a['descripcion'], $b['descripcion']));

        $intercaladas = [5, 12, 20, 33];
        $siguiente = 1;
        $alFinal = $cantidad - count($intercaladas) + 1;
        foreach ($renglones as $i => $renglon) {
            $renglones[$i]['numero'] = $numero(in_array($i, $intercaladas, true) ? $alFinal++ : $siguiente++);
        }

        return $renglones;
    }

    /** @return list<string> */
    private static function partir(string $texto, int $ancho): array
    {
        return explode("\n", wordwrap($texto, $ancho, "\n", true));
    }
}
