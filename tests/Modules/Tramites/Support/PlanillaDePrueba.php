<?php

declare(strict_types=1);

namespace Tests\Modules\Tramites\Support;

use Illuminate\Http\UploadedFile;
use Tests\Fixtures\Tramites\HojasFicticias;
use Tests\Fixtures\Tramites\PlanillasFicticias;

/** Planillas del ente cortas, con los renglones que cada test necesita. Datos ficticios. */
final class PlanillaDePrueba
{
    /** @param  array<string, string>  $renglones  número → descripción */
    public static function baja04d(array $renglones, string $dominio = 'ZZ999ZZ', string $certificado = '9900001'): UploadedFile
    {
        $hojas = (new HojasFicticias)->hojas(1)
            ->texto(1, 120, 40, 'PLANILLA DE INDIVIDUALIZACOIN DE AUTOPARTES AUTORIZADAS', 11)
            ->texto(1, 48, 62.5, 'NUMERO DE CERTIFICADO DE BAJA:')
            ->texto(1, 216, 62.5, 'NUMERO DE CONTROL FORM. 04D:')
            ->texto(1, 399, 62.5, 'DOMINIO DADO DE BAJA:')
            ->texto(1, 98, 71.5, $certificado)
            ->texto(1, 262, 71.5, PlanillasFicticias::CONTROL_04D)
            ->texto(1, 434, 71.5, $dominio);

        foreach ([0, 250] as $desplazamiento) {
            $hojas->texto(1, 57 + $desplazamiento, 91, 'DESCRIPCION')
                ->texto(1, 143 + $desplazamiento, 91, 'NUMERO')
                ->texto(1, 60 + $desplazamiento, 100, 'DE LA PIEZA')
                ->texto(1, 141 + $desplazamiento, 100, 'ETIQUETA')
                ->texto(1, 216 + $desplazamiento, 95.5, 'ETIQUETA');
        }

        $i = 0;
        foreach ($renglones as $numero => $descripcion) {
            $y = 127.0 + 37.0 * intdiv($i, 2);
            $hojas->texto(1, $i % 2 === 0 ? 139 : 388, $y, (string) $numero)->texto(1, $i % 2 === 0 ? 40 : 290, $y, $descripcion);
            $i++;
        }

        return self::archivo($hojas);
    }

    public static function archivo(HojasFicticias $hojas, string $nombre = 'planilla.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nombre, $hojas->pdf());
    }
}
