# ADR-004 — Permisos: matriz editable por el cliente

- **Estado:** propuesto (Sprint 0, 18-dic-2026) — pendiente de aprobación de Juani.
- **Rol que lo firma:** CTO / Arquitecto (revisa Seguridad).
- **Fuentes:** documento del sistema v2.1 §5.1, §5.2, §6.4 ("ver los precios es un permiso"), §6.7 (cajero por sucursal), §9 (acceso externo de solo consulta, contemplado en el modelo); §8 (quién levanta Caso Complicado); D-136 (varios roles: se suman); dudas resueltas en `docs/dudas.md`; prompt §3 ("nada de roles escritos en el código", "Policy / Gate alimentado por la matriz"); `docs/arquitectura.md` §6.

## Contexto

El cliente pidió textualmente que **la definición de qué ve cada rol la manejen ellos** (§5.2). Están rediagramando los puestos con un consultor externo, así que la matriz va a cambiar seguido. Lo que el documento exige al mecanismo:

1. Un panel donde **crean roles y tildan** a qué accede cada uno.
2. Roles preseteados (los 8 de arranque), algunos **fijos** para que nadie los borre.
3. **Varios roles por persona; los permisos se suman.**
4. **Ajustes por persona**: sumar **o quitar** un acceso puntual sin crear un rol.
5. **Administrador general** que nombra **administradores por área**.
6. **Visibilidad entre áreas** configurable (Ventas y Logística comparten; Compras solo Compras; supervisor "solo lo de su equipo").
7. **"Caso Complicado" como permiso protegido**, transferible sin llamarnos.
8. Perfil de **solo lectura** que ve todo y no modifica nada.
9. **Ver precios** es un permiso.
10. **Horario de acceso por perfil**; fuera de franja no entra y avisa.
11. **Colaborador externo** con permisos recortados.
12. **Registro de actividad** consultable y exportable.

## Decisión

### 1. Implementación propia, sin `spatie/laravel-permission`

Se evaluó spatie (el estándar de facto): roles y permisos, permisos directos al usuario, unión de roles, cache. Lo que **no** resuelve y obliga a pelearle:

- **Denegaciones por persona** (requisito 4, "quitar"): spatie solo suma; quitar un permiso que da un rol exige crear un rol nuevo, que es justo lo que el cliente no quiere.
- **Admin por área** (requisito 5): hay que limitar *qué* permisos puede tocar cada admin y *a quién*; spatie no tiene el concepto, y su feature *teams* es multi-tenant (otra cosa).
- **Permisos protegidos**, **roles fijos**, **rol de solo lectura** y **franja horaria por rol**: todos atributos extra sobre sus tablas.

Terminaríamos con spatie + cinco extensiones + overrides de su cache. El modelo propio son **seis tablas y un resolver de ~150 líneas**, testeado por completo. Decisión: **propio**, en el módulo Identidad.

### 2. Modelo de datos

| Tabla | Qué guarda |
|---|---|
| `permisos` | catálogo: `clave` (`modulo.accion`, p. ej. `casos.crear`, `stock.mover`, `precios.ver`, `casos.marcar_complicado`), `area_id`, `tipo` (`lectura` / `escritura`), `protegido` (bool), `descripcion` en lenguaje del cliente. **Se siembra desde código** (un archivo por módulo, `Modules/<M>/permisos.php`) con un seeder idempotente que corre en cada deploy: agrega los nuevos, actualiza descripciones, **nunca borra** uno asignado (lo marca obsoleto) |
| `areas` | las áreas del cliente (Administración, Compras, Predio, Depósito y logística, Ventas, Facturación, Dirección…), editables |
| `roles` | creados por el cliente: `nombre`, `fijo` (no se borra ni se renombra), `solo_lectura` (no admite permisos de escritura), `externo` (colaborador externo), `franja_acceso` |
| `rol_permiso` | qué tilda cada rol |
| `rol_user` | varios roles por persona |
| `user_permiso_ajuste` | ajuste por persona: `permiso_id`, `efecto` (`concede` / `quita`), `motivo`, `otorgado_por` |
| `user_area_admin` | quién administra qué área (el admin general es un permiso: `identidad.administrar_todo`) |
| `user_ubicacion` | sucursal(es) / predio(s) de la persona, para el alcance |

**Permisos del catálogo que ya están decididos** (además de los `modulo.accion` de cada historia):

