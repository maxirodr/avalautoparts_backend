# Historias — Buscador

> El que va a ver la pieza, desde el celular. Comparte con el desarmador la pantalla de trabajo del día.

**Fuente de los pasos:** Buscador (pack, pág. 7), `avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs` (v1.8). **Manda el documento v2.1** (`avalautoparts/docs/sdr/sdr-final.md`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.

**Cómo se lee el permiso:** `modulo.accion` es el casillero propuesto para la matriz editable (§5.2). `¬ permiso` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.

## Índice

| Id | Historia | Entrega | Permiso | Origen |
|---|---|---|---|---|
| H-BUS-01 | Entra y ve su trabajo del día | 2 | `ordenes.trabajar` | pack |
| H-BUS-02 | Le llega la consulta del vendedor | 2 | `ordenes.responder_consulta` | pack |
| H-BUS-03 | Va al vehículo y responde con foto y estado | 2 | `ordenes.responder_consulta` | pack |
| H-BUS-04 | Toma o rechaza las órdenes que le tocan | 2 | `ordenes.trabajar` | pack |
| H-BUS-05 | Confirma la pieza sugerida | 2 | `stock.confirmar_pieza` | pack |
| H-BUS-06 | Registra que la pieza no está donde dice el sistema | 2 | `stock.registrar_faltante` | pack |
| H-BUS-07 | Confirma piezas sugeridas en una tanda | 1 | `stock.confirmar_pieza` | del documento v2.1, sin paso en el pack |
| H-BUS-08 | NO crea ventas ni pedidos de desarme | 2 | `¬ ventas.crear · ¬ ordenes.crear` | negativa de permiso |
| H-BUS-09 | NO aplica el ajuste de stock de su rechazo | 2 | `¬ stock.aprobar_ajuste` | negativa de permiso |
| H-BUS-10 | Entra y abre en la consulta de stock (Entrega 1) | 1 | `stock.consultar` | del documento v2.1, sin paso en el pack |

## H-BUS-01 · Entra y ve su trabajo del día

- **Rol:** Buscador
- **Historia:** Como Buscador quiero entrar desde el celular y ver las consultas que esperan respuesta y las órdenes que me tocan para arrancar el día sin preguntar.
- **Pantalla:** C.0 · Entrar desde el celular del predio → C.5 · Mi trabajo de hoy
- **Botón / acción:** Entrar
- **Criterio de aceptación (§4 · 6.5):** La misma pantalla de trabajo del día que el desarmador, cada uno con lo que le toca. Rige desde la Entrega 2 (con las órdenes); en la Entrega 1 abre en la consulta de stock. El diseño concreto se valida usándola (§8).
- **Módulos que toca:** Identidad (lee), Ordenes, Avisos (lee)
- **Entrega:** 2
- **Permiso que exige:** `ordenes.trabajar`
- **Fuente:** pack Buscador, "abre" (propuesta) · §8 · dudas.md DH-19

## H-BUS-02 · Le llega la consulta del vendedor

- **Rol:** Buscador
- **Historia:** Como Buscador quiero recibir la consulta del vendedor para el desarme fino o el estado real para ir a ver la pieza que corresponde, esté donde esté el auto.
- **Pantalla:** C.5 · Consulta al buscador
- **Botón / acción:** Abrir consulta
- **Criterio de aceptación (§6.5):** Rejillas, teclas, estéreos, estado real; la consulta le llega al buscador que corresponde, esté donde esté el vehículo.
- **Módulos que toca:** Ordenes, Avisos
- **Entrega:** 2
- **Permiso que exige:** `ordenes.responder_consulta`
- **Fuente:** pack Buscador paso 1

## H-BUS-03 · Va al vehículo y responde con foto y estado

- **Rol:** Buscador
- **Historia:** Como Buscador quiero responder con la foto y el estado para que el vendedor pida el desarme o cierre la consulta.
- **Pantalla:** C.5 · Consulta al buscador
- **Botón / acción:** Responder (foto + estado)
- **Criterio de aceptación (§6.5):** El ida y vuelta queda como un hilo, con su tiempo de respuesta; con esa respuesta el vendedor pide el desarme o da la consulta por cerrada.
- **Módulos que toca:** Ordenes, Avisos
- **Entrega:** 2
- **Permiso que exige:** `ordenes.responder_consulta`
- **Fuente:** pack Buscador paso 2

## H-BUS-04 · Toma o rechaza las órdenes que le tocan

- **Rol:** Buscador
- **Historia:** Como Buscador quiero tomar ("la hago") o rechazar con motivo las órdenes que me tocan para que ninguna se pase de largo.
- **Pantalla:** C.5 · Mi trabajo de hoy · Rechazo con motivo
- **Botón / acción:** La hago · Rechazar (motivo obligatorio)
- **Criterio de aceptación (§6.5):** Motivo obligatorio; si hay que corregir el stock, lo aprueba un superior.
- **Módulos que toca:** Ordenes, Stock
- **Entrega:** 2
- **Permiso que exige:** `ordenes.trabajar`
- **Fuente:** pack Buscador paso 3

## H-BUS-05 · Confirma la pieza sugerida

- **Rol:** Buscador
- **Historia:** Como Buscador quiero confirmar la pieza que figuraba como sugerida cuando la veo para que el mostrador sepa que está, sin frenar mi trabajo.
- **Pantalla:** C.5 · Consulta al buscador
- **Botón / acción:** Confirmar pieza (desde la respuesta)
- **Criterio de aceptación (§6.2 · 10):** "Cada vez que se consulta una pieza, el buscador la confirma al ir a verla (solo esa pieza, sin frenar su trabajo)." Pasa de sugerida a confirmada.
- **Módulos que toca:** Stock, Ordenes
- **Entrega:** 2
- **Permiso que exige:** `stock.confirmar_pieza`
- **Fuente:** pack Buscador paso 4

## H-BUS-06 · Registra que la pieza no está donde dice el sistema

- **Rol:** Buscador
- **Historia:** Como Buscador quiero registrar desde el celular, con motivo y foto si corresponde, la pieza que no encuentro para corregir la ubicación o darla de baja.
- **Pantalla:** C.4 · Control de faltantes
- **Botón / acción:** Registrar faltante
- **Criterio de aceptación (§6.4):** Queda anotado con su motivo y quién lo cargó; supervisión lo ve y lo resuelve.
- **Módulos que toca:** Stock, Avisos
- **Entrega:** 2
- **Permiso que exige:** `stock.registrar_faltante`
- **Fuente:** pack Buscador paso 5

## H-BUS-07 · Confirma piezas sugeridas en una tanda — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Buscador
- **Historia:** Como Buscador quiero recorrer un vehículo y confirmar o descartar sus piezas sugeridas para que lo sugerido pase a confirmado en las tandas que organiza la empresa.
- **Pantalla:** C.4 · Ficha de la pieza (por vehículo) — pantalla a definir
- **Botón / acción:** Confirmar / descartar
- **Criterio de aceptación (§10):** "Y en tandas dedicadas que organizan ustedes —por ejemplo, una mañana recorriendo vehículo por vehículo—." Con el tiempo lo sugerido pasa a confirmado.
- **Módulos que toca:** Stock
- **Entrega:** 1
- **Permiso que exige:** `stock.confirmar_pieza`
- **Fuente:** §10 · §11 (Entrega 1) · dudas.md DH-12

## H-BUS-08 · NO crea ventas ni pedidos de desarme — *(negativa de permiso)*

- **Rol:** Buscador
- **Historia:** Como Buscador quiero que no me aparezcan Nueva venta ni Pedido de desarme para que la venta y la orden las genere el vendedor.
- **Pantalla:** C.6 · Nueva venta · C.5 · Pedido de desarme (URL directa)
- **Botón / acción:** —
- **Criterio de aceptación (§5.1 · 6.5):** El vendedor "consulta stock, arma la venta, pide la seña y genera las órdenes de desarme"; el buscador responde y toma o rechaza lo que le toca.
- **Módulos que toca:** Ventas, Ordenes, Identidad
- **Entrega:** 2
- **Permiso que exige:** `¬ ventas.crear · ¬ ordenes.crear`
- **Fuente:** §5.1 · pack matriz

## H-BUS-09 · NO aplica el ajuste de stock de su rechazo — *(negativa de permiso)*

- **Rol:** Buscador
- **Historia:** Como Buscador quiero que mi rechazo no corrija el stock sin aprobación para que lo apruebe un superior.
- **Pantalla:** C.5 · Rechazo con motivo
- **Botón / acción:** Rechazar con ajuste
- **Criterio de aceptación (§6.4 · 6.5):** El ajuste queda pendiente hasta que lo aprueba un superior, y queda registrado.
- **Módulos que toca:** Stock, Ordenes
- **Entrega:** 2
- **Permiso que exige:** `¬ stock.aprobar_ajuste`
- **Fuente:** pack Buscador paso 3

## H-BUS-10 · Entra y abre en la consulta de stock (Entrega 1) — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Buscador
- **Historia:** Como Buscador quiero entrar desde el celular y abrir en la consulta de stock con las piezas sugeridas a confirmar para trabajar en las tandas de confirmación mientras todavía no hay trabajo del día.
- **Pantalla:** C.0 · Entrar desde el celular del predio → C.4 · Consulta del mostrador / Ficha de la pieza (por vehículo)
- **Botón / acción:** Entrar
- **Criterio de aceptación (§4 · 8 · 10):** En la Entrega 1 el trabajo del día todavía no existe (llega con las órdenes, Entrega 2): el buscador abre en la consulta de stock, desde donde llega a las piezas sugeridas de cada vehículo. Desde la Entrega 2 abre en su trabajo del día. El diseño concreto se valida usándola (§8).
- **Módulos que toca:** Identidad (lee), Stock (lee), Avisos (lee)
- **Entrega:** 1
- **Permiso que exige:** `stock.consultar`
- **Fuente:** §8 · §10 · §11 · pack Buscador "abre" · dudas.md DH-19
