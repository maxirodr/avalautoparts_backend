# Módulo `Avisos`

**De qué se ocupa:** Avisos dentro del sistema para todos y por correo (opcional por usuario). Lo alimentan los eventos de dominio de los demás módulos.

**Sección del documento del sistema (v2.1):** transversal (§4)

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `avisos/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `AvisosServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Avisos/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

Fuente: §4, §6.1, §9, C.0 *Avisos del sistema*, DN-05, DH-18.

- **Dentro del sistema, para todos** (§4): cada aviso queda contra cada persona que tiene que enterarse (`avisos_destinatarios`, canal `sistema`), con leído / no leído por persona y el acceso directo a lo que lo originó (`sujeto_tipo` + `sujeto_uuid`; el front arma el enlace, nunca se guarda una URL).
- **Nunca WhatsApp** (§9): los canales son `sistema` y `email`, y nada más.
- **Una sola vez**: `avisos.idempotency_key` es única. Un doble clic, un reintento o el scheduler corriendo dos veces devuelven el aviso que ya existe, sin avisar ni mandar correo de nuevo. La clave identifica el hecho: `tipo:sujeto:fecha`.
- **También por correo, si la persona lo eligió** (§4, DH-18): `avisos_preferencias.recibir_email`, desactivado para todos de entrada (sin fila = no). Lo cambia la persona en Mi cuenta (sin permiso de la matriz) o quien tenga `avisos.configurar`. Las dos personas que nombra §4 se activan en la configuración inicial: no se siembran. A una persona desactivada no le sale el correo.
- **El correo nunca frena la operación**: sale por la cola `mail` (`QueuedMailable`, 1/s) y recién después del commit. Al salir, el envío queda `enviado` con su hora; si se agotan los reintentos, `fallido` con el motivo.
- **Al tramitador, según la compañía** (§6.1): por compañía se guarda qué aviso le llega a cada tramitador (`avisos_tramitadores`, la grilla entera, como la matriz de permisos). Solo tramitadores de esa compañía, activos, y avisos que tienen texto. Cada envío queda registrado: qué se avisó, a quién (correo copiado en ese momento) y cuándo.
- **Textos ya armados** (DN-05): `plantillas_aviso`, uno por movimiento. Arrancan con la grilla de mensajes del tracking del sistema actual, que migra Importacion por `RegistroMensajesPreseteados` (no pisa lo editado). Los edita quien cambia las palabras de los estados (`parametros.editar`). Una plantilla inactiva no sale. Variables `{rp}`, `{dominio}`…: la que no tiene valor queda escrita, para que se note.
- **A quién le llega un aviso interno** (§5.2 "a quienes ustedes elijan", `avisos/suscripciones/{tipo}`): cada tipo declara qué permiso elige sus destinatarios, en el `boot` del módulo que avisa (`QuienEligeDestinatarios::declarar`), y el middleware `elige_destinatarios` lo controla. `fuera_de_horario` (Identidad): `avisos.configurar` o `identidad.franjas`. `factura_faltante` (Casos, H-ADM-25): solo `casos.pagos`, de Administración; el Administrador del sistema no, porque H-SIS-09 es el correo de cada persona, no esta lista. Un tipo que ningún módulo declaró da 404. `GET avisos/suscripciones/{tipo}/opciones`, con el mismo control que ver la suscripción, lista a quién se puede elegir: exactamente lo que acepta el PUT. Trae `personas` y `roles` con `uuid`, `nombre` y `activo`, y `permisos` vigentes con `clave` y `descripcion`. Nunca correo ni datos de contacto.
- **Solo lectura** (§5.1 "ve todo"): `avisos.consultar` (lectura) abre las lecturas de la configuración: preferencias de correo, a quién le llega cada aviso, plantillas, tramitadores y envíos de cada compañía. Ninguna escritura. Le llega a los roles de solo lectura al crearse en el catálogo.
- **Compañías y tramitadores son de Casos**: Avisos guarda `compania_id` / `tramitador_id` sin FK y lee los tramitadores por `Casos\Contracts\DirectorioTramitadores` (lo implementa Casos). La FK compuesta `(tramitador_id, compania_id) → tramitadores(id, compania_id)` se agrega cuando existan esas tablas.

## Cómo avisa otro módulo

```php
app(Avisador::class)->avisar(new AvisoParaPersonas(          // App\Modules\Avisos\Contracts\*
    tipo: 'orden_pedida', titulo: 'Nueva orden de desarme', cuerpo: "Hay una orden para el RP {$rp}.",
    userIds: [$buscadorId], idempotencyKey: "orden_pedida:orden:{$orden->uuid}",
    sujeto: new SujetoDelAviso('orden', $orden->uuid),
));
// Al tramitador: app(AvisadorDeTramitadores::class)->avisarATramitadores(new AvisoParaTramitadores($companiaId, 'vehiculo_retirado', ['rp' => $rp, 'dominio' => $dominio], "vehiculo_retirado:caso:{$caso->uuid}", new SujetoDelAviso('caso', $caso->uuid)));
```

Llamalo desde un listener async (`afterCommit`) o dentro de la transacción de la acción: si se deshace, no sale ningún correo.

## API

| Método y ruta (`/api/v1`) | Permiso | Qué hace |
|---|---|---|
| `GET avisos?no_leidos=1&per_page=` | sesión | Mi bandeja, paginada |
| `GET avisos/resumen` | sesión | `{ no_leidos, ultimos[5] }` con `ETag` (304 si no cambió) |
| `POST avisos/{uuid}/leido` · `POST avisos/leidos` | sesión | Marcar uno / todos los míos |
| `GET` · `PUT avisos/mi-correo` `{ recibir_email }` | sesión | Mi cuenta: correo opcional |
| `GET avisos/preferencias` · `PUT avisos/preferencias/{user_uuid}` | `avisos.configurar` | El correo de cada persona |
| `GET avisos/plantillas` · `PUT avisos/plantillas/{uuid}` `{ asunto, cuerpo, activo }` | `parametros.editar` | Textos armados |
| `GET` · `PUT avisos/companias/{id}/tramitadores` `{ tramitadores: [{ id, avisos: [tipo] }] }` | `casos.companias` | A quién le llega cada aviso |
| `GET avisos/companias/{id}/envios?sujeto_uuid=` | `casos.companias` | Qué se avisó, a quién y cuándo |