| Clave | Protegido | Titular de arranque | Por qué un casillero propio |
|---|---|---|---|
| `ventas.vehiculo_entero` | no | Administración (Entrega 3) | La venta del vehículo entero de un 08 la arma Administración, que lleva esa facturación, cuenta corriente y cobros aparte del desarmadero. Con un casillero propio no hace falta abrirle todo `ventas.crear` del mostrador; el vendedor de mostrador no lo tiene de arranque |
| `casos.marcar_complicado` | **sí** | la dirección (como en su sistema actual) | Poner la marca de Caso Complicado (§5.2) |
| `casos.levantar_complicado` | **sí** | el mismo titular que la pone | Quién la levanta es §8 ("hoy solo está definido quién la pone"); con dos casilleros, ajustarlo es tildar, no programar |

Los **8 roles de arranque** y su matriz inicial salen del pack por rol y se cargan con un **seeder de datos iniciales** que corre una sola vez (no en cada deploy): a partir de ahí son del cliente. 🔴 **Ningún `if ($user->hasRole('Vendedor'))` en el código**: el código pregunta **permisos**, nunca roles.

### 3. Permiso efectivo

```
efectivos(user) = ( ⋃ permisos de sus roles  ∪  ajustes "concede" )  −  ajustes "quita"
```

- Los roles **se suman** (requisito 3). El ajuste personal **"quita" gana** sobre cualquier rol y se aplica último: el documento pide "sumar **o quitar** un acceso concreto a una persona sin tener que crear un rol nuevo solo para ella" (§5.2); si el rol ganara, "quitar" no tendría efecto (requisito 4).
- Si la persona tiene un rol `externo`, se le quitan además todos los permisos `protegido` y los de administración, aunque otro rol se los dé.
- Un rol `solo_lectura` no puede tener permisos `escritura` (lo valida la Action que edita el rol). El perfil de solo lectura de arranque es ese rol con todos los permisos `lectura` (requisito 8).

### 4. Alcance (visibilidad) y IDOR

La matriz dice **qué** puede hacer; el alcance dice **sobre qué**. El alcance se expresa **también como permisos tildables**, para que el cliente lo maneje desde el mismo panel (requisito 6):

- `ventas.ver.propias` / `ventas.ver.sucursal` / `ventas.ver.todas`; lo mismo para órdenes, reclamos, cobros.
- `facturacion.emitir` aplica a **su** sucursal (`user_ubicacion`); `facturacion.ver.otras_sucursales` deja consultar las de las otras (§6.7).
- "Compras solo Compras" = los permisos de `casos.compras.*` solo los tilda el rol de Compras.

**Cada endpoint autoriza dos veces:**

1. **Ruta / FormRequest** — `authorize()` pregunta el permiso de la acción (`stock.mover`). Sin permiso → 403.
2. **Policy del objeto** en la Action (`Gate::authorize('ver', $venta)`) — combina permiso + alcance + estado del objeto (p. ej. la venta es suya, o de su sucursal, o tiene `ventas.ver.todas`). Objeto fuera de alcance → **403 sin revelar si existe**.

Los IDs públicos son UUIDv7 (no adivinables), pero **la seguridad no depende de eso**: cada endpoint tiene tests de *permitido*, *denegado por permiso* y *denegado por alcance* (IDOR).

**Ver precios** (requisito 9): `precios.ver` lo chequea el **API Resource** — el backend **no manda** el campo a quien no lo tiene; no es un ocultamiento de UI. Lo mismo para costos del vehículo (`casos.ver_costos`).

### 5. Administración delegada por área

- **Admin general** (`identidad.administrar_todo`): todo, incluidos los permisos protegidos y los administradores por área.
- **Admin de un área** (`user_area_admin`): da de alta y edita personas **de su área**, les asigna roles **cuyos permisos son todos de áreas que administra**, crea y edita roles de su área, aplica ajustes solo con permisos de su área. **No puede** tocar permisos protegidos, roles fijos, a otros administradores ni a sí mismo (sin escalamiento).
- Siempre tiene que quedar **al menos un admin general activo**: la Action que lo quitaría falla.

### 6. Permiso protegido "Caso Complicado"

- Son **dos casilleros protegidos** (`protegido = true`): `casos.marcar_complicado` y `casos.levantar_complicado`. De arranque los tiene el mismo titular (hoy, la dirección), como en su sistema actual; quién pone y quién levanta lo termina de definir Aval (§8), tildando.
- Solo el **admin general** los concede o quita (a un rol o a una persona). No aparecen en el panel de los admins de área.
- **Transferir** = conceder a otra persona y quitar a la anterior, en una sola operación con registro de actividad. El cliente lo hace solo, sin llamarnos.

### 7. Horario de acceso

