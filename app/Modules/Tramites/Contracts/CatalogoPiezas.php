<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Contracts;

/** Lectura del catálogo de piezas para el resto de los módulos (arquitectura §2, Tramites). */
interface CatalogoPiezas
{
    /**
     * Las piezas que se proponen para un vehículo: activas (las que Aval pide hoy) y que le
     * corresponden según sea auto, camioneta o camión. Ordenadas por código oficial.
     *
     * @return list<PiezaCatalogoData>
     */
    public function paraTipoVehiculo(TipoVehiculo $tipo): array;

    /** Cualquier pieza, activa o no: lo ya stockeado bajo una pieza desactivada se sigue viendo. */
    public function porId(int $piezaCatalogoId): ?PiezaCatalogoData;

    /**
     * @param  list<string>  $uuids
     * @return array<string, PiezaCatalogoData> por uuid; las que no existen no vienen
     */
    public function porUuids(array $uuids): array;

    /**
     * @param  list<int>  $ids
     * @return array<int, PiezaCatalogoData> por id
     */
    public function porIds(array $ids): array;

    /** Una pieza por su código del catálogo oficial del ente, activa o no. */
    public function porCodigoOficial(string $codigo): ?PiezaCatalogoData;

    /** "Sin la traba", "sin punta y sin sistema de freno": lo que el desarmador tiene que ver en la orden. */
    public function condicionDeEntrega(int $piezaCatalogoId): ?string;
}
