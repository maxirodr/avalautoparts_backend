# Matriz módulo × rol — qué hace cada rol en cada módulo

Sale de las historias de `../historias/`: una celda se marca por lo que **las historias de ese rol** hacen en ese módulo.

🔴 **Esta tabla no decide a quién se prueba.** Cada vez que se termina un módulo se prueba con los **12 usuarios**, uno por uno, en todo lo que el módulo hace (`plan-de-pruebas.md` §4.11): si uno falla, el módulo no sube. La tabla dice qué historias se corren además, y junto con el catálogo de permisos de abajo es la fuente de lo que se espera de cada uno (`puertas/esperado/<modulo>.json`).

- **T** — el rol **trabaja** en el módulo: alguna de sus historias escribe ahí (carga, mueve, confirma, aprueba).
- **V** — el rol **solo lo ve o lo consume** (lee datos del módulo en sus pantallas).
- **N** — el rol no usa el módulo, pero tiene una **historia negativa** sobre él (lo que no debe poder hacer). Un cambio en ese módulo puede abrirle algo que no debe ver.
- vacío — el rol no tiene historias en ese módulo. Se prueba igual, con los 12 usuarios: qué se espera en cada acción sale del catálogo de permisos y del documento del sistema.

| Módulo | ADM | PRE | BUS | VEN | LOG | FAC | SUP | SIS |
|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|:-:|
| **Casos** | T | T |  | V | T |  | T | V |
| **Tramites** | T | V |  | T | T | N | T |  |
| **Predio** | V | T |  |  | T |  | T | T |
| **Stock** | T | T | T | T | T | T | T | T |
| **Ordenes** |  | T | T | T | T |  | T | V |
| **Ventas** | T |  | N | T | N | T | T | T |
| **Facturacion** | T |  |  | V | V | T | V |  |
| **Posventa** |  |  |  | T | T | T | T |  |
| **Libros** | T |  |  |  | V | V |  |  |
| **Panel** |  |  |  |  |  |  | T |  |
| **Casos08** | T | V |  |  |  | T | T |  |
| **Identidad** | V | V | V | V | V | V | V | T |
| **Avisos** | T | T | T | T | T | T | T | T |
| **Importacion** |  |  |  |  |  |  |  | T |

Roles: **ADM** Administración · **PRE** Predio (receptor y desarmador) · **BUS** Buscador · **VEN** Vendedor · **LOG** Depósito y logística · **FAC** Facturación · **SUP** Supervisión y dirección · **SIS** Administrador del sistema.

## Reglas para las historias

Los 12 usuarios corren siempre, en cualquier módulo. Estas reglas dicen qué **historias** se suman.

1. 🔴 **Un cambio en `Identidad` (usuarios, roles, matriz de permisos, franjas, registro de actividad) obliga a correr las historias de los 8 roles completas** —incluidas las negativas—. Un permiso mal tildado rompe a cualquiera, y lo que el cliente más pidió es que cada rol vea solo lo suyo.
2. 🔴 **Un cambio en `Avisos` toca a los 8 roles**: todos reciben avisos dentro del sistema (§4). Se corren de cada rol las historias que listan Avisos y la de entrada ("Entra y ve…").
3. **Un permiso nuevo en cualquier módulo** (un casillero que se agrega a la matriz) cuenta como cambio en `Identidad`: regla 1.
4. **Una regla transversal de autorización** (un pedido nuevo que espera aprobación de un superior) obliga a correr el rol que la dispara **y** Supervisión y dirección.
5. **Al cierre de cada entrega**: los 12 usuarios en todos los módulos de la entrega y las historias de esa entrega de los 8 roles.
6. **Historias con ajuste puntual** (§5.2: un acceso que se le suma a una persona sin darlo a todo el rol): el runner entra con un usuario del rol **que tiene ese ajuste**; la negativa del mismo módulo se corre con un usuario del rol **sin** el ajuste. H-LOG-14 (`casos.mandar_desarmar`), H-LOG-15 (`stock.compactar`), H-LOG-16 (`stock.compactar`), H-SIS-17 (`ventas.modificar_precios`).

