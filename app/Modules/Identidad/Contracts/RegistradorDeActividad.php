<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Contracts;

/**
 * Dejar huella en el registro de actividad desde otro módulo (§5.2, §6.5 "las excepciones siempre dejan huella").
 * Las acciones de rutas con `permiso:` ya quedan registradas solas; esto es para lo que pide más detalle
 * (por ejemplo, una excepción que se resolvió sola: "omitió el aviso de stock").
 * Llamarlo dentro de la transacción de la operación: si se deshace, no queda un registro falso.
 */
interface RegistradorDeActividad
{
    public function registrar(HechoDeActividad $hecho): void;
}
