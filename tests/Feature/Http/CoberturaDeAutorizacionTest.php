<?php

declare(strict_types=1);

use App\Shared\Permisos\CatalogoPermisos;
use App\Shared\Permisos\Permiso;
use Illuminate\Routing\Route;

/*
| Default deny (seguridad §2, plan de pruebas §2.2): toda ruta de la API exige sesión y un permiso
| de la matriz. Una ruta nueva sin permiso rompe la CI. Las excepciones están listadas acá, a la vista.
*/

const RUTAS_PUBLICAS = [
    'identidad.sucursales', 'identidad.login', 'identidad.contrasena.olvido', 'identidad.contrasena.restablecer',
];

/** Con sesión y sin permiso de la matriz: lo que es de la propia persona. */
const RUTAS_DE_LA_PROPIA_PERSONA = [
    'identidad.me', 'identidad.inicio', 'identidad.logout', 'identidad.sucursal', 'identidad.mi-cuenta.contrasena',
    'identidad.mi-cuenta.cerrar-otras-sesiones',
    'borradores.index', 'borradores.show', 'borradores.update', 'borradores.destroy',
    'avisos.index', 'avisos.resumen', 'avisos.leer', 'avisos.leer-todos', 'avisos.mi-correo.show', 'avisos.mi-correo.update',
];

/**
 * La pantalla de Usuarios también la abre el administrador de un área, que no tiene casillero (lo nombra el
 * administrador general, §5.2): la protege `administra_personas`, y cada Action limita a quién toca.
 */
const RUTAS_DE_ADMINISTRACION_DE_PERSONAS = [
    'identidad.usuarios.index', 'identidad.usuarios.resumen', 'identidad.usuarios.opciones', 'identidad.usuarios.store',
    'identidad.usuarios.show', 'identidad.usuarios.update', 'identidad.usuarios.roles',
    'identidad.usuarios.ajustes.update', 'identidad.usuarios.ajustes.destroy',
];

/** El panel de permisos: el casillero de roles o administrar un área; qué rol y qué casillero lo decide el alcance. */
const RUTAS_DEL_PANEL_DE_PERMISOS = ['identidad.matriz.show', 'identidad.matriz.update', 'identidad.roles.store', 'identidad.roles.update'];

/** A quién le llega un aviso interno: el permiso lo declara cada tipo (QuienEligeDestinatarios). */
const RUTAS_DE_DESTINATARIOS_DE_AVISOS = ['avisos.suscripciones.show', 'avisos.suscripciones.opciones', 'avisos.suscripciones.update'];

/** Autorizaciones de un superior: el permiso depende del tipo de cada pedido; lo verifica la Action y las listas filtran. */
const RUTAS_CON_PERMISO_SEGUN_EL_PEDIDO = [
    'identidad.autorizaciones.pendientes', 'identidad.autorizaciones.mias', 'identidad.autorizaciones.show',
    'identidad.autorizaciones.aprobar', 'identidad.autorizaciones.rechazar',
    // Lo autoriza el módulo dueño del archivo (ADR-007 §2).
    'archivos.show', 'archivos.thumb',
];

/** @return list<Route> */
function rutasDeLaApi(): array
{
    return array_values(array_filter(
        app('router')->getRoutes()->getRoutes(),
        fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'),
    ));
}

it('toda ruta de la API tiene nombre', function (): void {
    $sinNombre = array_map(fn (Route $r): string => $r->uri(), array_filter(rutasDeLaApi(), fn (Route $r): bool => $r->getName() === null));

    expect($sinNombre)->toBe([]);
});

it('toda ruta de la API exige sesión y un permiso de la matriz, salvo las listadas', function (): void {
    $faltan = [];

    foreach (rutasDeLaApi() as $route) {
        $nombre = (string) $route->getName();
        if (in_array($nombre, RUTAS_PUBLICAS, true)) {
            continue;
        }

        $middleware = $route->gatherMiddleware();
        $conSesion = in_array('auth:sanctum', $middleware, true);
        $conPermiso = collect($middleware)->contains(fn (mixed $m): bool => is_string($m) && str_starts_with($m, Permiso::MIDDLEWARE.':'));

        if (in_array($nombre, RUTAS_DEL_PANEL_DE_PERMISOS, true)) {
            $conPermiso = in_array('panel_de_permisos', $middleware, true) || in_array('panel_de_permisos:lectura', $middleware, true);
        }

        if (in_array($nombre, RUTAS_DE_DESTINATARIOS_DE_AVISOS, true)) {
            $conPermiso = in_array('elige_destinatarios', $middleware, true) || in_array('elige_destinatarios:lectura', $middleware, true);
        }

        if (in_array($nombre, RUTAS_DE_ADMINISTRACION_DE_PERSONAS, true)) {
            $conPermiso = in_array('administra_personas', $middleware, true) || in_array('administra_personas:lectura', $middleware, true);
        }

        if (! $conSesion || (! $conPermiso && ! in_array($nombre, [...RUTAS_DE_LA_PROPIA_PERSONA, ...RUTAS_CON_PERMISO_SEGUN_EL_PEDIDO], true))) {
            $faltan[] = $nombre;
        }
    }

    expect($faltan)->toBe([]);
});

it('cada permiso que piden las rutas existe en el catálogo', function (): void {
    $catalogo = app(CatalogoPermisos::class);
    $inexistentes = [];

    foreach (rutasDeLaApi() as $route) {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, Permiso::MIDDLEWARE.':')) {
                foreach (explode(',', substr($middleware, strlen(Permiso::MIDDLEWARE) + 1)) as $clave) {
                    $catalogo->existe($clave) ?: $inexistentes[] = $clave;
                }
            }
        }
    }

    expect($inexistentes)->toBe([]);
});