## Por módulo: las historias de cada rol

### Casos

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | T | H-ADM-01, H-ADM-02, H-ADM-03, H-ADM-04, H-ADM-05, H-ADM-06, H-ADM-07, H-ADM-08, H-ADM-09, H-ADM-10, H-ADM-12, H-ADM-21, H-ADM-22, H-ADM-25, H-ADM-26, H-ADM-27, H-ADM-32, H-ADM-36, H-ADM-38 |
| Predio (receptor y desarmador) | T | H-PRE-02, H-PRE-08, H-PRE-17, H-PRE-18 |
| Vendedor | V | H-VEN-07 |
| Depósito y logística | T | H-LOG-11, H-LOG-13, H-LOG-14, H-LOG-15, H-LOG-19, H-LOG-22 |
| Supervisión y dirección | T | H-SUP-12, H-SUP-22, H-SUP-23 |
| Administrador del sistema | V | H-SIS-08 |

Entregas en las que aparece: 1, 2, 3.

### Tramites

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | T | H-ADM-02, H-ADM-04, H-ADM-11, H-ADM-12, H-ADM-13, H-ADM-14, H-ADM-15, H-ADM-16, H-ADM-17, H-ADM-18, H-ADM-19, H-ADM-20, H-ADM-23 |
| Predio (receptor y desarmador) | V | H-PRE-02 |
| Vendedor | T | H-VEN-02, H-VEN-11, H-VEN-25 |
| Depósito y logística | T | H-LOG-03, H-LOG-20 |
| Facturación | N | H-FAC-16 |
| Supervisión y dirección | T | H-SUP-08, H-SUP-09, H-SUP-23 |

Entregas en las que aparece: 1, 2, 3.

### Predio

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | V | H-ADM-21 |
| Predio (receptor y desarmador) | T | H-PRE-01, H-PRE-02, H-PRE-03, H-PRE-04, H-PRE-05, H-PRE-06, H-PRE-07, H-PRE-08, H-PRE-09, H-PRE-10, H-PRE-11 |
| Depósito y logística | T | H-LOG-07, H-LOG-11, H-LOG-12, H-LOG-13, H-LOG-14, H-LOG-16, H-LOG-17 |
| Supervisión y dirección | T | H-SUP-04, H-SUP-05, H-SUP-06 |
| Administrador del sistema | T | H-SIS-15 |

Entregas en las que aparece: 1, 2.

### Stock

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | T | H-ADM-04, H-ADM-14, H-ADM-18, H-ADM-23, H-ADM-26, H-ADM-32 |
| Predio (receptor y desarmador) | T | H-PRE-05, H-PRE-06, H-PRE-11, H-PRE-13, H-PRE-14, H-PRE-16, H-PRE-18, H-PRE-19 |
| Buscador | T | H-BUS-04, H-BUS-05, H-BUS-06, H-BUS-07, H-BUS-09, H-BUS-10 |
| Vendedor | T | H-VEN-02, H-VEN-03, H-VEN-04, H-VEN-05, H-VEN-08, H-VEN-10, H-VEN-12, H-VEN-13, H-VEN-14, H-VEN-15, H-VEN-18, H-VEN-21 |
| Depósito y logística | T | H-LOG-01, H-LOG-02, H-LOG-03, H-LOG-04, H-LOG-05, H-LOG-06, H-LOG-07, H-LOG-08, H-LOG-09, H-LOG-10, H-LOG-14, H-LOG-15, H-LOG-16, H-LOG-17, H-LOG-18, H-LOG-20, H-LOG-21, H-LOG-22 |
| Facturación | T | H-FAC-08, H-FAC-10, H-FAC-14, H-FAC-17 |
| Supervisión y dirección | T | H-SUP-01, H-SUP-10, H-SUP-11, H-SUP-17, H-SUP-19, H-SUP-27 |
| Administrador del sistema | T | H-SIS-15, H-SIS-16 |

