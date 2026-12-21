<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain;

/**
 * Lo que lee el cliente en el registro de actividad (C.11), nunca el código interno de la acción.
 * Orden: la descripción que dejó quien registró; la de las acciones de Identidad; la del permiso de la ruta.
 */
final class DescripcionDeActividad
{
    private const array ACCIONES = [
        'auth.login' => 'Entró al sistema',
        'auth.logout' => 'Salió del sistema',
        'auth.fuera_de_horario' => 'Intentó entrar fuera de su horario',
        'auth.sesion_fuera_de_horario' => 'Se le cerró la sesión al terminar su horario',
        'auth.cambio_sucursal' => 'Cambió la sucursal en la que trabaja',
        'auth.contrasena_cambiada' => 'Cambió su contraseña',
        'auth.recuperacion_pedida' => 'Pidió recuperar la contraseña por correo',
        'auth.contrasena_restablecida' => 'Eligió una contraseña nueva con el enlace del correo',
        'auth.cerrar_otras_sesiones' => 'Cerró su sesión en los otros equipos',
        'identidad.matriz_cambiada' => 'Cambió los permisos de un rol',
        'identidad.rol_creado' => 'Creó un rol',
        'identidad.rol_editado' => 'Editó un rol',
        'identidad.rol_borrado' => 'Borró un rol',
        'identidad.franja_cambiada' => 'Cambió el horario de acceso de un rol',
        'identidad.persona_creada' => 'Dio de alta a una persona',
        'identidad.persona_editada' => 'Editó los datos de una persona',
        'identidad.persona_desactivada' => 'Le sacó el acceso a una persona',
        'identidad.persona_reactivada' => 'Le devolvió el acceso a una persona',
        'identidad.roles_de_persona' => 'Cambió los roles de una persona',
        'identidad.ajuste_de_persona' => 'Le sumó o quitó un acceso puntual a una persona',
        'identidad.administradores_de_area' => 'Nombró administradores de un área',
        'identidad.autorizacion_pedida' => 'Pidió una autorización',
        'identidad.autorizacion_aprobada' => 'Autorizó un pedido',
        'identidad.autorizacion_rechazada' => 'Rechazó un pedido de autorización',
        'identidad.autorizacion_no_requerida' => 'Hizo algo que no requiere autorización',
        'identidad.autorizaciones_configuradas' => 'Cambió qué acciones piden autorización',
    ];

    private const array MOTIVOS_DE_LOGIN = [
        'credenciales' => 'Intento de entrar con usuario o contraseña incorrectos',
        'sucursal' => 'Intento de entrar en una sucursal que no tiene asignada',
    ];

    public const string GENERICA = 'Acción en el sistema';

    /** @return array<string, string> */
    public static function conocidas(): array
    {
        return self::ACCIONES;
    }

    /**
     * @param  array<string, mixed>|null  $detalle
     * @param  callable(string): ?string  $descripcionDelPermiso
     */
    public static function de(string $accion, ?array $detalle, callable $descripcionDelPermiso): string
    {
        $propia = $detalle['descripcion'] ?? null;
        if (is_string($propia) && $propia !== '') {
            return $propia;
        }

        $motivo = $detalle['motivo'] ?? null;
        if ($accion === 'auth.login' && is_string($motivo) && isset(self::MOTIVOS_DE_LOGIN[$motivo])) {
            return self::MOTIVOS_DE_LOGIN[$motivo];
        }

        if (isset(self::ACCIONES[$accion])) {
            return self::ACCIONES[$accion];
        }

        foreach ((array) ($detalle['permisos'] ?? []) as $clave) {
            if (is_string($clave) && ($descripcion = $descripcionDelPermiso($clave)) !== null) {
                return $descripcion;
            }
        }

        return self::GENERICA;
    }

    public static function esIngreso(string $accion): bool
    {
        return in_array($accion, ['auth.login', 'auth.fuera_de_horario'], true);
    }
}
