# Historias — Predio (receptor y desarmador)

> El receptor y el desarmador: dos pantallas dentro del mismo rol, desde el celular y con guantes. Se pueden separar en dos roles desde el panel (§5.1).

**Fuente de los pasos:** Predio (pack, pág. 6), `avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs` (v1.8). **Manda el documento v2.1** (`avalautoparts/docs/sdr/sdr-final.md`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.

**Cómo se lee el permiso:** `modulo.accion` es el casillero propuesto para la matriz editable (§5.2). `¬ permiso` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.

## Índice

| Id | Historia | Entrega | Permiso | Origen |
|---|---|---|---|---|
| H-PRE-01 | Entra desde el celular y abre en la recepción | 1 | `predio.recibir` | pack |
| H-PRE-02 | Identifica el vehículo que llega | 1 | `predio.recibir` | pack |
| H-PRE-03 | Le da su lugar (predio + zona + sector) | 1 | `predio.ubicar` | pack |
| H-PRE-04 | Pasa el vehículo de la ubicación provisoria a su sector | 1 | `predio.cambiar_ubicacion` | del documento v2.1, sin paso en el pack |
| H-PRE-05 | Marca solo las diferencias contra las fotos del caso | 1 | `predio.recibir` | pack |
| H-PRE-06 | Saca las fotos y da por recibido | 1 | `predio.recibir` | pack |
| H-PRE-07 | Suma fotos después de recibido | 1 | `predio.recibir` | del documento v2.1, sin paso en el pack |
| H-PRE-08 | Registra un vehículo que llegó sin cargar | 1 | `predio.recibir` | pack |
| H-PRE-09 | Recibe un 08 sin cargar piezas | 1 | `predio.recibir` | pack |
| H-PRE-10 | Carga sin señal y se envía sola | 1 | `predio.recibir` | del documento v2.1, sin paso en el pack |
| H-PRE-11 | Ve su trabajo de hoy | 2 | `ordenes.trabajar` | pack |
| H-PRE-12 | Toma la orden | 2 | `ordenes.trabajar` | pack |
| H-PRE-13 | Saca la pieza y la marca lista | 2 | `ordenes.trabajar` | pack |
| H-PRE-14 | Rechaza la orden con motivo | 2 | `ordenes.rechazar` | pack |
| H-PRE-15 | NO recibe órdenes de otro predio | 2 | `¬ ordenes.ver_todas` | negativa de permiso |
| H-PRE-16 | NO aplica el ajuste de stock sin aprobación | 2 | `¬ stock.aprobar_ajuste` | negativa de permiso |
| H-PRE-17 | NO puede tomar una orden de un Caso Complicado | 2 | `¬ ordenes.trabajar (vehículo bloqueado)` | negativa de permiso |
| H-PRE-18 | NO ve precios ni la parte económica del caso | 1 | `¬ stock.ver_precios · ¬ casos.pagos` | negativa de permiso |
| H-PRE-19 | Confirma piezas sugeridas en una tanda | 1 | `stock.confirmar_pieza` | del documento v2.1, sin paso en el pack |

## H-PRE-01 · Entra desde el celular y abre en la recepción

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero entrar desde el celular con guantes y abrir directo en la recepción para recibir el vehículo sin buscar el botón.
- **Pantalla:** C.0 · Entrar desde el celular del predio → C.3 · Recepción del vehículo
- **Botón / acción:** Entrar (botones grandes; celular recordado por turno)
- **Criterio de aceptación (§4 · C.0):** Campos y botones grandes; el receptor abre directo en la recepción.
- **Módulos que toca:** Identidad (lee), Predio, Avisos (lee)
- **Entrega:** 1
- **Permiso que exige:** `predio.recibir`
- **Fuente:** pack Predio, "abre"

## H-PRE-02 · Identifica el vehículo que llega

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero poner la patente, el chasis u otro dato y ver el RP en grande y si está apto o no apto para saber al instante qué vehículo es.
- **Pantalla:** C.3 · Recepción del vehículo
- **Botón / acción:** Buscar por patente / chasis
- **Criterio de aceptación (§6.2):** Ve el resumen del caso y el RP, y el sistema le dice con claridad si está apto o no apto. El no apto se recibe y se ubica igual, con su motivo.
- **Módulos que toca:** Predio, Casos (lee), Tramites (lee)
- **Entrega:** 1
- **Permiso que exige:** `predio.recibir`
- **Fuente:** pack Predio receptor paso 1

## H-PRE-03 · Le da su lugar (predio + zona + sector)

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero asignar predio, zona y sector viendo los lugares libres para que el vehículo quede ubicado desde el primer momento.
- **Pantalla:** C.3 · Recepción del vehículo · Cómo está ocupado el predio (vista celular)
- **Botón / acción:** Elegir sector
- **Criterio de aceptación (§6.2):** Ve los lugares libres de cada sector; cuando un sector está lleno no deja elegirlo. Puede dejarlo antes en una ubicación provisoria.
- **Módulos que toca:** Predio
- **Entrega:** 1
- **Permiso que exige:** `predio.ubicar`
- **Fuente:** pack Predio receptor paso 2

## H-PRE-04 · Pasa el vehículo de la ubicación provisoria a su sector — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero cambiar la ubicación de un vehículo ya recibido para llevarlo de donde se descargó a su sector.
- **Pantalla:** C.3 · Cómo está ocupado el predio (vista celular)
- **Botón / acción:** Cambiar ubicación
- **Criterio de aceptación (§6.2):** "Cambiar la ubicación de un vehículo ya recibido lo puede hacer quien tenga ese permiso"; el sector lleno no se puede elegir.
- **Módulos que toca:** Predio
- **Entrega:** 1
- **Permiso que exige:** `predio.cambiar_ubicacion`
- **Fuente:** §5.1 · §6.2

## H-PRE-05 · Marca solo las diferencias contra las fotos del caso

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero comparar con las fotos del caso y marcar solo lo que falta o se rompió desde entonces para no tildar pieza por pieza y no pasar de cinco minutos.
- **Pantalla:** C.3 · Recepción del vehículo
- **Botón / acción:** Marcar falta / roto
- **Criterio de aceptación (§6.2):** La pantalla da por presentes las piezas del vehículo; lo ya roto no se marca, un golpe en el traslado sí; sin fotos marca todo lo roto; lo no visto queda como pieza sugerida.
- **Módulos que toca:** Predio, Stock
- **Entrega:** 1
- **Permiso que exige:** `predio.recibir`
- **Fuente:** pack Predio receptor paso 3

## H-PRE-06 · Saca las fotos y da por recibido

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero sacar las fotos, dejar un comentario y tocar "recibido" para que el mostrador ya vea las piezas de ese auto.
- **Pantalla:** C.3 · Fotos y cierre
- **Botón / acción:** Dar por recibido
- **Criterio de aceptación (§6.2):** Al darlo por recibido las piezas quedan cargadas en el stock asociadas al vehículo y su ubicación; el mostrador ve qué está confirmado y qué es sugerido.
- **Módulos que toca:** Predio, Stock
- **Entrega:** 1
- **Permiso que exige:** `predio.recibir`
- **Fuente:** pack Predio receptor paso 4

## H-PRE-07 · Suma fotos después de recibido — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero agregar fotos a un vehículo ya recibido para registrar una observación o una foto que faltó.
- **Pantalla:** C.3 · Fotos y cierre
- **Botón / acción:** Agregar foto
- **Criterio de aceptación (§6.2):** "Las fotos se pueden seguir sumando después de recibido, por una observación o porque faltó alguna."
- **Módulos que toca:** Predio
- **Entrega:** 1
- **Permiso que exige:** `predio.recibir`
- **Fuente:** §6.2

## H-PRE-08 · Registra un vehículo que llegó sin cargar

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero registrar igual el vehículo con foto, dominio, ubicación y comentario para que ningún vehículo entre al predio sin quedar registrado.
- **Pantalla:** C.3 · Recepción del vehículo
- **Botón / acción:** Registrar "por identificar"
- **Criterio de aceptación (§6.2):** Queda como "por identificar", con aviso a administración para completarlo, y señalado también para supervisión.
- **Módulos que toca:** Predio, Casos, Avisos
- **Entrega:** 1
- **Permiso que exige:** `predio.recibir`
- **Fuente:** pack Predio receptor, nota

## H-PRE-09 · Recibe un 08 sin cargar piezas

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero registrar la llegada, la ubicación y las fotos de un 08 para no cargar piezas de un vehículo que se vende entero.
- **Pantalla:** C.3 · Recepción del vehículo · Fotos y cierre
- **Botón / acción:** Dar por recibido (08)
- **Criterio de aceptación (§6.2):** "Los 08 se reciben sin cargar piezas": el sistema no propone ni carga nada al stock.
- **Módulos que toca:** Predio, Casos08 (lee)
- **Entrega:** 1
- **Permiso que exige:** `predio.recibir`
- **Fuente:** pack Predio "para tener en cuenta"

## H-PRE-10 · Carga sin señal y se envía sola — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero que lo que cargo sin señal quede guardado en el celular para no perder la recepción cuando la conexión va y viene.
- **Pantalla:** C.3 · Recepción del vehículo
- **Botón / acción:** (automático) envío al volver la señal
- **Criterio de aceptación (§4):** Lo que se carga queda guardado en el celular y se envía solo cuando vuelve la señal; mientras está pendiente, la pantalla lo muestra como no enviado.
- **Módulos que toca:** Predio
- **Entrega:** 1
- **Permiso que exige:** `predio.recibir`
- **Fuente:** §4

## H-PRE-11 · Ve su trabajo de hoy

- **Rol:** Predio (desarmador)
- **Historia:** Como Predio (desarmador) quiero abrir directo en mi lista del día con cada orden, su RP, dónde está el auto, la prioridad y la condición de entrega para saber qué sacar sin caminar el predio.
- **Pantalla:** C.5 · Mi trabajo de hoy
- **Botón / acción:** Abrir la lista
- **Criterio de aceptación (§6.5):** Cada orden con su RP, su ubicación, su prioridad y la condición de entrega (p. ej. el capot sin la traba); es la misma pantalla que la del buscador, cada uno con lo suyo.
- **Módulos que toca:** Ordenes, Predio (lee), Stock (lee)
- **Entrega:** 2
- **Permiso que exige:** `ordenes.trabajar`
- **Fuente:** pack Predio desarmador paso 1

## H-PRE-12 · Toma la orden

- **Rol:** Predio (desarmador)
- **Historia:** Como Predio (desarmador) quiero tomar la orden ("la hago") para que pase a "en desarme" y quede a mi nombre.
- **Pantalla:** C.5 · Mi trabajo de hoy
- **Botón / acción:** La hago
- **Criterio de aceptación (§6.5):** Pedida → en desarme. Sin aprobaciones en el medio, salvo que la pieza tenga el trámite sin finalizar. Si tiene seña, la ve marcada como señada.
- **Módulos que toca:** Ordenes
- **Entrega:** 2
- **Permiso que exige:** `ordenes.trabajar`
- **Fuente:** pack Predio desarmador paso 2

## H-PRE-13 · Saca la pieza y la marca lista

- **Rol:** Predio (desarmador)
- **Historia:** Como Predio (desarmador) quiero marcar la orden como lista para que quede registrado qué pieza salió de qué vehículo.
- **Pantalla:** C.5 · Mi trabajo de hoy
- **Botón / acción:** Lista
- **Criterio de aceptación (§6.5 · 6.4):** Queda registrado qué pieza salió de qué vehículo (RP, modelo y vendedor). La pieza sale sin oblea pegada y viaja al depósito con el remito de la camioneta.
- **Módulos que toca:** Ordenes, Stock
- **Entrega:** 2
- **Permiso que exige:** `ordenes.trabajar`
- **Fuente:** pack Predio desarmador paso 3

## H-PRE-14 · Rechaza la orden con motivo

- **Rol:** Predio (desarmador)
- **Historia:** Como Predio (desarmador) quiero rechazar la orden con su motivo para que el vendedor sepa por qué no sale la pieza.
- **Pantalla:** C.5 · Rechazo con motivo
- **Botón / acción:** Rechazar (motivo obligatorio)
- **Criterio de aceptación (§6.5):** El motivo es obligatorio; sin motivo no se puede rechazar. Si hay que corregir el stock, la corrección queda pendiente de la aprobación de un superior.
- **Módulos que toca:** Ordenes, Stock, Avisos
- **Entrega:** 2
- **Permiso que exige:** `ordenes.rechazar`
- **Fuente:** pack Predio desarmador paso 4

## H-PRE-15 · NO recibe órdenes de otro predio — *(negativa de permiso)*

- **Rol:** Predio (desarmador)
- **Historia:** Como Predio (desarmador) quiero ver solo las órdenes de mi ubicación y mi área para no recibir trabajo de un predio donde no estoy.
- **Pantalla:** C.5 · Mi trabajo de hoy
- **Botón / acción:** Abrir la lista (con órdenes sembradas en otro predio)
- **Criterio de aceptación (§6.5):** "Las órdenes se reparten por ubicación y por área: no se le manda una orden a quien está trabajando en otro predio." La orden de otro predio no aparece ni se puede tomar por URL.
- **Módulos que toca:** Ordenes, Identidad
- **Entrega:** 2
- **Permiso que exige:** `¬ ordenes.ver_todas`
- **Fuente:** pack Predio "para tener en cuenta" · §6.5

## H-PRE-16 · NO aplica el ajuste de stock sin aprobación — *(negativa de permiso)*

- **Rol:** Predio (desarmador)
- **Historia:** Como Predio (desarmador) quiero que mi rechazo no corrija el stock por sí solo para que el ajuste lo apruebe un superior.
- **Pantalla:** C.5 · Rechazo con motivo
- **Botón / acción:** Rechazar con ajuste de stock
- **Criterio de aceptación (§6.4 · 6.5):** El ajuste queda pendiente; el stock no cambia hasta que un superior lo aprueba, y queda registrado.
- **Módulos que toca:** Stock, Ordenes
- **Entrega:** 2
- **Permiso que exige:** `¬ stock.aprobar_ajuste`
- **Fuente:** pack Predio "para tener en cuenta"

## H-PRE-17 · NO puede tomar una orden de un Caso Complicado — *(negativa de permiso)*

- **Rol:** Predio (desarmador)
- **Historia:** Como Predio (desarmador) quiero que un vehículo marcado como Caso Complicado no me llegue para desarmar para no desarmarlo por error.
- **Pantalla:** C.5 · Mi trabajo de hoy
- **Botón / acción:** La hago (sobre vehículo bloqueado)
- **Criterio de aceptación (§6.1):** "Un vehículo marcado como Caso Complicado queda bloqueado y separado, para que nadie lo desarme por error, hasta que la marca se levante."
- **Módulos que toca:** Ordenes, Casos (lee)
- **Entrega:** 2
- **Permiso que exige:** `¬ ordenes.trabajar (vehículo bloqueado)`
- **Fuente:** §6.1

## H-PRE-18 · NO ve precios ni la parte económica del caso — *(negativa de permiso)*

- **Rol:** Predio
- **Historia:** Como Predio quiero no ver precios ni pagos del vehículo para trabajar solo con lo que necesito.
- **Pantalla:** C.5 · Mi trabajo de hoy · C.1 · Pagos y gastos (URL directa)
- **Botón / acción:** —
- **Criterio de aceptación (§6.4 · 5.2):** "Ver los precios es un permiso: a quien no lo tenga no le aparecen"; la parte económica del caso la ve solo Compras.
- **Módulos que toca:** Stock, Casos, Identidad
- **Entrega:** 1
- **Permiso que exige:** `¬ stock.ver_precios · ¬ casos.pagos`
- **Fuente:** §6.4 · pack matriz

## H-PRE-19 · Confirma piezas sugeridas en una tanda — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Predio (receptor)
- **Historia:** Como Predio (receptor) quiero recorrer un vehículo y confirmar o descartar las piezas que figuran como sugeridas para que lo sugerido pase a confirmado en las tandas que organiza la empresa.
- **Pantalla:** C.4 · Ficha de la pieza (por vehículo) — pantalla a definir
- **Botón / acción:** Confirmar / descartar
- **Criterio de aceptación (§6.2 · 10):** "En tandas dedicadas que organizan ustedes —por ejemplo, una mañana recorriendo vehículo por vehículo—"; el receptor ya confirma o descarta a simple vista al recibir. Desde la Entrega 1, porque el stock del predio se carga ahí. Cada confirmación queda con quién y cuándo.
- **Módulos que toca:** Stock
- **Entrega:** 1
- **Permiso que exige:** `stock.confirmar_pieza`
- **Fuente:** §6.2 · §10 · §11 (Entrega 1) · dudas.md DH-12