Entregas en las que aparece: 1, 2, 3.

### Ordenes

| Rol | Marca | Historias |
|---|:-:|---|
| Predio (receptor y desarmador) | T | H-PRE-11, H-PRE-12, H-PRE-13, H-PRE-14, H-PRE-15, H-PRE-16, H-PRE-17 |
| Buscador | T | H-BUS-01, H-BUS-02, H-BUS-03, H-BUS-04, H-BUS-05, H-BUS-08, H-BUS-09 |
| Vendedor | T | H-VEN-01, H-VEN-05, H-VEN-06, H-VEN-07, H-VEN-08, H-VEN-09, H-VEN-10, H-VEN-14, H-VEN-15, H-VEN-16, H-VEN-20, H-VEN-24, H-VEN-25 |
| Depósito y logística | T | H-LOG-02, H-LOG-12, H-LOG-13, H-LOG-14, H-LOG-20 |
| Supervisión y dirección | T | H-SUP-01, H-SUP-02, H-SUP-07, H-SUP-08, H-SUP-10, H-SUP-14, H-SUP-15, H-SUP-17, H-SUP-22, H-SUP-28 |
| Administrador del sistema | V | H-SIS-16 |

Entregas en las que aparece: 1, 2, 3.

### Ventas

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | T | H-ADM-33, H-ADM-38 |
| Buscador | N | H-BUS-08 |
| Vendedor | T | H-VEN-01, H-VEN-03, H-VEN-12, H-VEN-13, H-VEN-14, H-VEN-15, H-VEN-16, H-VEN-17, H-VEN-18, H-VEN-19, H-VEN-23, H-VEN-24, H-VEN-25, H-VEN-27, H-VEN-28 |
| Depósito y logística | N | H-LOG-18, H-LOG-20 |
| Facturación | T | H-FAC-01, H-FAC-02, H-FAC-06, H-FAC-12 |
| Supervisión y dirección | T | H-SUP-01, H-SUP-02, H-SUP-03, H-SUP-09, H-SUP-15, H-SUP-16, H-SUP-20 |
| Administrador del sistema | T | H-SIS-17 |

Entregas en las que aparece: 1, 2, 3.

### Facturacion

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | T | H-ADM-31, H-ADM-32, H-ADM-33, H-ADM-34, H-ADM-35, H-ADM-38 |
| Vendedor | V | H-VEN-19, H-VEN-20, H-VEN-21, H-VEN-26 |
| Depósito y logística | V | H-LOG-21 |
| Facturación | T | H-FAC-01, H-FAC-02, H-FAC-03, H-FAC-04, H-FAC-05, H-FAC-06, H-FAC-07, H-FAC-08, H-FAC-09, H-FAC-10, H-FAC-11, H-FAC-12, H-FAC-13, H-FAC-14, H-FAC-15, H-FAC-16, H-FAC-17, H-FAC-18, H-FAC-19 |
| Supervisión y dirección | V | H-SUP-21 |

Entregas en las que aparece: 1, 3.

### Posventa

| Rol | Marca | Historias |
|---|:-:|---|
| Vendedor | T | H-VEN-20, H-VEN-21 |
| Depósito y logística | T | H-LOG-21 |
| Facturación | T | H-FAC-08, H-FAC-09, H-FAC-10 |
| Supervisión y dirección | T | H-SUP-13, H-SUP-18 |

Entregas en las que aparece: 3.

### Libros

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | T | H-ADM-32, H-ADM-35 |
| Depósito y logística | V | H-LOG-08 |
| Facturación | V | H-FAC-03 |

Entregas en las que aparece: 2, 3.

### Panel

