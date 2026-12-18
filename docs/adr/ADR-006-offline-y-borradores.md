# ADR-006 — Celular sin señal, borradores que se guardan solos y avisos en pantalla

- **Estado:** propuesto (Sprint 0, 18-dic-2026) — pendiente de aprobación de Juani.
- **Rol que lo firma:** CTO / Arquitecto (con UX/UI y frontend).
- **Fuentes:** documento del sistema v2.1 §5.2 (quién hizo cada cosa), §4 ("las cargas largas se van guardando solas", "si la conexión va y viene, lo que se carga queda guardado en el celular y se envía solo cuando vuelve la señal; mientras está pendiente, la pantalla lo muestra como no enviado", "los avisos se reciben dentro del sistema"), §6.2 (cinco minutos por auto), §6.4 (faltantes desde el celular); prompt §3 ("lo del celular es de verdad del celular", "idempotencia en el backend antes que guards de UI"); §9 (sin app de tiendas).

## Contexto

El personal del predio trabaja **con guantes, a la intemperie y con señal despareja**. Las pantallas del celular son pocas y bien definidas: **recepción** del vehículo, **ocupación** (lugares libres), **depósito** (recibir piezas, pegar oblea, ubicar), **faltantes**, y las **fotos** de todo eso. Si una carga se pierde porque se cortó la señal, el operario no la repite y el stock deja de ser confiable (§12.8).

En la computadora el problema es otro: cargas largas (alta del caso, venta, consulta del cliente) que se pierden con un corte de luz.

Y hay que decidir cómo llegan los **avisos** a la pantalla sin WhatsApp (§9): tiempo real o casi.

## Decisión

### 1. PWA, sin app nativa

- La SPA (React + Vite) es una **PWA instalable** ("queda como un ícono más", §4): manifest + service worker con **`vite-plugin-pwa` (Workbox)**.
- El service worker **precachea el shell** (HTML, JS, CSS, íconos, fuentes self-hosted) para que la app abra sin señal.
- **Datos de lectura** para las pantallas del celular (lista de sectores con lugares libres, mi lista de trabajo, el caso que estoy recibiendo): estrategia *network-first* con respaldo en cache de hasta 12 horas, mostrada con la marca "datos de las 9:42 — sin conexión". El resto de la app requiere conexión y lo dice claramente.
- **No** se usa Background Sync como mecanismo principal: Safari de iPhone no lo soporta. El envío lo hace la propia app (punto 3); donde Background Sync existe (Android), se registra como refuerzo.

### 2. Qué funciona sin señal

Solo las **acciones del celular** que el documento pide que no se pierdan, y nada más:

| Acción | Endpoint | Recurso con UUID del cliente |
|---|---|---|
| Registrar recepción (apto / no apto, faltantes y roturas, comentario, ubicación) | `POST /predio/recepciones` | `recepcion.uuid` |
| Registrar vehículo **por identificar** | `POST /predio/vehiculos-por-identificar` | `caso.uuid` |
| Cambiar ubicación de un vehículo | `POST /predio/vehiculos/{uuid}/ubicacion` | `movimiento.uuid` |
| Recibir pieza en depósito / ubicarla en estantería / confirmar en destino | `POST /stock/piezas/{uuid}/...` | `movimiento.uuid` |
| Registrar faltante | `POST /stock/faltantes` | `faltante.uuid` |
| Subir foto (de vehículo, recepción o pieza) | `POST /archivos` | `archivo.uuid` |

Lo que necesita al servidor para decidir en el momento (**asignar una oblea**, señar, facturar, tomar una orden que otro puede estar tomando) **no** se encola: muestra "necesita conexión" y no deja avanzar. Encolar una asignación de oblea para validarla horas después rompe la promesa de "el sistema valida que cada oblea sea la que el ente le asignó" en el momento de pegarla.

### 3. La cola local (outbox) en IndexedDB