- `roles.franja_acceso`: `null` = cualquier horario, o una lista de franjas por día de semana (`lun-vie 08:00–18:00`), en `America/Argentina/Buenos_Aires`, contemplando `feriados`.
- **Con varios roles se toma la unión** (si alguno de sus roles lo deja entrar ahora, entra). Está cerrado por el documento: con varios roles "los permisos se suman: lo que un rol no le permite y el otro sí, queda permitido" y "los roles no se pisan entre sí" (§5.2, D-136); el horario es un atributo más del perfil. Las franjas concretas de cada rol son §8.
- Se chequea **al iniciar sesión** y **en cada request** (middleware `franja.acceso`, contra la cache). Fuera de franja: login rechazado (403 `fuera_de_horario`) o, si la sesión ya estaba abierta, se cierra en la próxima request.
- **Se avisa solo cuando se rompe la restricción** (§5.2): evento `IntentoFueraDeHorario` → Avisos, a los destinatarios configurados, **uno por persona por día** (dedupe), para no llenar de avisos. Mientras el cliente no elija a quién, le llega a los administradores generales. Todo lo demás queda en el registro de actividad.
- Un feriado cuenta como domingo (valor inicial, DH-24). Una franja que cruza la medianoche se carga en dos.
- **No dejar afuera al administrador general sin que se note:** si con el cambio ningún administrador general queda pudiendo entrar a cualquier hora, el sistema pide confirmarlo (409 `confirmacion`). Es decisión del cliente, no se impide.

### 8. Cómo se conecta con Laravel

- `PermisoResolver` (Identidad, `Contracts`): `tiene(User, string $permiso): bool` y `efectivos(User): array`.
- **Gate**: un `Gate::before` consulta el resolver para habilidades con forma de permiso (`modulo.accion`); las **Policies** de cada módulo usan el resolver más el alcance. Middleware `permiso:<clave>` para rutas.
- **Las claves de permiso son constantes de un enum por módulo** (`StockPermiso::Mover`), no strings sueltos — la existencia de la clave la verifica un test contra el catálogo sembrado.
- El frontend recibe `GET /api/v1/me` con sus permisos efectivos y arma **guards por permiso** (solo UI: el backend vuelve a chequear todo).

### 9. Cache y su invalidación

- Permisos efectivos y franja por usuario en Redis: `permisos:{version}:user:{id}`.
- **Versión global** `permisos:version` (contador en Redis) que se incrementa en **cualquier** cambio de `roles`, `rol_permiso`, `rol_user`, `user_permiso_ajuste`, `user_area_admin` o del catálogo. Cambiar la versión invalida todo de una vez: con 41 personas recalcular es trivial, y no hay riesgo de olvidar una clave.
- El incremento ocurre en el listener **after commit** de `PermisosCambiados`; así nadie lee la versión nueva antes de que el cambio esté confirmado. TTL de respaldo: 10 minutos.
- La SPA refresca `/me` al volver a foco y cuando una respuesta trae 403 `permisos_cambiados`.

### 10. Registro de actividad

- Tabla `registro_actividad`, **append-only**: usuario, acción (nombre de ruta), entidad y su UUID, resultado (ok / denegado / error), IP, user-agent, fecha. **Nunca el cuerpo del request** (sin datos sensibles en logs).
- Lo escribe un middleware para toda request que modifica, más los eventos de autenticación (login, logout, fallido, fuera de horario, recuperación de contraseña) y los cambios de permisos.
- Consultable, filtrable por usuario y fecha, exportable (Query + exportación estándar). Retención: indefinida (son ~41 personas; se revisa con el volumen real).

## Alternativas descartadas

- **spatie/laravel-permission** — ver punto 1: no tiene denegaciones por persona ni delegación por área; extenderlo es más código y más frágil que el modelo propio.
- **Roles en el código** (`hasRole`) — prohibido por el prompt y contrario al pedido del cliente.
- **Denegación por persona como "rol negativo"** — complica la unión de roles y la UI; el ajuste por persona con `efecto` es más claro y es lo que el documento describe.
- **Alcance como campo aparte del permiso** (`ventas.ver` + selector propio/sucursal/todas) — se descartó para que todo sea "tildar un casillero" en la misma matriz, como pidió el cliente.
- **Invalidación de cache por usuario afectado** — calcular a quién afecta un cambio de rol es fácil de equivocar; la versión global es correcta por construcción y barata a esta escala.

## Consecuencias

- El cliente reorganiza puestos sin programador: crea roles, tilda, ajusta personas, delega por área.
- Todo endpoint nuevo exige: una clave de permiso en el catálogo de su módulo, su Policy de objeto y sus tres tests (permitido, denegado, IDOR). Es parte de la Definition of Done.
- Un cambio de permisos se refleja en segundos para todos.
- La franja horaria con varios roles es la unión (punto 7), igual que los permisos; lo cierra §5.2 (D-136). Tests: `test_franja_con_varios_roles_es_la_union`, `test_ajuste_personal_quitar_gana_sobre_el_rol`.