| Rol | Marca | Historias |
|---|:-:|---|
| Supervisión y dirección | T | H-SUP-01, H-SUP-02, H-SUP-03, H-SUP-16, H-SUP-17, H-SUP-26 |

Entregas en las que aparece: 2, 3.

### Casos08

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | T | H-ADM-27, H-ADM-28, H-ADM-29, H-ADM-30, H-ADM-31, H-ADM-38 |
| Predio (receptor y desarmador) | V | H-PRE-09 |
| Facturación | T | H-FAC-15 |
| Supervisión y dirección | T | H-SUP-23 |

Entregas en las que aparece: 1, 3.

### Identidad

**Regla 1: se corren las historias de los 8 roles.** Historias que lo tocan directamente:

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | V | H-ADM-01, H-ADM-36, H-ADM-37 |
| Predio (receptor y desarmador) | V | H-PRE-01, H-PRE-15, H-PRE-18 |
| Buscador | V | H-BUS-01, H-BUS-08, H-BUS-10 |
| Vendedor | V | H-VEN-01, H-VEN-23, H-VEN-26, H-VEN-28 |
| Depósito y logística | V | H-LOG-01, H-LOG-18, H-LOG-19, H-LOG-22 |
| Facturación | V | H-FAC-01, H-FAC-18, H-FAC-19 |
| Supervisión y dirección | V | H-SUP-01, H-SUP-24, H-SUP-25, H-SUP-26 |
| Administrador del sistema | T | H-SIS-01, H-SIS-02, H-SIS-03, H-SIS-04, H-SIS-05, H-SIS-06, H-SIS-07, H-SIS-08, H-SIS-09, H-SIS-10, H-SIS-11, H-SIS-12, H-SIS-13, H-SIS-14 |

Entregas en las que aparece: 1, 2, 3.

### Avisos

**Regla 2: se corren las historias de los 8 roles.** Historias que lo tocan directamente:

| Rol | Marca | Historias |
|---|:-:|---|
| Administración | T | H-ADM-01, H-ADM-05, H-ADM-10, H-ADM-15, H-ADM-16, H-ADM-18, H-ADM-19, H-ADM-20, H-ADM-21, H-ADM-22, H-ADM-25, H-ADM-28, H-ADM-30, H-ADM-31 |
| Predio (receptor y desarmador) | T | H-PRE-01, H-PRE-08, H-PRE-14 |
| Buscador | T | H-BUS-01, H-BUS-02, H-BUS-03, H-BUS-06, H-BUS-10 |
| Vendedor | T | H-VEN-01, H-VEN-06, H-VEN-07, H-VEN-10, H-VEN-11, H-VEN-27 |
| Depósito y logística | T | H-LOG-01, H-LOG-09, H-LOG-12, H-LOG-16 |
| Facturación | T | H-FAC-01, H-FAC-07 |
| Supervisión y dirección | T | H-SUP-01, H-SUP-06, H-SUP-07, H-SUP-08, H-SUP-09, H-SUP-10, H-SUP-11, H-SUP-12, H-SUP-13, H-SUP-14, H-SUP-15, H-SUP-20 |
| Administrador del sistema | T | H-SIS-01, H-SIS-06, H-SIS-09, H-SIS-10, H-SIS-13, H-SIS-14 |

Entregas en las que aparece: 1, 2, 3.

### Importacion

| Rol | Marca | Historias |
|---|:-:|---|
| Administrador del sistema | T | H-SIS-15, H-SIS-16, H-SIS-17 |

Entregas en las que aparece: 1, 2, 3.

## Catálogo de permisos propuesto (arranque de la matriz editable)

Sale de las historias **positivas**: qué rol de arranque tiene cada casillero el primer día. Es una **propuesta** (§5.2: "nosotros proponemos la primera matriz… y ustedes la corrigen"); los casilleros sin historia que lo use (por ejemplo, `stock.ver_precios` para supervisión) se completan en la configuración inicial con el cliente.