- Almacén `outbox` en IndexedDB (wrapper `idb`, ~1 KB): cada acción es un registro
  `{ idempotencyKey (UUIDv7), userId, tipo, metodo, url, body, archivos: Blob[], dependeDe?: idempotencyKey, creadoAt, intentos, estado, ultimoError }`.
- **Clave por usuario (computadoras y celulares compartidos).** En las sucursales y en el predio las PC y los celulares se comparten, y un borrador o un envío pendiente no puede quedar a nombre de otra persona (también lo exige el registro de actividad, §5.2). Todo lo local lleva el **`user_id`** en la clave: la cola es `outbox:{user_id}` y cada borrador local es `borrador:{user_id}:{tipo}:{clave}`. La app solo lee, muestra y envía lo del usuario con sesión abierta; lo de otro usuario no aparece en ninguna pantalla ni en el contador de "sin enviar".
- **La clave de idempotencia y el UUID del recurso se generan en el cliente** al confirmar la acción. El backend la recibe en el header `Idempotency-Key` y el recurso nace con ese UUID (`UNIQUE`): **un reenvío nunca duplica** (ADR-003 §5), aunque llegue tres días después o dos veces.
- **Dependencias**: la foto de una recepción referencia el UUID de la recepción (`dependeDe`); el emisor no la manda hasta que la recepción fue aceptada. Por eso el cliente puede armar todo sin conocer IDs del servidor.
- **El emisor** (un módulo único, `src/shared/offline/outbox.ts`): intenta enviar al confirmar la acción, al volver la señal (`online`), al volver la app a primer plano y cada 30 segundos mientras haya pendientes. FIFO por dependencia, de a uno, con backoff (5 s, 15 s, 60 s, 5 min).
- **Respuestas**:
  - 2xx (o la respuesta original de un reenvío) → se borra del outbox.
  - red caída / 5xx / 429 → queda `pendiente`, se reintenta.
  - **401** (sesión vencida) → se pausa todo el outbox, se pide login, y se reanuda **solo con el mismo usuario** que lo cargó (lo de otro usuario queda guardado, no se manda con otra identidad).
  - **409 / 422** (regla de negocio: sector lleno, vehículo ya recibido) → `requiere_atencion` con el mensaje del backend; el operario corrige y reenvía, o lo descarta con confirmación. **Nunca se descarta solo.**
- **Fotos sin señal**: se comprimen en el celular **antes** de guardarse (ADR-007, ~300 KB cada una), para no agotar el almacenamiento. Se pide `navigator.storage.persist()` para que el navegador no las borre.

### 4. Cómo se ve "no enviado"

- **Indicador permanente en la barra** (visible con guantes, alto contraste): "3 sin enviar" con ícono de nube tachada; verde cuando el outbox está vacío.
- **Cada ítem cargado** muestra su estado en la propia lista: *enviado* / *sin enviar* / *requiere atención*.
- Una pantalla **"Pendientes de envío"** con cada ítem, su error si lo tiene, y los botones *reintentar ahora* y *descartar* (con confirmación). El supervisor no necesita ver esto: es del dispositivo.
- **Al cerrar sesión:**
  - con **envíos pendientes** en `outbox:{user_id}`, la app **avisa** ("tenés 3 cargas sin enviar") y ofrece esperar a que se envíen; si la persona cierra igual, quedan guardados bajo su clave y se envían **solo cuando ese mismo usuario vuelve a entrar**. **Nunca se mandan con la sesión de otro usuario** ni se descartan solos.
  - los **borradores locales** de ese usuario (`borrador:{user_id}:*`) se suben al servidor y **se borran del navegador**; al volver a entrar se retoman desde la copia del servidor (C.0, "lo que quedó a medio cargar aparece como borrador al volver a entrar"). Si no hay conexión para subirlos, la app lo avisa igual que con el outbox y los deja bajo su clave, invisibles para cualquier otro usuario, hasta que puedan subirse.

### 5. Borradores de las cargas largas (§4)

Dos casos distintos, con una solución cada uno:

- **Lo que ya es una entidad del negocio con estado borrador**: la **venta** (se guarda a medio armar, se retoma, se imprime como cotización, §6.6) y la **consulta del cliente** (§6.6). Se persisten como lo que son (`Venta` en estado `Borrador`, `ConsultaCliente`), con autoguardado `PATCH` cada 3 segundos de inactividad y control de versión optimista (`version`) para que dos pestañas no se pisen.
- **Formularios largos que todavía no son una entidad**: el **alta del caso** y la **recepción** en curso. Tabla genérica `borradores (user_id, tipo, clave, payload JSON, version, updated_at)` con autoguardado cada 5 segundos, y **copia local en IndexedDB** bajo la clave `borrador:{user_id}:{tipo}:{clave}` (punto 3) en cada cambio (con un segundo de espera) para sobrevivir a un corte de luz sin conexión. Al reabrir el formulario se ofrece "retomar desde lo último guardado (hace 4 minutos)". El borrador se borra al confirmar el alta.
- El borrador **no valida reglas de negocio** ni asigna nada (el RP se asigna recién al confirmar el alta): es un apunte, no una operación.

### 6. Avisos en pantalla: polling, no websockets

**Decisión: polling corto con TanStack Query.** No se instala Reverb ni ningún servidor de websockets en la Etapa 1.

- `GET /avisos/resumen` (cantidad sin leer + los últimos 5) cada **30 segundos** mientras la pestaña está visible (Page Visibility API), con `ETag` → `304` cuando no cambió. Al volver a foco, refresco inmediato.
- Las pantallas de trabajo que cambian por otros (lista del desarmador y del buscador, tablero de órdenes, bandeja de ARCA) usan el mismo mecanismo, cada 20–30 segundos.
- **Carga**: 41 usuarios × ~3 consultas por minuto ≈ 2 requests por segundo, la mayoría `304`. Trivial.

Por qué alcanza: el documento pide que los avisos **lleguen a la pantalla de trabajo**, no que lleguen en el mismo segundo; una orden de desarme que aparece en hasta 30 segundos cumple "ninguna orden se pasa de largo" (§12.2). Websockets suman un proceso más bajo Supervisord, un puerto y un proxy más que configurar, reconexión con señal despareja en el celular y otra pieza en la puerta de staging. **Se revisa** si aparece un requisito de latencia menor a 5 segundos.

## Alternativas descartadas

- **App nativa / React Native.** Fuera de alcance (§9).
- **Encolar todo offline** (incluida la asignación de obleas y las ventas). Mueve validaciones críticas a horas después y genera conflictos difíciles de explicar al operario.
- **Background Sync como único mecanismo.** No existe en iPhone.
- **Borradores solo locales.** No sobreviven a cambiar de computadora; **solo en el servidor**, no sobreviven a un corte de señal. Se usan las dos capas.
- **Laravel Reverb / websockets.** Ver punto 6: más infraestructura que beneficio para 41 usuarios.
- **Server-Sent Events.** Conexión larga por usuario detrás del proxy y PHP-FPM ocupado; mismos problemas de reconexión, menos ganancia aún.

## Consecuencias

- El operario puede recibir un vehículo, ubicarlo y sacarle las fotos sin señal, y el sistema lo manda solo — sin duplicar nunca, gracias a las claves generadas en el cliente.
- El backend tiene que aceptar **UUID provisto por el cliente** en esos recursos, y el middleware de idempotencia guarda las respuestas 30 días.
- Las reglas del backend pueden rechazar algo cargado sin señal (sector que se llenó mientras tanto): la app lo deja en "requiere atención", nunca lo pierde.
- Se prueba en el predio con el operario real (§11), con el celular en modo avión: es un caso de los E2E del rol Predio.
- Las claves locales con `user_id` y la regla del cierre de sesión se prueban en los flujos de Playwright: un usuario deja pendientes y un borrador, cierra sesión, entra otro en el mismo navegador → no ve nada del anterior y no se envía nada con su sesión; vuelve el primero → se envía todo una sola vez y retoma su borrador.
