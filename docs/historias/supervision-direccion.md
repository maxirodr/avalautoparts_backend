# Historias — Supervisión y dirección

> Supervisores, mandos medios y directores, cada uno con lo de su nivel; más un perfil de solo lectura.

**Fuente de los pasos:** Supervisión y dirección (pack, pág. 11), `avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs` (v1.8). **Manda el documento v2.1** (`avalautoparts/docs/sdr/sdr-final.md`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.

**Cómo se lee el permiso:** `modulo.accion` es el casillero propuesto para la matriz editable (§5.2). `¬ permiso` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.

## Índice

| Id | Historia | Entrega | Permiso | Origen |
|---|---|---|---|---|
| H-SUP-01 | Entra y ve el panel de su nivel | 3 | `panel.ver` | pack |
| H-SUP-02 | Ve el tiempo de cada orden y el desempeño por vendedor | 3 | `panel.ver` | pack |
| H-SUP-03 | Ve cuántas consultas registradas terminaron en venta | 3 | `panel.ver` | del documento v2.1, sin paso en el pack |
| H-SUP-04 | Planifica el predio con el resumen de todos | 1 | `predio.planificar` | pack |
| H-SUP-05 | Edita el tope de vehículos de cada sector | 1 | `predio.configurar` | del documento v2.1, sin paso en el pack |
| H-SUP-06 | Ve los vehículos que llegaron "por identificar" | 1 | `predio.planificar` | pack |
| H-SUP-07 | Autoriza pasar el límite de "cliente esperando" | 2 | `ordenes.autorizar_prioridad` | pack |
| H-SUP-08 | Autoriza mandar a desarmar con el trámite sin finalizar | 2 | `tramites.autorizar_excepcion` | pack |
| H-SUP-09 | Autoriza señar con el trámite sin finalizar o fuera de política | 3 | `ventas.autorizar_senia` | pack |
| H-SUP-10 | Aprueba el ajuste de stock de un rechazo | 2 | `stock.aprobar_ajuste` | pack |
| H-SUP-11 | Autoriza compactar un vehículo con algo pendiente | 2 | `stock.autorizar_compactacion` | pack |
| H-SUP-12 | Autoriza anular un caso | 1 | `casos.autorizar_anulacion` | pack |
| H-SUP-13 | Aprueba una devolución o un cambio sobre el importe configurado | 3 | `posventa.autorizar_devolucion` | del documento v2.1, sin paso en el pack |
| H-SUP-14 | Reasigna una orden trabada | 2 | `ordenes.reasignar` | pack |
| H-SUP-15 | Recibe el aviso de una orden sin seña | 3 | `ventas.supervisar_senias` | del documento v2.1, sin paso en el pack |
| H-SUP-16 | Revisa cómo maneja las señas cada vendedor | 3 | `ventas.supervisar_senias` | del documento v2.1, sin paso en el pack |
| H-SUP-17 | Decide qué terminar de desarmar y qué compactar | 2 | `stock.compactar` | pack |
| H-SUP-18 | Revisa los reclamos de mayor valor | 3 | `posventa.revisar` | pack |
| H-SUP-19 | Controla los faltantes | 2 | `stock.resolver_faltante` | pack |
| H-SUP-20 | Modifica la lista de precios | 3 | `ventas.modificar_precios` | del documento v2.1, sin paso en el pack |
| H-SUP-21 | Ve los cierres de caja de todos | 3 | `facturacion.ver_cierres` | del documento v2.1, sin paso en el pack |
| H-SUP-22 | Marca o levanta un Caso Complicado | 1 | `casos.marcar_complicado · casos.levantar_complicado` | del documento v2.1, sin paso en el pack |
| H-SUP-23 | Decide que un 08 antieconómico vuelve al circuito de baja | 1 | `casos08.decidir_desarme` | del documento v2.1, sin paso en el pack |
| H-SUP-24 | Consulta el registro de actividad | 1 | `identidad.ver_actividad` | pack |
| H-SUP-25 | NO modifica nada con el perfil de solo lectura | 1 | `¬ *.escribir (solo lectura)` | negativa de permiso |
| H-SUP-26 | NO ve las operaciones de otras áreas como supervisor | 3 | `¬ panel.ver_todo` | negativa de permiso |
| H-SUP-27 | Crea una estantería con su capacidad | 2 | `stock.configurar_deposito` | del documento v2.1, sin paso en el pack |
| H-SUP-28 | Ve todas las órdenes en el tablero | 2 | `ordenes.ver_todas` | del documento v2.1, sin paso en el pack |

## H-SUP-01 · Entra y ve el panel de su nivel

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero abrir en el panel con los números de mi nivel para ver lo importante en la portada y entrar al detalle.
- **Pantalla:** C.0 · Entrar → C.10 · Panel de supervisión / Panel de dirección
- **Botón / acción:** Entrar
- **Criterio de aceptación (§6.10):** Pocos indicadores en la portada, escalonados por nivel: el supervisor lo de su área (trabajo del día, tiempos de desarme, más desarmados); cada mando medio su área; la dirección por sector y por mando medio, vendidas y desarmadas por día y mes, vehículos ingresados, órdenes enviadas contra desarmadas.
- **Módulos que toca:** Identidad (lee), Panel, Avisos (lee), Ordenes (lee), Ventas (lee), Stock (lee)
- **Entrega:** 3
- **Permiso que exige:** `panel.ver`
- **Fuente:** pack Supervisión paso 1

## H-SUP-02 · Ve el tiempo de cada orden y el desempeño por vendedor

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero ver cuánto tarda cada orden y el desempeño por vendedor para controlar sin pedir planillas.
- **Pantalla:** C.10 · Panel de dirección
- **Botón / acción:** Entrar al detalle · Exportar a Excel
- **Criterio de aceptación (§6.10):** Tiempo desde que se pide hasta que está lista, con promedio por sector; ventas, importe y clientes con compra por vendedor; cualquier listado se exporta a Excel.
- **Módulos que toca:** Panel, Ordenes (lee), Ventas (lee)
- **Entrega:** 3
- **Permiso que exige:** `panel.ver`
- **Fuente:** pack Supervisión paso 1

## H-SUP-03 · Ve cuántas consultas registradas terminaron en venta — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero ver cuántas de las consultas que el mostrador dejó registradas terminaron en venta para medir la conversión.
- **Pantalla:** C.10 · Panel de dirección
- **Botón / acción:** Indicador de conversión
- **Criterio de aceptación (§6.10 · 6.6):** El panel muestra cuántas terminaron en venta; el presupuesto formal con su tasa de cierre por vendedor sigue fuera.
- **Módulos que toca:** Panel, Ventas (lee)
- **Entrega:** 3
- **Permiso que exige:** `panel.ver`
- **Fuente:** §6.10 · D-286

## H-SUP-04 · Planifica el predio con el resumen de todos

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero ver cada predio con zonas y sectores y el resumen de todos juntos para planificar sin entrar predio por predio.
- **Pantalla:** C.3 · Cómo está ocupado el predio (vista computadora)
- **Botón / acción:** Abrir planificación
- **Criterio de aceptación (§6.2):** Porcentaje ocupado, lugares libres, recibidos en el día y llegados sin identificar; es una vista de zonas y sectores con números, no un plano.
- **Módulos que toca:** Predio
- **Entrega:** 1
- **Permiso que exige:** `predio.planificar`
- **Fuente:** pack Supervisión paso 1

## H-SUP-05 · Edita el tope de vehículos de cada sector — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero editar el tope de vehículos de cada zona y sector para acompañar la reorganización del predio.
- **Pantalla:** C.3 · Cómo está ocupado el predio (vista computadora)
- **Botón / acción:** Editar tope
- **Criterio de aceptación (§6.2):** El sistema arranca con un valor inicial y ustedes lo editan; zonas y sectores son editables. El valor inicial nunca bloquea la carga (de partida, lo ocupado hoy por sector según la planilla de posiciones importada). Quien organiza los movimientos y los espacios lo puede editar por ajuste puntual.
- **Módulos que toca:** Predio
- **Entrega:** 1
- **Permiso que exige:** `predio.configurar`
- **Fuente:** §6.2 · §8 · D-277 · D-305 · pack Supervisión paso 1 · dudas.md DH-07

## H-SUP-06 · Ve los vehículos que llegaron "por identificar"

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero ver señalado el vehículo que llegó sin estar cargado para controlar lo que no es habitual.
- **Pantalla:** C.0 · Avisos del sistema · C.3 · Cómo está ocupado el predio
- **Botón / acción:** Ver por identificar
- **Criterio de aceptación (§6.2):** "Como en Aval nadie retira un vehículo sin orden, es poco habitual: queda señalado también para supervisión."
- **Módulos que toca:** Predio (lee), Avisos
- **Entrega:** 1
- **Permiso que exige:** `predio.planificar`
- **Fuente:** pack Supervisión "le llega de"

## H-SUP-07 · Autoriza pasar el límite de "cliente esperando"

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero aprobar o no el pedido de pasar el límite para que la excepción quede registrada con quién la autorizó.
- **Pantalla:** C.0 · Avisos del sistema
- **Botón / acción:** Aprobar / rechazar
- **Criterio de aceptación (§6.5):** Le llega el pedido, lo aprueba o no, y queda registrado quién lo autorizó.
- **Módulos que toca:** Ordenes, Avisos
- **Entrega:** 2
- **Permiso que exige:** `ordenes.autorizar_prioridad`
- **Fuente:** pack Supervisión paso 2

## H-SUP-08 · Autoriza mandar a desarmar con el trámite sin finalizar

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero aprobar o no el desarme de una pieza pendiente de habilitación para decidir los casos que lo valen.
- **Pantalla:** C.0 · Avisos del sistema
- **Botón / acción:** Aprobar / rechazar
- **Criterio de aceptación (§6.3 · 6.5):** Pasa por la aprobación del supervisor; queda la traza.
- **Módulos que toca:** Ordenes, Tramites (lee), Avisos
- **Entrega:** 2
- **Permiso que exige:** `tramites.autorizar_excepcion`
- **Fuente:** pack Supervisión paso 2

## H-SUP-09 · Autoriza señar con el trámite sin finalizar o fuera de política

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero aprobar o no una seña fuera de política o sobre una pieza pendiente de habilitación para que la política se respete y la excepción quede registrada.
- **Pantalla:** C.6 · Seña y reserva · C.0 · Avisos del sistema
- **Botón / acción:** Aprobar / rechazar
- **Criterio de aceptación (§6.3 · 6.6):** Salirse de la política se puede con la aprobación de un superior, quedando registrado.
- **Módulos que toca:** Ventas, Tramites (lee), Avisos
- **Entrega:** 3
- **Permiso que exige:** `ventas.autorizar_senia`
- **Fuente:** pack Supervisión paso 2

## H-SUP-10 · Aprueba el ajuste de stock de un rechazo

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero aprobar o no la corrección de stock que nace de un rechazo para que el stock no cambie sin control.
- **Pantalla:** C.5 · Rechazo con motivo · C.4 · Control de faltantes
- **Botón / acción:** Aprobar ajuste
- **Criterio de aceptación (§6.4 · 6.5):** La corrección necesita la aprobación de un superior antes de aplicarse y queda registrada.
- **Módulos que toca:** Stock, Ordenes (lee), Avisos
- **Entrega:** 2
- **Permiso que exige:** `stock.aprobar_ajuste`
- **Fuente:** pack Supervisión paso 2 · paso 6

## H-SUP-11 · Autoriza compactar un vehículo con algo pendiente

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero aprobar o no marcar para compactar un vehículo con piezas puestas señadas o comprometidas, órdenes abiertas o el trámite sin finalizar para nunca compactar algo que un cliente ya pagó.
- **Pantalla:** C.4 · Compactación y chatarra · C.0 · Avisos del sistema
- **Botón / acción:** Aprobar / rechazar
- **Criterio de aceptación (§6.4):** Pide la autorización de un superior; lo ya guardado en el depósito no lo impide.
- **Módulos que toca:** Stock, Avisos
- **Entrega:** 2
- **Permiso que exige:** `stock.autorizar_compactacion`
- **Fuente:** pack Supervisión paso 2

## H-SUP-12 · Autoriza anular un caso

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero autorizar la anulación de un caso para que no se anule sin el visto bueno de quien corresponde.
- **Pantalla:** C.1 · Ficha del caso · C.0 · Avisos del sistema
- **Botón / acción:** Autorizar anulación
- **Criterio de aceptación (§6.1):** Se registra como anulado con su motivo y la autorización de quien corresponda.
- **Módulos que toca:** Casos, Avisos
- **Entrega:** 1
- **Permiso que exige:** `casos.autorizar_anulacion`
- **Fuente:** pack Supervisión "lo que pide su autorización"

## H-SUP-13 · Aprueba una devolución o un cambio sobre el importe configurado — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero aprobar la devolución o el cambio sin reclamo previo que supera el importe configurado para controlar las devoluciones grandes.
- **Pantalla:** C.8 · Reclamo con su recorrido
- **Botón / acción:** Aprobar
- **Criterio de aceptación (§6.8):** "Por encima de un importe configurable lo aprueba un superior; por debajo lo resuelve el vendedor."
- **Módulos que toca:** Posventa, Avisos
- **Entrega:** 3
- **Permiso que exige:** `posventa.autorizar_devolucion`
- **Fuente:** §6.8

## H-SUP-14 · Reasigna una orden trabada

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero pasar una orden a otra persona para que no se quede parada.
- **Pantalla:** C.5 · Tablero de órdenes
- **Botón / acción:** Reasignar
- **Criterio de aceptación (§6.5):** El supervisor ve todas las órdenes con hace cuánto está cada una y puede reasignarla.
- **Módulos que toca:** Ordenes, Avisos
- **Entrega:** 2
- **Permiso que exige:** `ordenes.reasignar`
- **Fuente:** pack Supervisión paso 3

## H-SUP-15 · Recibe el aviso de una orden sin seña — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección (mando medio)
- **Historia:** Como Supervisión y dirección (mando medio) quiero recibir el aviso cuando una orden de desarme sale sin seña para controlar que la seña ponga en marcha el desarme.
- **Pantalla:** C.0 · Avisos del sistema
- **Botón / acción:** Ver aviso (vendedor, producto, cliente)
- **Criterio de aceptación (§6.6):** Llega con el vendedor, el producto y el cliente; si el cliente tiene cuenta corriente, el aviso no se emite.
- **Módulos que toca:** Avisos, Ordenes (lee), Ventas (lee)
- **Entrega:** 3
- **Permiso que exige:** `ventas.supervisar_senias`
- **Fuente:** §6.6 · D-283

## H-SUP-16 · Revisa cómo maneja las señas cada vendedor — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero revisar las señas de cada vendedor para que la política se cumpla.
- **Pantalla:** C.10 · Panel de supervisión (a definir en la entrega)
- **Botón / acción:** Ver señas por vendedor
- **Criterio de aceptación (§6.6):** "Supervisión va a poder revisar cómo maneja las señas cada vendedor"; qué control y qué avisos necesita se define en la entrega.
- **Módulos que toca:** Ventas (lee), Panel
- **Entrega:** 3
- **Permiso que exige:** `ventas.supervisar_senias`
- **Fuente:** §6.6 · §8

## H-SUP-17 · Decide qué terminar de desarmar y qué compactar

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero ver la lista de los más desarmados y la de candidatos a compactar, con pedidas, vendidas, en depósito y faltantes para decidir con datos.
- **Pantalla:** C.10 · Panel de supervisión · C.4 · Compactación y chatarra
- **Botón / acción:** Ver más desarmados · Ver candidatos
- **Criterio de aceptación (§6.4 · 6.5):** El sistema arma solo las listas; la decisión sigue siendo de supervisores y mandos medios.
- **Módulos que toca:** Stock, Ordenes (lee), Panel (lee)
- **Entrega:** 2
- **Permiso que exige:** `stock.compactar`
- **Fuente:** pack Supervisión paso 4

## H-SUP-18 · Revisa los reclamos de mayor valor

- **Rol:** Supervisión y dirección (mando medio)
- **Historia:** Como Supervisión y dirección (mando medio) quiero revisar los reclamos de garantía de las piezas de alto valor para decidir antes de la nota de crédito.
- **Pantalla:** C.8 · Reclamo con su recorrido
- **Botón / acción:** Revisar
- **Criterio de aceptación (§6.8):** El mando medio revisa los de alto valor; desde qué valor se define en la entrega.
- **Módulos que toca:** Posventa
- **Entrega:** 3
- **Permiso que exige:** `posventa.revisar`
- **Fuente:** pack Supervisión paso 5

## H-SUP-19 · Controla los faltantes

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero ver y resolver los faltantes que registraron el buscador y el depósito para corregir la ubicación o dar de baja.
- **Pantalla:** C.4 · Control de faltantes
- **Botón / acción:** Resolver (corregir ubicación / dar de baja)
- **Criterio de aceptación (§6.4):** Se ve cada diferencia con su motivo y quién la cargó; de arranque, solo el ajuste que nace de un rechazo espera aprobación.
- **Módulos que toca:** Stock
- **Entrega:** 2
- **Permiso que exige:** `stock.resolver_faltante`
- **Fuente:** pack Supervisión paso 6

## H-SUP-20 · Modifica la lista de precios — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección (mando medio de Ventas)
- **Historia:** Como Supervisión y dirección (mando medio de Ventas) quiero cargar y modificar precios por tipo de pieza, marca, modelo, versión, año o rango, y variante para que el mismo producto valga lo mismo en todas las sucursales.
- **Pantalla:** C.6 · Lista de precios · C.0 · Avisos del sistema (pedido de precio)
- **Botón / acción:** Editar precio · Cargar precio pedido
- **Criterio de aceptación (§6.6 · 10):** Cada precio guarda la fecha de carga y el sistema avisa cuando lleva demasiado sin actualizarse; no hay aumentos parejos. Cuando un vendedor pide el precio de una pieza sin precio, le llega el pedido con modelo, versión y año, lo carga y queda para la próxima. La lista inicial entra con la herramienta de importación (Entrega 3), que la corre quien tiene además ese permiso de importar.
- **Módulos que toca:** Ventas, Avisos
- **Entrega:** 3
- **Permiso que exige:** `ventas.modificar_precios`
- **Fuente:** §6.6 · §10 (pack lo nombra en "para tener en cuenta") · dudas.md DH-14

## H-SUP-21 · Ve los cierres de caja de todos — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero ver todos los cierres de caja juntos para controlar las diferencias por cajero y por sucursal.
- **Pantalla:** Cierre de caja (§6.7, sin boceto)
- **Botón / acción:** Ver cierres
- **Criterio de aceptación (§6.7):** "El cierre es por cajero y por sucursal, y supervisión los ve todos juntos."
- **Módulos que toca:** Facturacion (lee)
- **Entrega:** 3
- **Permiso que exige:** `facturacion.ver_cierres`
- **Fuente:** §6.7

## H-SUP-22 · Marca o levanta un Caso Complicado — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección (quien tenga los permisos protegidos)
- **Historia:** Como Supervisión y dirección (quien tenga los permisos protegidos) quiero marcar un vehículo como Caso Complicado y levantar la marca cuando se resuelve para que quede bloqueado y nadie lo desarme por error.
- **Pantalla:** C.1 · Ficha del caso
- **Botón / acción:** Marcar Caso Complicado · Levantar la marca
- **Criterio de aceptación (§5.2 · 6.1 · 8):** Queda bloqueado y separado hasta que la marca se levante. Poner y levantar son dos permisos protegidos distintos con el mismo titular inicial (hoy, solo la dirección), como en su sistema actual; quién levanta se ajusta en la entrega (§8) tildando el casillero, sin programar. Se transfieren desde el panel.
- **Módulos que toca:** Casos, Ordenes (lee)
- **Entrega:** 1
- **Permiso que exige:** `casos.marcar_complicado · casos.levantar_complicado`
- **Fuente:** §5.2 · §6.1 · §8 · D-053 · dudas.md DH-16

## H-SUP-23 · Decide que un 08 antieconómico vuelve al circuito de baja — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección (con ese permiso)
- **Historia:** Como Supervisión y dirección (con ese permiso) quiero registrar la decisión de desarmar un 08 cuya compra resultó antieconómica para que siga las reglas de siempre.
- **Pantalla:** Circuito del 08 (§6.11, sin boceto)
- **Botón / acción:** Pasar a baja
- **Criterio de aceptación (§6.11):** No lleva factura de salida del vehículo (se factura por piezas) ni genera cuenta corriente al cliente; el sistema registra la decisión con su fecha y quién la tomó; el criterio es de la empresa.
- **Módulos que toca:** Casos08, Casos, Tramites
- **Entrega:** 1
- **Permiso que exige:** `casos08.decidir_desarme`
- **Fuente:** §6.11 · D-302 · minuta 15-oct (lo razonó la dirección) · dudas.md DH-05

## H-SUP-24 · Consulta el registro de actividad

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero consultar quién hizo qué y cuándo, sobre todo las excepciones para controlar sin burocracia.
- **Pantalla:** C.11 · Registro de actividad
- **Botón / acción:** Filtrar · Exportar
- **Criterio de aceptación (§5.2):** Consultable, exportable y filtrable por usuario; incluye ingresos y desde dónde.
- **Módulos que toca:** Identidad (lee)
- **Entrega:** 1
- **Permiso que exige:** `identidad.ver_actividad`
- **Fuente:** pack matriz (Usuarios y permisos: consulta) · C.11

## H-SUP-25 · NO modifica nada con el perfil de solo lectura — *(negativa de permiso)*

- **Rol:** Supervisión y dirección (perfil de solo lectura)
- **Historia:** Como Supervisión y dirección (perfil de solo lectura) quiero ver todo sin poder modificar nada para consultar sin riesgo.
- **Pantalla:** Cualquier pantalla
- **Botón / acción:** Guardar / aprobar / emitir (no visibles; la API responde prohibido)
- **Criterio de aceptación (§5.1):** "Incluye un perfil de solo lectura que ve todo y no modifica nada."
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `¬ *.escribir (solo lectura)`
- **Fuente:** §5.1

## H-SUP-26 · NO ve las operaciones de otras áreas como supervisor — *(negativa de permiso)*

- **Rol:** Supervisión y dirección (supervisor)
- **Historia:** Como Supervisión y dirección (supervisor) quiero ver solo las operaciones que ejecuto (o las de mi equipo, según se configure) para respetar la visibilidad por área.
- **Pantalla:** C.10 · Panel de supervisión · C.5 · Tablero de órdenes
- **Botón / acción:** Filtrar otra área (no disponible)
- **Criterio de aceptación (§5.2 · 6.10):** Punto de partida: el supervisor ve "solo las operaciones que ellos ejecutan"; cada mando medio lo de su área. Se ajusta desde el panel.
- **Módulos que toca:** Panel, Identidad
- **Entrega:** 3
- **Permiso que exige:** `¬ panel.ver_todo`
- **Fuente:** §5.2 · pack matriz · dudas.md DH-15

## H-SUP-27 · Crea una estantería con su capacidad — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección
- **Historia:** Como Supervisión y dirección quiero crear una estantería del depósito y cargarle su capacidad al crearla para que el depósito muestre sus lugares libres.
- **Pantalla:** C.4 · Depósito: oblea y estantería (configuración)
- **Botón / acción:** Nueva estantería · Capacidad
- **Criterio de aceptación (§6.4 · 8):** La capacidad se carga al crear la estantería; las estanterías arrancan sin tope y, sin capacidad cargada, no limitan. Quien organiza los movimientos y los espacios lo puede hacer por ajuste puntual.
- **Módulos que toca:** Stock
- **Entrega:** 2
- **Permiso que exige:** `stock.configurar_deposito`
- **Fuente:** §6.4 · §8 · D-277 · D-305 · dudas.md DH-07

## H-SUP-28 · Ve todas las órdenes en el tablero — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Supervisión y dirección (supervisor)
- **Historia:** Como Supervisión y dirección (supervisor) quiero ver en el tablero todas las órdenes, con hace cuánto está cada una para detectar las trabadas aunque no las haya ejecutado yo.
- **Pantalla:** C.5 · Tablero de órdenes
- **Botón / acción:** Ver todas
- **Criterio de aceptación (§5.2 · 6.5):** "Cada vendedor ve las suyas y el supervisor ve todas." Es un permiso distinto del de la operación diaria (lo que él ejecuta) y del panel (lo de su área): los tres se tildan por separado en el panel.
- **Módulos que toca:** Ordenes (lee)
- **Entrega:** 2
- **Permiso que exige:** `ordenes.ver_todas`
- **Fuente:** §5.2 · §6.5 · §6.10 · D-121 · dudas.md DH-15