**Solo lectura** tiene todos los permisos de lectura. Un permiso de lectura que aparece después (de cualquier módulo) se le tilda solo al crearse en el catálogo, así "ve todo" vale también para lo que llega en otras entregas; si el cliente se lo saca, no se le vuelve a poner.

| Permiso | Roles de arranque | Historias |
|---|---|---|
| `avisos.configurar` | SIS | H-SIS-09 |
| `avisos.consultar` | Solo lectura | H-SUP-25 · lectura: ve preferencias de correo, a quién le llega cada aviso, plantillas, tramitadores y envíos de cada compañía, sin cambiar nada |
| `casos.anular` | ADM | H-ADM-22 |
| `casos.autorizar_anulacion` | SUP | H-SUP-12 |
| `casos.companias` | ADM | H-ADM-10 |
| `casos.crear` | ADM | H-ADM-02, H-ADM-03, H-ADM-04, H-ADM-21 |
| `casos.documentos` | ADM | H-ADM-07, H-ADM-26 |
| `casos.editar` | ADM | H-ADM-09 |
| `casos.levantar_complicado` | SUP | H-SUP-22 |
| `casos.logistica` | LOG | H-LOG-13 |
| `casos.mandar_desarmar` | SUP, LOG (ajuste puntual) | H-LOG-14, H-SUP-17 |
| `casos.marcar_complicado` | SUP | H-SUP-22 |
| `casos.pagos` | ADM | H-ADM-08, H-ADM-25 |
| `casos.trasladar` | ADM | H-ADM-05, H-ADM-06 |
| `casos.ver` | ADM | H-ADM-01 |
| `casos08.decidir_desarme` | SUP | H-SUP-23 |
| `casos08.gestionar` | ADM | H-ADM-27, H-ADM-28, H-ADM-29, H-ADM-30, H-ADM-31 |
| `facturacion.cierre_caja` | FAC | H-FAC-13 |
| `facturacion.cobrar` | FAC | H-FAC-01, H-FAC-02 |
| `facturacion.conciliar` | ADM | H-ADM-33 |
| `facturacion.cuenta_corriente` | FAC | H-FAC-11 |
| `facturacion.emitir` | FAC | H-FAC-03, H-FAC-04, H-FAC-05, H-FAC-07, H-FAC-14, H-FAC-15 |
| `facturacion.gastos` | ADM | H-ADM-34 |
| `facturacion.nota_credito` | FAC | H-FAC-10 |
| `facturacion.pendientes` | FAC | H-FAC-06 |
| `facturacion.razones_sociales` | ADM | H-ADM-35 |
| `facturacion.remito` | FAC | H-FAC-08 |
| `facturacion.ver_cierres` | SUP | H-SUP-21 |
| `facturacion.ver_otras_sucursales` | FAC | H-FAC-12 |
| `identidad.consultar` | Solo lectura | H-SUP-25 · lectura: ve usuarios, roles, la grilla, horarios, áreas, qué pide autorización, parámetros y palabras de los estados, y todos los pedidos que esperan, sin cambiar nada |
| `identidad.delegar` | SIS | H-SIS-05 |
| `identidad.franjas` | SIS | H-SIS-06 |
| `identidad.permisos_protegidos` | SIS | H-SIS-08 |
| `identidad.roles` | SIS | H-SIS-03 |
| `identidad.usuarios` | SIS | H-SIS-01, H-SIS-02, H-SIS-04 |
| `identidad.ver_actividad` | SUP, SIS | H-SUP-24, H-SIS-07 |
| `importacion.ejecutar` | SIS | H-SIS-15, H-SIS-16, H-SIS-17 |
| `libros.imprimir` | ADM | H-ADM-32 |
| `ordenes.autorizar_prioridad` | SUP | H-SUP-07 |
| `ordenes.consultar` | VEN | H-VEN-06 |
| `ordenes.crear` | VEN | H-VEN-07, H-VEN-08, H-VEN-09 |
| `ordenes.mover_vehiculo` | LOG | H-LOG-12 |
| `ordenes.reasignar` | SUP | H-SUP-14 |
| `ordenes.rechazar` | PRE, BUS | H-PRE-14, H-BUS-04 (dudas.md DH-37) |
| `ordenes.responder_consulta` | BUS | H-BUS-02, H-BUS-03 |
| `ordenes.trabajar` | PRE, BUS | H-PRE-11, H-PRE-12, H-PRE-13, H-BUS-01, H-BUS-04 |
| `ordenes.ver_propias` | VEN | H-VEN-10 |
| `ordenes.ver_todas` | SUP | H-SUP-28 |
| `panel.ver` | SUP | H-SUP-01, H-SUP-02, H-SUP-03 |
| `posventa.autorizar_devolucion` | SUP | H-SUP-13 |
| `posventa.conformidad` | LOG, FAC | H-LOG-21, H-FAC-09 |
| `posventa.reclamar` | VEN | H-VEN-20, H-VEN-21 |
| `posventa.revisar` | SUP | H-SUP-18 |
| `predio.cambiar_ubicacion` | PRE, LOG | H-PRE-04, H-LOG-11, H-LOG-17 |
| `predio.configurar` | SUP | H-SUP-05 |
| `predio.consultar` | Solo lectura | H-SUP-25 · lectura (DN-46): mira la ocupación, los vehículos, las recepciones y la configuración del predio, sin cambiar nada |
| `predio.planificar` | SUP | H-SUP-04, H-SUP-06 · también busca un vehículo y abre las recepciones del día y las por identificar (DN-47) |
| `predio.recibir` | PRE | H-PRE-01, H-PRE-02, H-PRE-05, H-PRE-06, H-PRE-07, H-PRE-08, H-PRE-09, H-PRE-10 |
| `predio.ubicar` | PRE | H-PRE-03 |
| `stock.aprobar_ajuste` | SUP | H-SUP-10 |
| `stock.autorizar_compactacion` | SUP | H-SUP-11 |
| `stock.compactar` | LOG (ajuste puntual), SUP | H-LOG-15, H-LOG-16, H-LOG-20, H-SUP-17 |
| `stock.configurar_deposito` | SUP | H-SUP-27 |
| `stock.equivalencias` | SUP | H-VEN-05, H-VEN-10 (armar la tabla de códigos de equivalencia, §6.5; verla va con `stock.consultar`) |
| `stock.confirmar_pieza` | PRE, BUS, LOG | H-PRE-19, H-BUS-05, H-BUS-07 · LOG: «el receptor y el depósito corroboran qué llegó» (sdr-final.md:176, DN-38) |
| `stock.consultar` | BUS, VEN, LOG, SUP | H-BUS-10, H-VEN-01, H-VEN-02, H-VEN-04, H-VEN-05 · LOG sin precios (H-LOG-18, sdr-final.md:231) y SUP para llegar a la ficha (sdr-final.md:717): DN-42 y DN-45 |
| `stock.consultar_todo` | Solo lectura | H-SUP-25 · lectura (DN-46): mira las piezas sugeridas y los depósitos, sin cambiar nada; desde la Entrega 2 también los remitos internos y el control de faltantes (DN-94) |
| `stock.deposito` | LOG | H-LOG-01, H-LOG-02, H-LOG-04, H-LOG-05, H-LOG-06, H-LOG-07 |
| `stock.mover` | LOG | H-LOG-08 |
| `stock.pegar_oblea` | LOG | H-LOG-03 |
| `stock.recibir_movimiento` | LOG | H-LOG-09 |
| `stock.registrar_faltante` | BUS, LOG | H-BUS-06, H-LOG-10 |
| `stock.resolver_faltante` | SUP | H-SUP-19 |
| `stock.ver_precios` | VEN | H-VEN-03 |
| `tramites.autorizar_excepcion` | SUP | H-SUP-08 |
| `tramites.catalogo` | ADM | H-ADM-23 |
| `tramites.consultar` | Solo lectura | lectura: ve la bandeja, cada trámite con sus planillas, el catálogo y el stock de obleas, sin cambiar nada |
| `tramites.seguir` | SUP, Solo lectura | H-SUP-08 · lectura: la bandeja, cada trámite con sus planillas, los reiterativos, los 08 por definir y el stock de obleas, sin las compras (DN-49) |
| `tramites.finalizar` | ADM | H-ADM-18, H-ADM-19, H-ADM-20 |
| `tramites.gestionar` | ADM | H-ADM-11, H-ADM-12, H-ADM-13, H-ADM-15 |
| `tramites.importar` | ADM | H-ADM-14 |
| `tramites.obleas` | ADM | H-ADM-16, H-ADM-17 |
| `tramites.pedir_urgente` | VEN | H-VEN-11 |
| `ventas.autorizar_senia` | SUP | H-SUP-09 |
| `ventas.crear` | VEN | H-VEN-13, H-VEN-16, H-VEN-17, H-VEN-18, H-VEN-19, H-VEN-27 |
| `ventas.modificar_precios` | SUP, SIS (ajuste puntual) | H-SUP-20, H-SIS-17 |
| `ventas.pedir_senia` | VEN | H-VEN-14, H-VEN-15 |
| `ventas.registrar_consulta` | VEN | H-VEN-12 |
| `ventas.supervisar_senias` | SUP | H-SUP-15, H-SUP-16 |
| `ventas.vehiculo_entero` | ADM | H-ADM-38 |

Permisos que **ningún** rol de arranque tiene por defecto y se prueban en negativo: ver las historias marcadas *(negativa de permiso)* en cada archivo de rol.

## Entrega 2 — compactación y pantalla de logística: qué abre cada casillero (dudas.md DH-60 a DH-63)

Verificado por `tests/Modules/Stock/Feature/CompactacionTest.php` y `tests/Modules/Ordenes/Feature/LogisticaDeVehiculosTest.php` (permitido y denegado por ruta).

| Ruta | Casilleros que la abren (uno alcanza) | De arranque |
|---|---|---|
| `GET stock/compactaciones/candidatos` · `GET stock/compactaciones/vehiculos/{caso}` | `stock.compactar`, `stock.autorizar_compactacion` | SUP |
| `POST stock/compactaciones/vehiculos/{caso}` (marcar) | `stock.compactar` | SUP (+ ajuste puntual a quien organiza los movimientos) |
| `GET stock/compactaciones` (lo marcado) | `stock.compactar`, `stock.autorizar_compactacion`, `predio.cambiar_ubicacion` | SUP, PRE, LOG |
| `POST stock/compactaciones/{uuid}/retiro` (se lo llevaron) | `predio.cambiar_ubicacion`, `stock.compactar` | PRE, LOG, SUP |
| Resolver `compactar_con_pendientes` en las autorizaciones | `stock.autorizar_compactacion` (nunca quien lo pidió) | SUP |
| `GET ordenes/logistica/vehiculos` | `casos.logistica`, `casos.mandar_desarmar`, `ordenes.ver_todas` | LOG, SUP |
| `GET ordenes/movimientos` | `ordenes.mover_vehiculo`, `ordenes.ver_todas` (sin cambios) | LOG, SUP |
| `GET ordenes/mas-desarmados` | `ordenes.ver_todas`, `casos.logistica` (sin cambios) | SUP, LOG |
| `POST ordenes/logistica/vehiculos/{caso}/desarme-interior` | `casos.mandar_desarmar` | SUP (+ ajuste puntual) |

El rol **Depósito y logística** completo (incluye a los choferes) ve la pantalla, toma los pedidos a las grúas y registra el retiro, pero **no** marca para compactar ni manda a desarmar.
