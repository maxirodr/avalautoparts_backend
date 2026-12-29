# Backlog — Aval Autopartes · Etapa 1

- **Estado:** propuesto, pendiente de Juani (Sprint 0, 18-dic-2026).
- **Rol que lo firma:** Product Owner.
- **Contrato:** documento del sistema v2.1 — `C:\NexoSmart\Projects\avalautoparts\docs\sdr\sdr-final.md`. Las citas "§x" son de ese documento. La columna "fuente" puede nombrar decisiones (`D-xxx`) de `C:\NexoSmart\Projects\avalautoparts\docs\sdr\decisiones.md`; **los títulos nunca**.
- **Plazos:** 3, 6 y 9 semanas **desde la conformidad**, que **todavía no llegó**. El número de semanas de cada entrega se confirma al firmar, junto con la propuesta de trabajo (§11, D-303).

---

## 0. Reglas del backlog

### Regla de oro

1. **No se agrega, no se quita y no se cambia funcionalidad respecto del documento.** Cada ítem cita su sección. Si un criterio no se puede derivar del texto, no se inventa: va a `docs/dudas.md` con su fuente y una propuesta.
2. **§9 queda afuera, siempre**: WhatsApp en cualquier forma, app de tiendas, catálogo online, conexión directa con los sistemas del ente y con los de patentes, el circuito comercial de compras, contabilidad y retenciones, acceso de terceros de logística y GPS, RRHH, acceso de consulta de la compañía de seguros, remito de traslado electrónico, impresión del F04D sobre el preimpreso, presupuestos formales con tasa de cierre, planes de pago en cuotas.
3. **§8 se define durante el desarrollo**: son definiciones de *cómo funciona* lo que ya está incluido. **No bloquean** ningún ítem: se construye con un valor inicial configurable o la opción más cercana a cómo trabajan hoy, y se acuerda con el cliente **en la entrega** que lo trae. Cada ítem lista las que le aplican.
4. 🔴 **No se construye nada que reutilice obleas**: una oblea queda atada a su pieza de por vida (D-304). De D-309 entra **solo la parte trazable**: la lista de piezas con documentación pendientes de facturar y en qué comprobante se facturó cada una.
5. 🔴 **No se construye nada que falsee un dato del ente o de ARCA.** Si aparece un pedido así, se escala a Juani antes de tocar código.
6. Vocabulario del cliente en todo título: RP, oblea, semáforo, seña, batea, corte, pieza sugerida / confirmada, predio / depósito de autopartes / sucursal, con / sin documentación, comprobante interno de respaldo. Nunca "en negro" ni "Ruta 3".
7. **Los bocetos del Anexo C son ilustrativos**: donde el texto y el boceto discrepan, manda el texto. El circuito de los 08 y el bloque administrativo no tienen boceto: se diseñan y validan en la entrega que los lleva.

### Definition of Ready (resumen del prompt de desarrollo §2)

Un ítem entra a construcción cuando: tiene sección y pantalla · criterios de aceptación verificables · reglas del Analista escritas (`docs/especificacion/<modulo>.md`) · casos de QA definidos · **roles que lo tocan** identificados (pack por rol / `docs/historias/`) · ninguna duda abierta que lo bloquee (las de §8 **no** bloquean).

### Definition of Done (resumen)

Revisión del Tech Lead aprobada · tests de feature y E2E en verde contra la base de tests (nunca la de desarrollo) · lint y tipos limpios · matriz de trazabilidad actualizada · pantalla verificada contra su sección y su boceto, en computadora y celular si aplica · revisión de seguridad si toca permisos o datos · documentación al día · **un humano puede probarlo de punta a punta** · y, para subir a staging, la **puerta de los 12 usuarios**: uno por uno, en todo lo que hace el módulo (`docs/qa/plan-de-pruebas.md` §4.11).

### Cómo leer cada ítem

- **Id** `E<entrega>-<MÓDULO>-NN`. Módulos: `IDE` Identidad · `AVI` Avisos · `CAS` Casos · `C08` Casos08 · `TRA` Tramites · `PRE` Predio · `STK` Stock · `ORD` Ordenes · `VEN` Ventas · `FAC` Facturacion · `POS` Posventa · `LIB` Libros · `PAN` Panel · `IMP` Importacion.
- **Roles** (los 8 de arranque, §5.1): `Adm` Administración · `Pre` Predio (receptor / desarmador) · `Bus` Buscador · `Ven` Vendedor · `Log` Depósito y logística · `Fac` Facturación · `Sup` Supervisión y dirección (incluye solo lectura) · `Sis` Administrador. ● trabaja ahí · ○ consulta.
- **Tamaño** en días-línea (un día de una línea de trabajo completa: backend + frontend + tests + verificación): **S** ≈ 0,5 · **M** ≈ 1 · **L** ≈ 2 · **XL** ≈ 4. Es una estimación relativa: se recalibra con la velocidad real de los primeros diez ítems.
- **Historias:** en cada ítem, el paso del pack por rol que lo respalda (`pack <rol>·<paso>`, de `generar.mjs` → `PAGINAS`); los ids `H-<ROL>-NN` de `docs/historias/` están en la sección 8 de este backlog (ítem → historias), que es la que usa la puerta de staging.

---

## 1. Mapa por entrega

| Entrega | Qué recibe el cliente (§11) | Ítems | Esfuerzo estimado |
|---|---|---|---|
| **1 · El vehículo y el stock** (3 semanas) | Caso completo con RP, ficha, documentos, traslados y bateas, pagos y facturas del proveedor, órdenes de pago, gastos del vehículo, avisos al tramitador; 04C y 04CAM; arranque de los 08; trámite de baja con los dos circuitos, planilla del ente, bandejas y semáforo, 365 días, reiterativo, ingeniero, stock de obleas; recepción desde el celular; stock con ubicación y consulta del mostrador; ocupación del predio; usuarios, permisos, actividad, horarios; avisos; carga inicial + importador diario de ventas del sistema viejo | **74** | ≈ 90 días-línea |
| **2 · El trabajo del día** (6 semanas) | Consultas y órdenes de desarme; depósito con estanterías; movimiento con remito interno automático; aviso de stock existente con equivalencias; faltantes; compactación; vehículo partido; lista de trabajo del día; pantalla de logística completa; planilla del buscador | **23** | ≈ 26,5 días-línea |
| **3 · La venta y el cierre** (9 semanas, final) | Ventas, señas y precios; facturación con ARCA; remito de entrega y facturación parcial; cuenta corriente; garantías; chatarra; tres libros; panel; bloque administrativo (caja, conciliaciones, gastos, razones sociales, venta de vehículos enteros); cierre de los 08; carga de clientes, cuenta corriente, precios y garantías vigentes | **56** | ≈ 62,5 días-línea |
| **Total** | | **153** | ≈ 179 días-línea |

⚠️ La Entrega 1 es la más cargada en **cantidad** y la 3 en **riesgo** (ARCA). Ver §4 y §5 de este backlog para el plan, las estimaciones contra plazo y los recortes propuestos.

---

## 2. Entrega 1 — El vehículo y el stock (al detalle)

**Criterio de aceptación de la entrega (§11, textual):** *"Cargan diez vehículos suyos de punta a punta en el entorno de prueba: se les asigna el RP, se suben sus documentos, se sube el PDF de una planilla ya tramitada y las piezas quedan cargadas solas, el receptor los ubica desde el celular, y desde el mostrador se encuentra cualquiera de esas piezas con su estado y su ubicación. Y el stock acordado para el arranque ya está cargado, para que la consulta del mostrador conteste de verdad desde el primer día."*

### 2.1 Identidad — usuarios, permisos, actividad, horarios (§4, §5)

#### E1-IDE-01 · Entrar al sistema, elegir la sucursal y recuperar la contraseña
- **Fuente:** §4, §5.2 · C.0 *Entrar* · *Entrar desde el celular del predio* · *Mi cuenta y cerrar sesión*
- **Roles:** todos ●
- **Criterios:**
  1. Dado un usuario activo, cuando entra con usuario, contraseña y sucursal, entonces ve solo lo que su rol le habilita; la sucursal se cambia después **sin volver a entrar**.
  2. Dado un usuario que olvidó la contraseña, cuando la pide, entonces la recupera **solo por correo** (§4), sin intervención de nadie.
  3. En el celular el acceso tiene campos y botones grandes y **queda recordado por turno** (C.0).
  4. Lo que quedó a medio cargar al cerrar sesión aparece como borrador al volver a entrar (C.0, ver E1-IDE-09).
- **Depende de:** —
- **§8:** cuántos celulares y usuarios por turno y por predio.
- **Tamaño:** M · **Historias:** pack sis·1

#### E1-IDE-02 · Alta de personas con uno o más roles, y ajustes a una persona puntual
- **Fuente:** §5.1, §5.2 · C.11 *Usuarios*
- **Roles:** Sis ●, Sup ○
- **Criterios:**
  1. Una persona puede tener **más de un rol**; se cambian **con un clic**.
  2. **Los permisos se suman**: lo que un rol no permite y el otro sí, queda permitido (test con dos roles que se contradicen).
  3. Se puede **sumar o quitar un acceso concreto a una persona** sin crear un rol nuevo.
  4. Cada persona tiene un correo asociado (requisito de la recuperación y del aviso opcional).
  5. Los usuarios **no se migran**: se dan de alta con el cliente en el panel nuevo (§10).
- **Depende de:** E1-IDE-03
- **§8:** —
- **Tamaño:** M · **Historias:** pack sis·1

#### E1-IDE-03 · Panel de permisos: roles que crea el cliente y la matriz editable
- **Fuente:** §5.1, §5.2 · C.11 *Panel de permisos* · D-031, pack `MATRIZ`
- **Roles:** Sis ●
- **Criterios:**
  1. El sistema arranca con los **ocho roles** de §5.1 y el perfil de **solo lectura** (ve todo, no modifica nada); el **colaborador externo con permisos recortados** existe pero **no se activa** hasta que lo pidan.
  2. El administrador **crea, divide o combina roles** y tilda qué módulos ve cada uno y qué puede hacer; cambiar un permiso es marcar o desmarcar un casillero, sin programador.
  3. Algunos roles pueden quedar **fijos** (no se borran por error).
  4. **"Caso Complicado"** es un **permiso protegido**, transferible desde el panel (§5.2).
  5. **Ver precios es un permiso**: a quien no lo tiene, el precio no le aparece en ninguna pantalla (§6.4) — test de respuesta de la API sin el campo, no solo de UI.
  6. Ningún rol está escrito en el código: toda autorización se lee de la matriz (test de IDOR y de permisos permitidos/denegados por endpoint).
  7. La configuración inicial es **la propuesta del pack por rol**, cargada como semilla editable; la visibilidad entre áreas es parte de esa configuración, no algo fijo.
  8. **El ajuste personal se aplica último**: "quitar" a una persona un acceso que su rol le da **gana sobre el rol** (§5.2, "sumar o quitar un acceso concreto a una persona sin tener que crear un rol nuevo").
- **Depende de:** —
- **§8:** configuración inicial del panel de permisos (qué ve cada rol el primer día); quién pone y quién levanta la marca de Caso Complicado.
- **Tamaño:** L · **Historias:** pack sis·2

#### E1-IDE-04 · Administradores por área
- **Fuente:** §5.2 · C.11 *Usuarios*
- **Roles:** Sis ●
- **Criterios:**
  1. El **administrador general** nombra administradores por área.
  2. Un administrador de área da de alta a su gente y ajusta sus permisos **solo dentro de su área** (test: no puede tocar un usuario de otra área ni otorgar un permiso que él no administra).
- **Depende de:** E1-IDE-02, E1-IDE-03
- **§8:** —
- **Tamaño:** S · **Historias:** pack sis·3

#### E1-IDE-05 · Registro de actividad
- **Fuente:** §5.2, §6.5 ("las excepciones siempre dejan huella") · C.11 *Registro de actividad*
- **Roles:** Sis ●, Sup ○
- **Criterios:**
  1. Queda registrado **quién hizo cada cosa y cuándo**, incluidos **los ingresos al sistema y desde dónde**.
  2. Es **consultable, exportable** a Excel y **se filtra por usuario**.
  3. Toda excepción autorizada (E1-IDE-08) aparece con quién la pidió y quién la autorizó.
  4. El registro no guarda contraseñas ni datos sensibles en claro.
- **Depende de:** E1-IDE-01
- **§8:** —
- **Tamaño:** M · **Historias:** pack sis·5

#### E1-IDE-06 · Horario de acceso por perfil
- **Fuente:** §5.2 · C.11 *Panel de permisos*
- **Roles:** Sis ●, Sup ○ (recibe el aviso)
- **Criterios:**
  1. Por perfil se define **cualquier horario o una franja**.
  2. Fuera de la franja **no deja entrar** y **avisa el intento** a quienes el cliente elija.
  3. **Solo se avisa cuando se rompe una restricción**; todo lo demás queda en el registro de actividad.
  4. Con varios roles, la franja efectiva es **la unión** de las franjas de sus roles: si alguno lo deja entrar a esa hora, entra (§5.2, "los permisos se suman… los roles no se pisan entre sí").
- **Depende de:** E1-IDE-03, E1-AVI-01
- **§8:** las franjas de cada perfil y a quién se avisa.
- **Tamaño:** M · **Historias:** pack sis·4

#### E1-IDE-07 · El inicio de cada rol
- **Fuente:** §4, C.0 *El inicio de cada rol*
- **Roles:** todos ●
- **Criterios:**
  1. El inicio muestra los números que le importan a esa persona y sus accesos frecuentes, según sus permisos.
  2. El receptor abre directo en la recepción; la dirección en el panel (en la E1, en la ocupación del predio y la bandeja de casos hasta que exista el panel).
  3. Los accesos a módulos que llegan en entregas posteriores no aparecen (no hay botones muertos).
  4. Valor inicial del resto (§8, la propuesta del pack): Buscador → su trabajo del día; Depósito y logística → lo que hay que recibir, ubicar y mover; Facturación → las ventas que llegaron para cobrar; Administrador del sistema → usuarios y permisos. **En la E1 el Buscador todavía no tiene trabajo del día (E2): abre en la consulta de stock / piezas sugeridas para las tandas.**
- **Depende de:** E1-IDE-03
- **§8:** diseño concreto de cada pantalla.
- **Tamaño:** S · **Historias:** —

#### E1-IDE-08 · Autorización de un superior (mecanismo común)
- **Fuente:** §6.5 ("las excepciones siempre dejan huella"), §6.1 (anulación), §6.4 · C.0 *Avisos del sistema*
- **Roles:** Sup ●, cualquiera que pida ●
- **Criterios:**
  1. Una acción marcada como "requiere autorización" queda **pendiente** hasta que un superior con permiso la aprueba o la rechaza; recién ahí se aplica.
  2. Queda la traza: quién pidió, qué, cuándo, quién resolvió y cómo.
  3. Qué acciones requieren autorización se configura, **cuidando que al supervisor no le lleguen más avisos de los que puede atender** (§6.4).
  4. En la E1 lo usan: anular un caso (E1-CAS-14). El resto de los casos (prioridad, seña, trámite sin finalizar, ajuste por rechazo, compactación) se enchufan en la E2 y la E3 sin tocar el mecanismo.
- **Depende de:** E1-IDE-03, E1-AVI-01
- **§8:** —
- **Tamaño:** M · **Historias:** pack sup·2

#### E1-IDE-09 · Parámetros configurables, palabras de los estados y guardado automático
- **Fuente:** §4 (cargas largas se guardan solas), §6.3 (palabras del semáforo), §8 · prompt §3 (sin números mágicos)
- **Roles:** Sis ●
- **Criterios:**
  1. Todo valor que el documento llama configurable vive en configuración editable, con su valor inicial: días hábiles del reiterativo (5), plazo de 365 días, tope de zona y sector, plazo de espera de los 08, días de cada aviso, etc.
  2. **La etiqueta que ve el cliente de cada estado** (caso, trámite, pieza) es editable y distinta del estado interno; si el cliente prefiere, se quedan los colores de hoy (§6.3).
  3. **Las cargas largas se guardan solas** (alta del caso en la E1; venta y consulta en la E3): si se corta la luz o la conexión, al volver se retoma desde lo último guardado.
- **Depende de:** —
- **§8:** palabras exactas de cada estado del trámite y de la pieza.
- **Tamaño:** M · **Historias:** —

### 2.2 Avisos (§4, transversal)

#### E1-AVI-01 · Avisos dentro del sistema
- **Fuente:** §4 · C.0 *Avisos del sistema*
- **Roles:** todos ●
- **Criterios:**
  1. Cada aviso queda **contra la persona que tiene que enterarse**, con estado leído / no leído y acceso directo a lo que lo originó.
  2. Ningún aviso sale por WhatsApp (§9).
  3. Idempotencia: un doble clic o un reintento no duplica un aviso.
- **Depende de:** E1-IDE-01
- **§8:** —
- **Tamaño:** M · **Historias:** —

#### E1-AVI-02 · Aviso también por correo, configurable por usuario
- **Fuente:** §4
- **Roles:** todos ●, Sis ●
- **Criterios:**
  1. Cada usuario puede optar por recibir sus avisos **también por correo**.
  2. Arranca **activado para las dos personas que nombra §4** y desactivado para el resto.
  3. El correo sale por cola (nunca bloquea la operación).
- **Depende de:** E1-AVI-01
- **§8:** —
- **Tamaño:** S · **Historias:** —

#### E1-AVI-03 · Correos a destinatarios externos, configurables por compañía
- **Fuente:** §6.1 (aviso al tramitador "con el mismo detalle que un permiso"), §6.9 (reclamo de facturas) · D-128
- **Roles:** Adm ●
- **Criterios:**
  1. Por compañía se configura **a quiénes les llega cada aviso y cuáles**: una quiere tres destinatarios y otra dos, unas todos los avisos y otras solo algunos.
  2. Cada envío queda registrado: **qué se avisó, a quién y cuándo**.
  3. Los textos salen **ya armados**: son **los mensajes preseteados del tracking del sistema actual** (una grilla con un texto por movimiento), que **se migran** (E1-IMP-02); el administrador los edita desde el sistema, con el mismo criterio que las palabras de los estados.
- **Depende de:** E1-CAS-01
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm·(pasa) "tramitador"

### 2.3 Casos — el caso del vehículo (§6.1, D-303: 04C, 04CAM y compras van en la E1)

#### E1-CAS-01 · Compañías (con tramitadores y correos) y transportes y grúas
- **Fuente:** §6.1 último punto, §6.1 (04C: costo por compañía) · D-128, D-290
- **Roles:** Adm ●
- **Criterios:**
  1. Compañías y transportes/grúas son **listas que se administran desde el sistema**: en el caso se eligen de la lista, no se escriben a mano.
  2. La compañía guarda sus tramitadores con sus correos y la configuración de avisos (E1-AVI-03).
  3. La compañía guarda si en el **04C** el vehículo **llega sin costo o con costo** (§6.1).
- **Depende de:** —
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm·1

#### E1-CAS-02 · Alta del caso con su RP y la ficha del vehículo
- **Fuente:** §6.1 · C.1 *Alta del caso y RP* · *Ficha del caso*
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. Dado un alta, el sistema **propone el siguiente RP y lo deja asignado**: correlativo, **único de por vida, sin reinicio por año ni por sucursal**, nunca reutilizado (ni si el caso se anula). Dos altas simultáneas no obtienen el mismo RP (test de concurrencia).
  2. La ficha guarda: dominio, marca, modelo, submodelo, año, motor, chasis, número de siniestro, compañía, tramitador, color, combustible, GNC, clasificación normativa (Artículo 20 BIS) y los números del trámite (certificado de baja y número de control del 04D, o número de trámite del IPV).
  3. Tipo de caso: **04D, IPV, 04C, 04CAM y 08**; el 08 con su variante (recupero de robo, pago por diferencia). "Facturado" no es una variante aparte: es **si lleva factura** (E1-C08-01).
  4. **Cuando un caso lleva más de un formulario, se guardan todos sus números** y se sabe cuál es cuál (04CAM: chasis y motor).
  5. Al dar de alta, administración elige las **piezas recuperables que se van a pedir** y **las no recuperables que igual conviene stockear**, de la lista corta que define el cliente (§6.2).
  6. Un caso puede tener RP y estar todavía viajando: ubicación y estado desde el primer día ("en tránsito", depósito de terceros, en el predio).
  7. El alta se guarda sola mientras se carga (E1-IDE-09).
- **Depende de:** E1-CAS-01, E1-TRA-01, E1-IMP-01
- **§8:** la lista corta de piezas no recuperables que se stockean; diseño de la pantalla.
- **Tamaño:** L · **Historias:** pack adm·1

#### E1-CAS-03 · Bandeja de casos, filtrada por estado
- **Fuente:** §6.1 ("el caso se sigue paso a paso, como hoy") · C.1 *Bandeja de casos* · D-098
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. Cada movimiento del caso (documentación recibida, retiro, traslado, pago, envío al ente, recupero) queda registrado con su estado y fecha.
  2. Administración **filtra por estado todos los días** para saber qué gestionar, con las palabras que elija el cliente (E1-IDE-09).
  3. Muestra qué entró, en qué está cada trámite y cuál necesita algo.
  4. Los 08 entran **por la misma lista** que el resto (§6.11).
- **Depende de:** E1-CAS-02
- **§8:** palabras exactas de cada estado; diseño de la pantalla.
- **Tamaño:** M · **Historias:** pack adm (abre)

#### E1-CAS-04 · Aviso automático al tramitador en cada avance del caso
- **Fuente:** §6.1 · D-128
- **Roles:** Adm ●
- **Criterios:**
  1. Cada aviso de avance **sale por correo al tramitador de la compañía**, con los textos ya armados (los preseteados del sistema actual, migrados; ver E1-AVI-03).
  2. A quiénes y qué avisos, según la configuración de la compañía (E1-AVI-03).
  3. Queda registrado qué se avisó, a quién y cuándo, visible en la ficha del caso.
- **Depende de:** E1-AVI-03, E1-CAS-03
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm·(pasa) "tramitador"

#### E1-CAS-05 · Documentos del caso digitalizados, con lo que falta a la vista
- **Fuente:** §6.1, §6.3 · C.1 *Documentos*
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. Se suben título de propiedad, formulario de baja firmado, certificado de baja, planilla del ente y factura del proveedor, **cada uno con quién lo subió y cuándo**.
  2. El sistema **muestra cuáles faltan**.
  3. Los documentos **no se sirven públicos**: se descargan por endpoint autorizado (test sin sesión y con un rol sin permiso).
- **Depende de:** E1-CAS-02
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm·3

#### E1-CAS-06 · Fotos del vehículo en el formato que valida el ente
- **Fuente:** §6.1 (fotos 3×2)
- **Roles:** Adm ●, Pre ●
- **Criterios:**
  1. Cinco fotos o más, **sin tope**, desde la computadora o el celular.
  2. Cada foto se lleva a **relación 3×2**: recortándola con el encuadre a la vista o **centrándola sobre fondo blanco** (a los costados si es vertical; arriba y abajo si es más apaisada que 3×2).
  3. **No se fuerza una medida**: importa la proporción (fotos de 1.149 a 1.570 px de ancho sirven).
  4. El peso **se baja automáticamente**.
- **Depende de:** E1-CAS-02
- **§8:** —
- **Tamaño:** M · **Historias:** pack pre receptor·4

#### E1-CAS-07 · Traslado por tramos, orden de traslado y carátula del legajo
- **Fuente:** §6.1 · C.1 *Traslados*
- **Roles:** Adm ●, Log ●
- **Criterios:**
  1. Desde la ficha se **emite e imprime la orden de traslado**, con grúa propia o de un tercero, quién lo lleva, costo y comentario.
  2. El vehículo **cambia de ubicación en cada tramo** (depósito de origen → intermedio → llegada a Bahía Blanca); en todo momento se sabe **dónde está parado y desde cuándo**.
  3. Los depósitos de terceros en otras provincias figuran con sus vehículos adentro; el sistema muestra qué vehículos están parados en cada lugar.
  4. Se imprime la **carátula del legajo** con los datos del caso en letra grande.
  5. Cuando un vehículo sale del predio, su zona y sector quedan libres.
- **Depende de:** E1-CAS-02, E1-PRE-01
- **§8:** —
- **Tamaño:** L · **Historias:** pack adm·2, pack log·5

#### E1-CAS-08 · Batea: varios vehículos en un traslado, con el costo repartido
- **Fuente:** §6.1
- **Roles:** Adm ●, Log ●
- **Criterios:**
  1. Armar una batea es **elegir varios vehículos y moverlos juntos**; el traslado se registra **una sola vez**.
  2. **El costo del camión se reparte en partes iguales** entre las unidades (test: 3 unidades y un costo no divisible → el redondeo no pierde ni agrega centavos).
  3. El sistema **prepara el contenido del remito** (unidades, patentes, costo de cada una) **para el talonario legal que usan hoy**, y deja los datos listos para cargar el COT.
  4. ❌ No se emite remito electrónico (§9).
- **Depende de:** E1-CAS-07
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm·2

#### E1-CAS-09 · La plata del vehículo: costo, estado de pago, factura del proveedor y gastos
- **Fuente:** §6.1, §6.7 ("los gastos del vehículo ya viven en su caso") · C.1 *Pagos y gastos* · D-128
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. Se registra el costo de la unidad y su **estado de pago**: se adeuda / para pagar / pagado.
  2. **Factura del proveedor** con número, fecha e imagen adjunta. **Una misma factura puede cubrir varios vehículos** (incluso sin detalle, "vehículos varios"; se identifican con el resumen de la compañía).
  3. Gastos del vehículo: traslado, trámite y reparación.
  4. **En todo momento se ve qué vehículos están impagos o sin factura cargada** (§12 criterio 7) — listado filtrable y exportable.
  5. Los datos quedan listos para el libro de compras (dominio · certificado de baja · detalle del vehículo), que se imprime en la E3.
  6. Un caso **04C con costo** según la compañía sigue este circuito; uno sin costo no exige factura.
- **Depende de:** E1-CAS-02, E1-CAS-01
- **§8:** —
- **Tamaño:** L · **Historias:** pack adm·3

#### E1-CAS-10 · Orden de pago que cubre varias facturas
- **Fuente:** §6.1 · D-175
- **Roles:** Adm ●
- **Criterios:**
  1. Se arma una **orden de pago** sobre varias facturas del proveedor; **se imputa sola** y sale **un solo comprobante con un solo aviso**.
  2. El **pago factura por factura sigue disponible**.
  3. Al pagarse, el estado de pago de cada vehículo cubierto pasa a "pagado".
  4. Idempotencia: confirmar dos veces no imputa dos veces.
- **Depende de:** E1-CAS-09
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm·3

#### E1-CAS-11 · Reclamo automático de la factura que falta
- **Fuente:** §6.9 ("el libro de compras no se desfasa"), §9 (fila del sector compras)
- **Roles:** Adm ●
- **Criterios:**
  1. El sistema ve qué vehículos están sin factura cargada y **reclama solo** al proveedor que la debe.
  2. A quién se reclama y a quién se avisa **lo configura el cliente**, con la misma flexibilidad que los avisos (E1-AVI-03).
  3. Queda registrado cada reclamo enviado.
- **Depende de:** E1-CAS-09, E1-AVI-03
- **§8:** —
- **Tamaño:** M · **Historias:** —

#### E1-CAS-12 · Costo en dólares con la cotización del día del pago
- **Fuente:** §6.1 · D-177
- **Roles:** Adm ●
- **Criterios:**
  1. En los 08 y otros costos en dólares se guarda **el costo con su cotización y la fecha del pago de la unidad**.
  2. **La cotización la toma el sistema solo**: la del **Banco Nación** (directa o por un servicio que devuelva el mismo valor), del **día del pago**, **valor medio entre compra y venta**. Si ese día no tiene cotización publicada (fin de semana, feriado) → la del **último día hábil anterior**, marcada así. Si la fuente no responde → el costo queda **"cotización pendiente"** y admite **carga manual marcada como manual**. **Nunca se inventa un valor.**
  3. La venta sigue siendo **siempre en pesos**.
- **Depende de:** E1-CAS-09
- **§8:** — (fuente acordada: Banco Nación, D-177 y reunión del 28-sep)
- **Tamaño:** S · **Historias:** —

#### E1-CAS-13 · Caso Complicado: bloqueado y separado
- **Fuente:** §5.2, §6.1
- **Roles:** quien tenga el permiso protegido ●, Sup ○
- **Criterios:**
  1. Un vehículo marcado como Caso Complicado **queda bloqueado y separado**: no se lo puede mandar a desarmar hasta que se levante la marca (el bloqueo se verifica en el backend; la orden de desarme de la E2 lo respeta).
  2. Solo quien tiene el permiso protegido pone la marca.
  3. **Dos casilleros protegidos**: poner la marca y levantarla. Valor inicial: **el mismo titular pone y levanta** (hoy, solo la dirección), así el ajuste de §8 es tildar y no programar.
- **Depende de:** E1-IDE-03, E1-CAS-02
- **§8:** quién puede poner y quién puede levantar la marca (valor inicial: el mismo titular).
- **Tamaño:** S · **Historias:** —

#### E1-CAS-14 · Anular un caso que se cae
- **Fuente:** §6.1
- **Roles:** Adm ●, Sup ● (autoriza)
- **Criterios:**
  1. Se registra como **anulado** con su **motivo** y la **autorización de quien corresponda** (E1-IDE-08).
  2. **Se le avisa a la compañía**.
  3. **El RP se conserva y nunca se reutiliza**; el caso sale de las listas de trabajo y queda con su historia, su pago y su factura a la vista para los libros.
- **Depende de:** E1-IDE-08, E1-CAS-04
- **§8:** —
- **Tamaño:** S · **Historias:** pack adm (ojo)

#### E1-CAS-15 · 04C y 04CAM: el circuito del caso
- **Fuente:** §6.1, §6.4 · D-290, D-303
- **Roles:** Adm ●
- **Criterios:**
  1. En **04C y 04CAM** la baja no se gestiona a nombre del desarmadero; el circuito es el del caso (no hay circuito aparte).
  2. **04CAM**: dos formularios de baja (chasis y motor), cada uno con su número; **al cargar el caso, el motor genera stock** con **documentación propia** (su documento original, al portador), identificado por ese documento y no por una oblea del ente.
  3. Las demás piezas que salen de un 04C / 04CAM quedan **sin documentación por su origen**, identificadas por el RP.
  4. Estados con aviso al tramitador, documentos y, cuando corresponde, factura del proveedor con su estado de pago, igual que cualquier caso.
  5. La compactación con su constancia llega con la E2.
- **Depende de:** E1-CAS-02, E1-CAS-09, E1-STK-01
- **§8:** —
- **Tamaño:** M · **Historias:** —

#### E1-CAS-16 · Pantalla de logística de vehículos (parte de la E1)
- **Fuente:** §6.1, §7 punto 1 · D-289, D-305
- **Roles:** Log ●, Adm ●, Sup ○
- **Criterios:**
  1. Reúne en un solo lugar los **traslados en curso** y las **bateas armadas**, con su estado y su responsable, más los vehículos con su ubicación, si están aptos y **los lugares libres de cada predio**.
  2. Lo que depende de la E2 (pedidos a las grúas, mandar a desarmar o a compactar, lista de los más desarmados) se suma en **E2-CAS-01**, con el mismo criterio que la consulta del mostrador: "cada una de esas acciones se habilita con la entrega de su módulo" (§6.4). La pantalla es parte del caso (§6.1, §7 punto 1) y **va en la E1**; moverla entera a la E2 (R6) solo vale con acuerdo escrito de Aval.
  3. ❌ Sin acceso para transportistas de terceros ni GPS (§9).
- **Depende de:** E1-CAS-07, E1-CAS-08, E1-PRE-07
- **§8:** cómo se agrupa la pantalla de logística y qué muestra primero.
- **Tamaño:** M · **Historias:** pack log·5

### 2.4 Casos08 — el arranque de los 08 (§6.11; arrancan en la E1 con "su caso, sus trámites y su seguimiento", cierran en la E3 con la facturación — §11, D-303)

Regla transversal del circuito: **cada fecha que se registra lleva su comprobante adjunto** (§6.11). Se verifica en todos los ítems C08.

#### E1-C08-01 · El 08 en la lista de casos, con sus datos de entrada
- **Fuente:** §6.1, §6.11 ("todos los casos en una sola lista")
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. El 08 entra por la **misma lista**, con fecha de alta, marca, modelo, dominio, **registro de radicación**, compañía, **tipo de gestión**, **si lleva factura** y **si eso ya está determinado** (dos datos distintos), y la **deuda de patentes y multas** con la que se toma.
  2. Variante registrada: recupero de robo / pago por diferencia; el "pago por diferencia facturado" es el pago por diferencia que **lleva factura**. Los 08 de pago por diferencia migrados entran **sin determinar** y administración los resuelve con el circuito normal.
  3. Costo con cotización y fecha del pago (E1-CAS-12).
  4. **Se recibe sin cargar piezas**: llegada, ubicación y fotos; no propone ni carga stock (§6.2).
  5. Por regla **no se desarma ni se compacta** (el bloqueo vive en el backend).
- **Depende de:** E1-CAS-02, E1-CAS-12
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm (ojo)

#### E1-C08-02 · ¿Lleva factura? La espera y el camino corto
- **Fuente:** §6.11 (el punto donde se abre el circuito; la espera; el camino corto)
- **Roles:** Adm ●
- **Criterios:**
  1. Recupero de robo y pago por diferencia **facturado** van por el **camino largo** sin excepción.
  2. Pago por diferencia con vendedor que no factura → el caso **queda en espera** con el **plazo configurable** (30/60/90 días como referencia).
  3. Si se vende y transfiere **directo al comprador final** dentro del plazo: camino corto → se registra la transferencia con su título y el **trámite impositivo de la radicación anterior** (**baja** si cambia de jurisdicción, **cambio** si se queda), con fecha, ente y comprobante; el caso **se cierra**.
  4. Vencido el plazo sin venderlo: queda **marcado para transferir a nombre de Aval y autofacturar**, y **avisa**.
- **Depende de:** E1-C08-01, E1-IDE-09
- **§8:** cuánto dura la espera; qué comprobante se emite por el ingreso del camino corto (se resuelve en la E3).
- **Tamaño:** M · **Historias:** —

#### E1-C08-03 · Camino largo: transferencias, factura de compra y las dos demoras
- **Fuente:** §6.11 (el camino largo; después, a quién se le vendió)
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. La lista muestra **primero los pendientes de transferir a nombre de Aval**.
  2. Se registra la **transferencia con el título a nombre de Aval** y la **factura de compra** (de la compañía, del vendedor o **la autofactura, que se sigue emitiendo en papel y el sistema registra**), con número, fecha y comprobante guardado.
  3. Se registra **a quién se le vendió y cuándo** (nombre completo) y la **transferencia del cliente**, que apaga el seguimiento.
  4. El sistema vigila **las dos demoras** (a nombre de Aval → venta; venta → transferencia del cliente) y **avisa pasado el plazo configurado** de cada una.
  5. La **factura de salida** y la venta del vehículo con su comprobante ARCA llegan en la E3 (E3-C08-01).
- **Depende de:** E1-C08-02
- **§8:** a los cuántos días avisa cada demora; si la autofactura pasa a emitirse desde el sistema (E3).
- **Tamaño:** L · **Historias:** —

#### E1-C08-04 · Trámites impositivos de entrada y de salida
- **Fuente:** §6.11 ("los trámites impositivos, a la entrada y a la salida")
- **Roles:** Adm ●
- **Criterios:**
  1. **Entrada** (pasa a nombre de Aval): otra jurisdicción → **baja en origen y alta en la de Aval**; mismo ente → **cambio**.
  2. **Salida** (transferencia al cliente): otra jurisdicción → **baja**; misma → **cambio**; **nada más** (el alta del nuevo titular no es de Aval).
  3. El sistema propone cuál corresponde a partir de **la radicación anterior y la nueva**.
  4. Cada gestión con fecha, ente y comprobante; **lo que está sin hacer queda a la vista como pendiente**.
  5. ❌ El sistema no entra solo a los sistemas de patentes (§9).
- **Depende de:** E1-C08-03
- **§8:** —
- **Tamaño:** M · **Historias:** —

#### E1-C08-05 · Exención de patentes del ente provincial
- **Fuente:** §6.11 ("la exención de patentes")
- **Roles:** Adm ●
- **Criterios:**
  1. Corre **solo para vehículos radicados en la provincia** (en la municipalidad no hay beneficio equivalente).
  2. Un trámite por **dominio**, con su **número de trámite**; **cada paso con su fecha y el correo del ente adjunto**.
  3. Dos colas: **presentado y sin resolver** / **todavía no solicitado**.
  4. Si el acuse trae **fecha estimada de respuesta**, **avisa si el ente se pasa**.
  5. Se sigue **hasta la resolución** (la respuesta puede derivar a un expediente con su número).
  6. **Control de que la exención impacte**: suma lo registrado en las cuotas y **avisa cuando la suma no cierra**.
- **Depende de:** E1-C08-04
- **§8:** cuánto tiene que sumar la exención para darla por bien otorgada.
- **Tamaño:** L · **Historias:** —

#### E1-C08-06 · Estadía, flota y el mantenimiento de patentes y multas
- **Fuente:** §6.11 ("estadía y flota"; "de los dos se lleva el mantenimiento")
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. Entra acá el caso **cuando se agotan las cuotas de la exención** y todavía no se transfirió.
  2. **Estadía**: el vehículo ya está con el cliente; el caso queda **abierto y a la vista** hasta que el título cambia de nombre.
  3. **Flota**: se registra **cuándo entra y cuándo sale** (puede volver a venta) y **el seguro** con lo que se va pagando.
  4. Cada **cuota de patente** (provincia o municipalidad) con su importe y cada **multa** con su comprobante; cada cuota **pendiente o pagada**, y **la da por pagada el comprobante de pago**.
  5. **Avisa cuándo vence cada cuota**.
  6. El mantenimiento **se corta solo** el día que el vehículo deja de estar a nombre de Aval.
  7. Si el vehículo no se vendió, el costo se muestra como **costo de tener el vehículo parado**; el pase a la cuenta corriente del cliente llega en la E3 (E3-C08-02).
- **Depende de:** E1-C08-05
- **§8:** qué datos del seguro de flota se llevan; si lo adelantado lleva interés (E3).
- **Tamaño:** L · **Historias:** —

#### E1-C08-07 · Denuncia de venta
- **Fuente:** §6.11
- **Roles:** Adm ●
- **Criterios:**
  1. Se guarda **su fecha con el comprobante**.
  2. Se configura para las **dos formas**: siempre al vender, o caso por caso.
- **Depende de:** E1-C08-03
- **§8:** si la denuncia se hace siempre al vender o caso por caso.
- **Tamaño:** S · **Historias:** —

#### E1-C08-08 · El 08 antieconómico vuelve al circuito de baja
- **Fuente:** §6.1, §6.11 ("lo que falta para cerrar este circuito")
- **Roles:** quien tenga el permiso ●, Sup ○
- **Criterios:**
  1. **Quién puede decidirlo se configura** desde el panel de permisos; valor inicial: **Supervisión y dirección**.
  2. El sistema **no calcula** si es antieconómica: **registra la decisión con su fecha y quién la tomó**.
  3. El caso **vuelve al circuito de baja** y desde ahí sigue las reglas de siempre (compactación incluida); conserva la factura de compra que traía.
- **Depende de:** E1-C08-01, E1-TRA-04
- **§8:** —
- **Tamaño:** S · **Historias:** —

### 2.5 Tramites — trámite de baja y obleas (§6.3)

#### E1-TRA-01 · Catálogo oficial de piezas, activable con fecha
- **Fuente:** §6.3 (último punto antes de la baja digital) · C.2
- **Roles:** Adm ●, Sis ●
- **Criterios:**
  1. Se carga el **catálogo oficial completo** (códigos del listado y del Anexo, clasificación **APC / C**, asterisco = requiere ingeniero, condición de entrega).
  2. **Para cada vehículo se proponen solo las piezas que le corresponden** según sea auto, camioneta o camión.
  3. El cliente **activa y desactiva con fecha** cuáles pide (hoy 111). **Desactivar rige de ahí en adelante**: lo ya stockeado bajo esa pieza conserva su historia y se sigue viendo y vendiendo.
- **Depende de:** —
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm·4

#### E1-TRA-02 · Lista de piezas recuperables: declaración jurada y número grabado
- **Fuente:** §6.3 (número grabado; declaración jurada)
- **Roles:** Adm ●
- **Criterios:**
  1. Queda registrado **quién armó la lista y cuándo**; **se congela al presentar** el trámite.
  2. Trae ya cargados **los datos que van al pie del formulario**.
  3. Si se quiere recuperar una pieza con **número grabado** (motor, chasis), **no deja avanzar sin ese número** y **lo toma solo de la ficha** si ya está cargado.
- **Depende de:** E1-TRA-01, E1-CAS-02
- **§8:** cómo se refleja la verificación del automotor (altas de motor y recuperos).
- **Tamaño:** M · **Historias:** pack adm·4

#### E1-TRA-03 · Constancia del ingeniero mecánico
- **Fuente:** §6.3
- **Roles:** Adm ●
- **Criterios:**
  1. Al armar la baja se marcan **primero** las piezas con asterisco y se **emite el anexo** que el ingeniero firma y sella.
  2. **Avisa si falta el anexo firmado antes de presentar** (sin él esas piezas no se recuperan).
  3. Vuelven **dos archivos** (informe firmado y sellado + constancia) y los dos quedan contra el caso.
  4. El ingeniero **no entra al sistema**.
- **Depende de:** E1-TRA-02, E1-CAS-05
- **§8:** —
- **Tamaño:** M · **Historias:** pack adm·4

#### E1-TRA-04 · Los dos circuitos y el semáforo de cada baja
- **Fuente:** §6.3 (tabla de los dos circuitos; semáforo; tres momentos de la pieza) · C.2 *Bandeja del trámite*
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. **04D y IPV son camino principal**, elegidos caso por caso; la estructura soporta los dos desde el día uno.
  2. Semáforo: **rojo** (sin enviar — no se envía hasta que **la documentación física está en Bahía Blanca**) → **blanco** (planilla enviada, esperando aprobación) → **azul** (finalizado); etiquetas configurables.
  3. Se guardan los **papeles del trámite**: formulario firmado y escaneado que se manda al ente y la **copia aprobada** que vuelve. El archivo **se puede reemplazar** antes de reenviar.
  4. Rechazo formal (excepcional): se registra con motivo, **el caso no desaparece**, se rehace sobre el mismo caso conservando lo cargado, las obleas consumidas quedan registradas y las piezas siguen pendientes de habilitación.
  5. ❌ Sin conexión directa con el sistema del ente ni firma digital (§9).
- **Depende de:** E1-CAS-02, E1-CAS-05
- **§8:** palabras exactas de cada estado.
- **Tamaño:** M · **Historias:** pack adm·4

#### E1-TRA-05 · Importación automática de la planilla del ente
- **Fuente:** §6.3 (importa la planilla; formatos) · C.2 *Importación de la planilla del ente* · criterio de aceptación de la E1
- **Roles:** Adm ●
- **Criterios:**
  1. Se sube el **PDF** (aunque venga en varias hojas) y el sistema **lee los códigos y carga las piezas solo**, con sus obleas, contra el RP.
  2. **Valida que cada oblea sea la que el ente le asignó a esa pieza** (no un rango suelto).
  3. Acepta **todos los formatos** que conviven: histórica (8 dígitos, código de barras), etiqueta del 04D (10 dígitos), nueva (2 letras + 8 números, QR); un formato nuevo se agrega por configuración, sin rehacer nada.
  4. Una oblea nunca queda asignada a dos piezas (restricción en base de datos) y **nunca se reasigna**.
  5. Se prueba con los PDF reales del material del cliente (copia local, fuera del repo), incluidas las grafías distintas del mismo número.
  6. Subir el mismo archivo dos veces no duplica piezas (idempotente).
  7. **Grafías que son la misma oblea**: mayúsculas y minúsculas, espacios, guiones, puntos, "RUDAC" / "N°", paréntesis **y los ceros a la izquierda entre los formatos numéricos** (8 y 10 dígitos y la forma sin ceros de la factura): el propio ente consulta la oblea "sin los ceros a la izquierda" (D-186). El formato `AA`+8 no se compara con los numéricos. El número **se guarda tal como se leyó**; la igualdad y la unicidad se evalúan **sin ceros**. Dos filas que coinciden sin ceros se **bloquean y van a revisión**; nunca se fusionan solas.
  8. Del **QR** de las obleas nuevas se extrae el número `AA`+8 del contenido escaneado (que también trae datos del vehículo); si no se encuentra, se tipea. El contenido crudo se guarda para auditoría.
- **Depende de:** E1-TRA-01, E1-CAS-02, E1-STK-01
- **§8:** —
- **Tamaño:** XL · **Historias:** pack adm·4

#### E1-TRA-06 · Planilla de individualización lista para imprimir
- **Fuente:** §6.3
- **Roles:** Adm ●, Log ○
- **Criterios:**
  1. El PDF que **emite el ente** (descripción, número de etiqueta, espacio para la oblea) se guarda en la ficha del vehículo, **listo para imprimir**, sin transcribirlo.
- **Depende de:** E1-CAS-05
- **§8:** —
- **Tamaño:** S · **Historias:** pack adm·4

#### E1-TRA-07 · Bandeja del trámite y registro de la aprobación
- **Fuente:** §6.3 (muestra en qué paso está cada baja) · C.2 *Bandeja del trámite* · §12 criterio 5
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. Bandejas de **"esperando aprobación del ente"** y **"planillas por enviar"**, con **cuánto tiempo lleva cada una** en ese estado.
  2. Cuatro colas: **finalizar** (ya en depósito), **por vencer**, **puede esperar** (no llegó y no vence), **en camino a Bahía Blanca**.
  3. Administración **registra cuándo quedó aprobado**: en 04D desde la consulta pública (con una oblea habilitada alcanza para el vehículo); en IPV, **a mano desde el archivo que devuelve el ente**, y la bandeja, la alerta y la alarma funcionan igual.
  4. Al registrarse, **el sistema hace el resto solo**: habilita las piezas, corta la espera y actualiza la bandeja.
- **Depende de:** E1-TRA-04
- **§8:** cómo se detecta la finalización en la baja digital; qué ve administración en la bandeja y desde cuándo un trámite cae en "por vencer" (valor inicial: 90 días antes del vencimiento, E1-TRA-08).
- **Tamaño:** L · **Historias:** pack adm·5

#### E1-TRA-08 · Fecha de fin de trámite y alarma de los 365 días
- **Fuente:** §6.3 ("la fecha de fin de trámite entra al sistema y dispara la alarma") · D-187
- **Roles:** Adm ●
- **Criterios:**
  1. **El listado del día se sube** en **una sola operación por día** y de ahí salen las fechas y sus alarmas, sin ir caso por caso.
  2. **Si no se pudiera obtener como listado**, la fecha se carga **caso por caso** con la misma alarma.
  3. Los **365 días corren desde la fecha de fin de trámite** y el sistema **avisa antes de que se venza**: primer aviso y entrada a la cola "por vencer" a los **90 días** del vencimiento (el original puede tardar unos tres meses en volver, D-187) y **segundo aviso a los 30**. Los dos valores y los 365 son configurables (valor inicial §8: SDR §6.3 deja la bandeja "para terminar de definir con ustedes").
  4. El sistema **no pide ni guarda las claves del ente**.
- **Depende de:** E1-TRA-07
- **§8:** en qué formato entra el listado diario de bajas concluidas; la anticipación de la alarma (valor inicial 90 y 30 días).
- **Tamaño:** M · **Historias:** pack adm·5

#### E1-TRA-09 · El reiterativo: aviso y reenvío con confirmación
- **Fuente:** §6.3 ("en la baja física… el trámite se queda parado") · D-191, D-204
- **Roles:** Adm ●
- **Criterios:**
  1. Pasado el plazo configurado (**5 días hábiles** de arranque) sin aprobación registrada, **avisa y propone reenviar la planilla**.
  2. **Pide confirmar antes de reenviar** (para no reiterar algo ya aprobado).
  3. Los reenviados quedan en **una pantalla propia**, no mezclados con los avisos del día.
  4. Se puede **reemplazar el archivo** antes del reenvío.
- **Depende de:** E1-TRA-07, E1-AVI-01
- **§8:** a partir de cuántos días hábiles se reenvía.
- **Tamaño:** M · **Historias:** pack adm·4

#### E1-TRA-10 · Pedido urgente de un trámite a administración
- **Fuente:** §6.3 (pedido urgente)
- **Roles:** Ven ●, Adm ●
- **Criterios:**
  1. El vendedor **pide desde el sistema** que se finalice un trámite urgente (hoy por teléfono o WhatsApp).
  2. Administración **le avisa cuando está**.
- **Depende de:** E1-TRA-07, E1-AVI-01
- **§8:** el detalle de la pantalla y los avisos del pedido urgente; si un pedido de seña o desarme que espera la finalización se cae pasados algunos días.
- **Tamaño:** S · **Historias:** pack ven (pasa), pack adm (llega)

#### E1-TRA-11 · Stock de obleas por número
- **Fuente:** §6.3 ("el stock de obleas") · C.2 *Stock de obleas* · D-108
- **Roles:** Adm ●, Sup ○
- **Criterios:**
  1. Se registra **cuántas se compran y cuántas llegan**, por tipo (**históricas, provisorias, definitivas**), con **el número de cada oblea**.
  2. Al asignarse a una baja se descuentan y **queda registrado cuáles se usaron en cada baja**.
  3. En cualquier momento: compradas, asignadas y **el número de cada oblea disponible**, no solo el saldo.
  4. **Aviso de reposición** con nivel **calculado solo**: promedio mensual de vehículos IPV y 04D de los últimos tres meses × promedio de piezas pedidas por vehículo.
  5. **Oblea perdida o dañada antes de asignar**: baja del stock con registro (y la denuncia adjunta cuando se sepa cómo se hace).
  6. **Oblea perdida después de asignar**: la pieza se marca **"solo para venta directa"** (no va a estantería, queda en el vehículo).
  7. 🔴 **No existe reasignar ni duplicar una oblea**: no hay endpoint ni pantalla para hacerlo (test negativo explícito). Una oblea pegada en la pieza equivocada **se corrige en la pieza**, no cruzando piezas entre vehículos.
- **Depende de:** E1-TRA-04
- **§8:** manejo de obleas provisorias y definitivas (valor inicial: una oblea vigente por pieza; la definitiva se suma a la misma pieza y la provisoria queda ligada a ella, marcada como reemplazada, nunca pasa a otra pieza); cómo se tramita la denuncia de una oblea perdida; política de oblea pegada en la pieza equivocada y de pieza con oblea perdida (valor inicial, D-108: no va a estantería y, si no se vende, se destruye al compactar con el vehículo; configurable).
- **Tamaño:** L · **Historias:** pack adm·4

#### E1-TRA-12 · Control del catálogo también en la baja digital
- **Fuente:** §6.3 ("ese control del catálogo también tiene que alcanzar a la baja digital")
- **Roles:** Adm ●
- **Criterios:**
  1. Antes de generar el trámite, se sube el listado de piezas que muestra el ente y se compara al instante con el catálogo: **avisa si se pidió alguna que no correspondía**.
  2. Al subir el archivo final, **la pieza marcada que no vino se destilda** (no lleva oblea).
  3. El mecanismo definitivo **se cierra con el cliente antes de construirlo** (el trámite del ente es en vivo y con tiempo limitado).
- **Depende de:** E1-TRA-01, E1-TRA-05
- **§8:** el mecanismo del chequeo del catálogo en la baja digital.
- **Tamaño:** M · **Historias:** —

#### E1-TRA-13 · Evaluar la lectura de la patente en la planilla escaneada
- **Fuente:** §6.3, §9 (fila "el control que lee la patente") · D-192
- **Roles:** Adm ●
- **Criterios:**
  1. Se evalúa **durante la E1** con planillas reales escaneadas: tasa de acierto medida y documentada.
  2. **Si no alcanza la precisión necesaria, no se construye y se avisa al cliente por escrito.**
  3. Si alcanza: al subir la planilla por primera vez, avisa si la patente no es la del caso (aviso, no bloqueo).
- **Depende de:** E1-TRA-04
- **§8:** —
- **Tamaño:** S · **Historias:** —

#### E1-TRA-14 · Los tres momentos de cada pieza y el "pendiente de habilitación"
- **Fuente:** §6.3 (semáforo y tres momentos de la pieza)
- **Roles:** Adm ●, Ven ○, Log ○
- **Criterios:**
  1. Cada pieza acompaña **tres momentos**: figura en el certificado de baja → tiene su oblea pegada → **habilitada para la venta** (trámite finalizado).
  2. Mientras no está habilitada **se muestra igual**, con el cartel de **"pendiente de habilitación"** y en qué paso va el trámite.
  3. La regla "no se factura ni se entrega sin habilitación" queda en el dominio desde la E1 y la usan la E2 (orden de desarme: aprobación del supervisor) y la E3 (facturación).
- **Depende de:** E1-TRA-07, E1-STK-01
- **§8:** palabras de cada estado de la pieza.
- **Tamaño:** M · **Historias:** pack adm·5

#### E1-TRA-15 · Pieza de 04D sin oblea pegada: el segundo juego llega con la aprobación
- **Fuente:** §6.3, §6.4 (recorrido físico de la pieza) · D-051
- **Roles:** Adm ●, Log ○
- **Criterios:**
  1. En la baja física, la habilitación de la aprobación deja disponibles **para pegar** las obleas del segundo juego de cada pieza (las mismas que el ente le asignó a esa pieza).
  2. En IPV, las obleas salen del **stock propio** asignadas a la baja (E1-TRA-11).
  3. El pegado físico y la ubicación en estantería se registran en el depósito (E2-STK-01).
- **Depende de:** E1-TRA-05, E1-TRA-07, E1-TRA-11
- **§8:** —
- **Tamaño:** S · **Historias:** pack log·2

### 2.6 Predio — recepción y ocupación (§6.2)

#### E1-PRE-01 · Ubicaciones, predios, zonas y sectores con su tope
- **Fuente:** §6.2, §6.4 (las cinco ubicaciones)
- **Roles:** Sup ● (decía también Sis ●: la matriz da `predio.configurar` solo a Supervisión y ninguna historia de Sistema lo hace — dudas.md DN-41)
- **Criterios:**
  1. Las **cinco ubicaciones** (Centro, Ruta, Parque Industrial, Garrafas, La Loma) con **funciones editables** (vende, desarma, guarda autos, guarda autopartes); los depósitos de terceros también figuran.
  2. Predio + **Zona (letra) + Sector (número)**, editables.
  3. **Cada zona y sector tiene un tope propio** con un valor inicial que el cliente edita; se verifican los dos (el de la zona además del de cada sector); **un sector lleno no se puede elegir** (validación en el backend).
  4. Editan el tope **Supervisión y dirección** y, por ajuste puntual, quien organiza los movimientos y los espacios.
- **Depende de:** —
- **§8:** el valor inicial del tope de cada zona y sector (propuesta: lo ocupado hoy por sector según la planilla de posiciones importada; **nunca bloquea la importación**).
- **Tamaño:** M · **Historias:** pack pre receptor·2

#### E1-PRE-02 · Recepción del vehículo desde el celular: veredicto y ubicación
- **Fuente:** §6.2 · C.3 *Recepción del vehículo* · criterio de aceptación de la E1
- **Roles:** Pre (receptor) ●
- **Criterios:**
  1. El receptor busca por **patente, número de chasis u otro dato del caso** y ve el **resumen del caso y el RP en grande**.
  2. El sistema le dice con claridad si está **apto o no apto**; **el no apto se recibe y se ubica igual, con su motivo**.
  3. Asigna **predio + zona + sector** viendo los lugares libres; puede dejarlo primero en una **ubicación provisoria** y después llevarlo a su sector.
  4. Pantalla pensada para **guantes**: botones grandes, poco texto.
- **Depende de:** E1-PRE-01, E1-CAS-02, E1-TRA-04
- **§8:** diseño de la pantalla del predio; marca física con y sin documentación.
- **Tamaño:** L · **Historias:** pack pre receptor·1, ·2

#### E1-PRE-03 · Al recibirlo, las piezas del vehículo quedan en el stock
- **Fuente:** §6.2 ("qué piezas se esperan"; "al darlo por recibido") · D-130
- **Roles:** Pre (receptor) ●, Log ●
- **Criterios:**
  1. Al darlo por recibido, **las piezas del vehículo quedan cargadas en el stock**, asociadas al vehículo y a su ubicación: el mostrador ya las ve aunque no se hayan desarmado.
  2. El sistema **propone las piezas que le corresponden** (las elegidas por administración, recuperables y no recuperables a stockear) y **las da por presentes**: el receptor **marca solo lo que falta o está roto** respecto de las fotos del caso; sin fotos, marca todo lo roto.
  3. Lo que no llegó a verificarse queda como **pieza sugerida**; lo confirmado, como **confirmada**. El stock muestra todas, cada una **con o sin documentación**.
  4. **Los 08 se reciben sin cargar piezas.**
  5. **Cinco minutos por auto como máximo**: se mide en la prueba con el operario real; si se pasa, es un hallazgo que impide operar.
- **Depende de:** E1-PRE-02, E1-STK-01, E1-TRA-01
- **§8:** nivel de detalle del registro de recepción (dentro de los 5 minutos); lista corta de no recuperables que se stockean.
- **Tamaño:** L · **Historias:** pack pre receptor·3

#### E1-PRE-04 · Fotos y cierre de la recepción
- **Fuente:** §6.2 · C.3 *Fotos y cierre*
- **Roles:** Pre (receptor) ●, Adm ○
- **Criterios:**
  1. Registra **fotos** y **comentarios**; las fotos se pueden **seguir sumando después de recibido**.
  2. Todo alimenta **la lista de recepciones que administración controla a diario**.
  3. Las fotos pasan por el mismo tratamiento 3×2 (E1-CAS-06).
- **Depende de:** E1-PRE-03, E1-CAS-06
- **§8:** —
- **Tamaño:** M · **Historias:** pack pre receptor·4

#### E1-PRE-05 · Vehículo "por identificar"
- **Fuente:** §6.2
- **Roles:** Pre (receptor) ●, Adm ●, Sup ○
- **Criterios:**
  1. Si llega un vehículo sin caso cargado, el receptor **lo registra igual** (foto, dominio, ubicación, comentario) como **"por identificar"**.
  2. **Aviso a administración** para completarlo y **señalado para supervisión**.
  3. **Ningún vehículo entra al predio sin quedar registrado.**
  4. Al completarlo, administración lo vincula al caso (con su RP) sin perder lo registrado.
- **Depende de:** E1-PRE-02, E1-AVI-01
- **§8:** —
- **Tamaño:** S · **Historias:** pack pre receptor (nota)

#### E1-PRE-06 · Cambiar la ubicación de un vehículo ya recibido
- **Fuente:** §6.2, §5.1 (choferes de grúa)
- **Roles:** Log ●, Pre ●
- **Criterios:**
  1. Lo hace **quien tenga ese permiso**; queda registrado quién y cuándo.
  2. El lugar anterior se libera y el nuevo respeta el tope.
- **Depende de:** E1-PRE-01, E1-PRE-02
- **§8:** —
- **Tamaño:** S · **Historias:** pack log·5

#### E1-PRE-07 · Cómo está ocupado el predio: celular y computadora
- **Fuente:** §6.2 ("la ocupación del predio se ve de dos maneras") · C.3 *Cómo está ocupado el predio*
- **Roles:** Pre ●, Log ● (celular); Sup ● (computadora)
- **Criterios:**
  1. **Celular**: solo **cuántos lugares libres hay en cada sector** y dónde ponerlo, nada más.
  2. **Computadora**: cada predio con sus zonas y sectores, y **un resumen de todos los predios juntos** (porcentaje ocupado, lugares libres, recibidos en el día, llegados sin identificar).
  3. Es una vista de números por zona y sector, **no un plano dibujado** (§8).
  4. Un vehículo **marcado para compactar sigue ocupando** su lugar hasta que se lo llevan.
- **Depende de:** E1-PRE-01, E1-PRE-02
- **§8:** si conviene marcar los vehículos a medio desarmar en lugar de los listos para compactar.
- **Tamaño:** M · **Historias:** pack pre receptor·2, pack sup·1

#### E1-PRE-08 · La marca física con y sin documentación, reflejada en el sistema
- **Fuente:** §6.2
- **Roles:** Pre ●
- **Criterios:**
  1. El vehículo muestra la marca que lo distingue con y sin documentación (hoy, RP pintado y patente pintada), según la regla que defina el cliente.
- **Depende de:** E1-PRE-02
- **§8:** la marca física que distingue los vehículos con y sin documentación.
- **Tamaño:** S · **Historias:** —

#### E1-PRE-09 · Funciona con la señal del predio
- **Fuente:** §4 ("preparado para la señal del predio")
- **Roles:** Pre ●, Log ●, Bus ●
- **Criterios:**
  1. Si la conexión va y viene, lo cargado **queda guardado en el celular** y **se envía solo cuando vuelve la señal**.
  2. Mientras está pendiente, la pantalla lo muestra **como no enviado**.
  3. Un reenvío no duplica la recepción (clave de operación).
  4. Queda como ícono en el celular, sin tiendas de aplicaciones.
- **Depende de:** E1-PRE-02
- **§8:** —
- **Tamaño:** L · **Historias:** —

#### E1-PRE-10 · Carga con foto y voz, con su alternativa simple
- **Fuente:** §4 (operario con guantes)
- **Roles:** Pre ●, Log ●
- **Criterios:**
  1. Lo que el operario dice se **convierte en texto**; siempre existe la **alternativa de foto y texto corto**.
  2. Se prueba con el cliente **en el predio** (guantes, viento, señal) y se documenta el resultado.
- **Depende de:** E1-PRE-03
- **§8:** la prueba de la carga por voz y foto en el predio.
- **Tamaño:** M · **Historias:** —

### 2.7 Stock — stock con ubicación y consulta del mostrador (§6.4)

#### E1-STK-01 · La pieza: con o sin documentación, sugerida o confirmada, y dónde está
- **Fuente:** §6.4 · D-304
- **Roles:** (modelo) — lo usan Pre, Log, Ven, Adm
- **Criterios:**
  1. **Dos poblaciones**: **con documentación** (su oblea, o el documento propio del motor del 04CAM) y **sin documentación** (identificada **por el RP del vehículo** del que salió).
  2. Cada pieza guarda **en qué depósito y estantería** está; si no se desarmó, **en qué vehículo y en qué zona y sector** está ese vehículo.
  3. **Hasta tres fotos** por pieza (no exige más de una); si no tiene propias, **se muestran las fotos del caso**.
  4. **Estado** con escala simple (muy bueno / bueno / regular / malo) y observación.
  5. Conserva **identificadores históricos** (código interno de piezas compradas a otros desarmaderos) y se busca por ellos (§10). Esas piezas migradas pueden no tener caso ni RP: se identifican por su código interno, sin inventar un caso ni un RP.
  6. Invariante: una oblea, una pieza, para siempre (restricción en base).
- **Depende de:** E1-TRA-01, E1-PRE-01
- **§8:** la escala de estado de la pieza; si las piezas sin oblea llevan rótulo interno impreso.
- **Tamaño:** L · **Historias:** —

#### E1-STK-02 · La consulta del mostrador: el "¿lo tenés?" en segundos
- **Fuente:** §6.4 · C.4 *Consulta del mostrador* · §12 criterio 1 · criterio de aceptación de la E1
- **Roles:** Ven ●, Bus ●, Log ○, Sup ○, Fac ○
- **Criterios:**
  1. Busca **por pieza, RP, oblea, marca / modelo / año / versión y combustible, o ubicación** (y por código histórico).
  2. Muestra **las piezas en estantería de cada sucursal y las que todavía están puestas en los vehículos**, con **dónde está, en qué estado y con qué foto**, si es sugerida o confirmada, y si está **pendiente de habilitación** con el paso del trámite.
  3. **Responde en segundos** sobre ~3.500 vehículos y su stock: medido en staging con volumen real anonimizado, con EXPLAIN de las consultas. Vara interna de QA, **no contractual**: p95 ≤ 2 s del lado del servidor.
  4. **Precio sugerido**: aparece **desde la E3** (cuando la lista de precios está cargada); **ver precios es un permiso**.
  5. Las acciones **sumar a la venta, pedir el desarme y mandar al buscador** aparecen **con la entrega de su módulo** (E2 y E3); en la E1 no hay botones muertos.
  6. Prueba de aceptación: cualquiera de las piezas de los diez vehículos de la prueba aparece con su estado y su ubicación.
- **Depende de:** E1-STK-01, E1-PRE-03, E1-TRA-05, E1-IMP-04, E1-IMP-05
- **§8:** diseño de la pantalla del mostrador; cómo se arman las agrupaciones de piezas de un mismo vehículo (la "trompa").
- **Tamaño:** XL · **Historias:** pack ven·1

#### E1-STK-03 · Ficha de la pieza
- **Fuente:** §6.4 · C.4 *Ficha de la pieza*
- **Roles:** Ven ●, Log ●, Sup ○
- **Criterios:**
  1. Muestra **de qué vehículo salió**, su oblea, **dónde está exactamente** y **todo lo que le pasó** (historia).
  2. El vendedor puede **descargar o compartir la foto** para mandarla por sus propios medios (sin envío por WhatsApp, §9).
  3. El precio, solo con permiso.
  4. Si la pieza es de un 04CAM (motor), muestra su documento propio.
- **Depende de:** E1-STK-01
- **§8:** —
- **Tamaño:** M · **Historias:** pack ven·1

#### E1-STK-04 · Confirmar las piezas sugeridas, por tandas
- **Fuente:** §10 (stock del predio), §6.2
- **Roles:** Bus ●, Pre ●, Sup ○ (de arranque; `stock.confirmar_pieza`)
- **Criterios:**
  1. En **tandas dedicadas** que organiza el cliente (vehículo por vehículo), se confirman o descartan las piezas sugeridas de cada vehículo, con foto opcional y estado.
  2. Queda registrado quién confirmó y cuándo.
  3. La confirmación pieza por pieza **desde la respuesta del buscador** llega con la E2 (E2-ORD-13).
- **Depende de:** E1-STK-01, E1-IMP-05
- **§8:** —
- **Tamaño:** M · **Historias:** pack bus·4

#### E1-STK-05 · Depósitos de autopartes con sus estanterías (los nombres que ya usan)
- **Fuente:** §6.4 (los depósitos de autopartes se organizan con la misma lógica) · D-277
- **Roles:** Sup ●, Log ○ (decía Sis ●: la matriz da `stock.configurar_deposito` a Supervisión y ninguna historia de Sistema lo hace — dudas.md DN-41)
- **Criterios:**
  1. Cada depósito de autopartes con sus **estanterías con nombre, editables**, y **los nombres que ya usan hoy, que llegan con la migración** del stock.
  2. Capacidad opcional por estantería, **cargada al crearla** con el mismo permiso que crea estanterías (de arranque Supervisión y dirección + ajuste puntual a quien organiza los espacios); arrancan **sin tope**. Si la tiene, muestra los lugares libres; si no, no limita nada.
  3. La pantalla de trabajo del depósito (recibir, pegar oblea, ubicar) llega con la E2.
- **Depende de:** E1-PRE-01, E1-IMP-04
- **§8:** —
- **Tamaño:** S · **Historias:** —

### 2.8 Importacion — la carga de la información existente (§10)

#### E1-IMP-01 · Marcas, modelos y submodelos
- **Fuente:** §10
- **Roles:** Adm ○
- **Criterios:**
  1. Se migran **automáticamente** del sistema actual, sin carga a mano.
  2. Informe de la corrida: leídos, cargados, rechazados con su motivo.
  3. Se prueba con una copia local del material real, nunca commiteada.
- **Depende de:** E1-IMP-06
- **§8:** —
- **Tamaño:** M · **Historias:** —

#### E1-IMP-02 · Compañías con sus tramitadores y correos; transportes y grúas
- **Fuente:** §10
- **Roles:** Adm ○
- **Criterios:**
  1. Se migran automáticamente; quedan elegibles en el alta del caso.
  2. Las duplicadas se informan para que el cliente decida, no se fusionan solas.
  3. Se migra también **la grilla de mensajes preseteados del tracking** (un texto por movimiento), que son los textos de los avisos al tramitador (E1-AVI-03).
- **Depende de:** E1-IMP-06, E1-CAS-01
- **§8:** —
- **Tamaño:** S · **Historias:** —

#### E1-IMP-03 · Casos y vehículos del sistema actual
- **Fuente:** §10, §11 (E1: "se carga la información de vehículos, casos…")
- **Roles:** Adm ○
- **Criterios:**
  1. Se migran los casos con su ficha, su RP, su tipo y su estado; **los que están a mitad de trámite pasan con el estado en el que están** y se terminan en el sistema nuevo.
  2. **Cuánto histórico se trae** se define con el cliente viendo la información real (no bloquea: la herramienta admite un filtro por fecha).
  3. Ningún RP migrado se renumera; el siguiente RP nuevo sigue desde el número acordado (E1-IMP-08).
  4. Corrida repetible (idempotente) para los ensayos antes del corte.
- **Depende de:** E1-IMP-01, E1-IMP-02, E1-CAS-02, E1-TRA-04
- **§8:** —
- **Tamaño:** XL · **Historias:** —

#### E1-IMP-04 · El stock que ya está cargado en el sistema actual
- **Fuente:** §10, §6.4 (nombres de estanterías que llegan con la migración)
- **Roles:** Adm ○, Log ○
- **Criterios:**
  1. Se migran las piezas con su oblea, su ubicación (texto libre de hoy → estanterías con esos nombres), su RP y su código interno histórico.
  2. Las obleas con grafías distintas del mismo número (incluidos los ceros a la izquierda: 8 dígitos, 10 dígitos y sin ceros son la misma oblea) se normalizan sin perder la original; los conflictos (misma oblea sin ceros en dos piezas) **no se cargan**: van al informe para que el cliente decida.
  3. "Con documentación" se deriva de tener oblea; el `Tipo Stock` del sistema actual se guarda crudo y solo se usa para reportar diferencias.
- **Depende de:** E1-IMP-03, E1-STK-01, E1-STK-05
- **§8:** —
- **Tamaño:** L · **Historias:** —

#### E1-IMP-05 · El stock del predio acordado en el plan de carga
- **Fuente:** §10 ("el stock de los vehículos que ya están en el predio"), §11 (aceptación de la E1)
- **Roles:** Adm ○, Sup ○
- **Criterios:**
  1. Se importa la **planilla de posiciones de los vehículos por sector**, **predio por predio**, con la herramienta de importación. Es la planilla que entra **con la E1** (la del buscador entra con la E2 y la lista de precios con la E3).
  2. Para cada vehículo, el sistema carga **las piezas que le corresponden como sugeridas** (como en la recepción).
  3. **Lo acordado en el plan de carga está cargado antes de la prueba de aceptación** de la E1.
- **Depende de:** E1-IMP-06, E1-IMP-03, E1-PRE-01, E1-STK-01
- **§8:** —
- **Tamaño:** L · **Historias:** —

#### E1-IMP-06 · Herramienta de importación de planillas
- **Fuente:** §10 ("se sube el Excel y el sistema lo procesa") · D-080
- **Roles:** Sis ●; Adm ● solo por **ajuste puntual** a la persona que Aval designó para migrar
- **Criterios:**
  1. Se **sube el Excel** y el sistema lo procesa, con vista previa, informe de errores por fila y confirmación.
  2. Ninguna fila con error se carga a medias (todo o nada por lote, o rechazo por fila informado).
  3. Es la misma herramienta para las tres planillas, **cada una con su entrega**: las posiciones (E1, E1-IMP-05), la planilla del buscador (E2, E2-IMP-01) y la lista de precios (E3, E3-IMP-03).
  4. `importacion.ejecutar` lo tiene de arranque el **Administrador del sistema** y se suma como ajuste puntual a la persona designada; **no** va a un rol completo. La lista de precios exige además `ventas.modificar_precios`. Las hojas que no entran derecho las prepara NexoSmart.
- **Depende de:** —
- **§8:** —
- **Tamaño:** M · **Historias:** —

#### E1-IMP-07 · Importador diario del listado de ventas del sistema viejo
- **Fuente:** §10 ("mientras convivan dos bloques…"), prompt §4 ("es una feature, no una tarea manual")
- **Roles:** Adm ● (o quien se acuerde al firmar), Sup ○
- **Criterios:**
  1. Entre la E1 y la E3, **lo que se vende por el sistema viejo se descuenta del stock nuevo** con la **carga diaria del listado de ventas**. Valor inicial del listado (§10 deja el "cómo" para la firma): **"Piezas Vendidas" del sistema actual, tal como lo exportan** (pieza, marca, modelo, submodelo, oblea, ubicación, RP, tipo de stock).
  2. Cada fila se cruza con su pieza: **por oblea** primero, comparada **sin ceros a la izquierda** (como en E1-TRA-05); **sin oblea, por RP + pieza del catálogo**. Lo que **no cruza, o cruza con más de una pieza** (por ejemplo, cuatro cubiertas del mismo RP), **no se descuenta solo**: queda en una lista para resolver a mano (el mismo patrón de "pendientes de asignar" de §6.7).
  3. Idempotente por archivo y por fila: subir el mismo listado dos veces no descuenta dos veces; si una fila ya descontada desaparece del listado ("Recuperar Venta" en el sistema viejo), la pieza vuelve.
  4. Esa carga sostiene, en ese tramo, **el aviso antes de compactar** (E2): el sistema avisa si el vehículo tiene piezas ya vendidas o señadas.
  5. Se mide cuánto le lleva por día a quien lo haga (lo que se deja por escrito al firmar).
- **Depende de:** E1-STK-01, E1-IMP-04
- **§8:** — (el "cómo, quién y cuánto" se deja por escrito al firmar, §10)
- **Tamaño:** L · **Historias:** —

#### E1-IMP-08 · El día del cambio de la E1
- **Fuente:** §10 ("el día del cambio queda acordado por escrito")
- **Roles:** Adm ●, Sup ●
- **Criterios:**
  1. Queda configurado **desde qué número sigue el RP**.
  2. Ensayo completo del corte (migración + verificación de conteos) en staging antes del día real.
  3. Desde la fecha de corte no se carga nada más en el sistema viejo **para lo que ya arrancó**; ese sistema queda para consulta.
- **Depende de:** E1-IMP-03, E1-IMP-04, E1-IMP-05
- **§8:** —
- **Tamaño:** S · **Historias:** —

---

## 3. Entregas 2 y 3 — épicas e ítems con criterios resumidos

### 3.1 Entrega 2 — El trabajo del día (6 semanas)

**Aceptación (§11, textual):** *"Corren un día completo de pedidos en el sistema, en paralelo a como trabajan hoy: cada orden queda con su estado, su responsable y su cierre; ninguna se pierde; los movimientos del día generan sus remitos; y toda diferencia entre lo que bajó de la camioneta y lo que dice el sistema queda identificada y explicada dentro del sistema, con su motivo y quién la cargó."*

| Id | Título | § · Pantalla | Criterios resumidos | Roles | Depende de | §8 | Tam. | Historias |
|---|---|---|---|---|---|---|---|---|
| E2-ORD-01 | Consulta al buscador | §6.5 · C.5 *Consulta al buscador* | Hilo vendedor ↔ buscador con foto y tiempo de respuesta; le llega al buscador que corresponde, esté donde esté el vehículo; el vendedor pide el desarme o la da por cerrada; se lanza desde la consulta del mostrador | Ven ●, Bus ● | E1-STK-02 | — | M | pack bus·1-2, ven·1 |
| E2-ORD-02 | Orden de desarme: estados y encaminamiento | §6.5 · C.5 *Pedido de desarme* | Pedida → en desarme → lista, con fecha y hora; **sin aprobaciones en el medio** salvo trámite sin finalizar; se encamina sola por ubicación y área (exterior / interior), nunca a otro predio; se puede dirigir a personas puntuales; nota libre para el desarmador; queda qué pieza salió de qué vehículo; si el vehículo se mueve, la orden lo sigue; bloqueada para Caso Complicado y 08 | Ven ●, Pre ●, Bus ●, Sup ○ | E2-ORD-01, E1-CAS-13 | estados exactos y avisos; a quién le llega cada orden | L | pack ven·4, pre desarmador·1-3 |
| E2-ORD-03 | Mi trabajo de hoy (buscador y desarmador) | §6.5 · C.5 *Mi trabajo de hoy* | Misma pantalla para los dos, cada uno con lo suyo; RP, ubicación, prioridad y **condición de entrega** a la vista; "la hago" / rechazar; uso con guantes | Pre ●, Bus ● | E2-ORD-02 | orden en que aparecen las órdenes | L | pack pre desarmador·1-3, bus·3 |
| E2-ORD-04 | Rechazo con motivo obligatorio | §6.5 · C.5 *Rechazo con motivo* | Motivo obligatorio siempre; el ajuste de stock que nace del rechazo **necesita aprobación de un superior** antes de aplicarse (E1-IDE-08) y queda registrado | Pre ●, Bus ●, Sup ● | E2-ORD-03 | si exige foto, si hay que tomar antes de rechazar, quién recibe el aviso | M | pack pre desarmador·4, bus·3 |
| E2-ORD-05 | Prioridad "cliente esperando" | §6.5 | Marcar urgente con **límite por vendedor** configurable; pasarlo requiere autorización | Ven ●, Sup ● | E2-ORD-02 | valor del límite | M | pack ven·4 |
| E2-ORD-06 | Aviso de stock existente con equivalencias | §6.5 | Si ya hay una igual en el depósito, **avisa sin bloquear** y registra la decisión; tabla de **códigos de equivalencia** con rango de años, armada por el cliente y ampliable; también en el mostrador | Ven ●, Sup ● | E2-ORD-02, E2-STK-02 | cómo se arma la tabla y qué cuenta como "ya lo tenés" | L | pack ven·4 |
| E2-ORD-07 | Pedido de movimiento a las grúas | §6.5, §6.1 | Si el vehículo está donde no se desarma, la orden genera sola el pedido, con estado y responsable; la orden queda "esperando el auto" | Log ●, Ven ○ | E2-ORD-02, E1-PRE-06 | — | M | pack log·5 |
| E2-ORD-08 | Tablero de órdenes y aviso por demora | §6.5 · C.5 *Tablero de órdenes* | Cada vendedor ve las suyas y el supervisor todas, con hace cuánto está cada una; reasignar; aviso al vendedor cuando una pieza espera demasiado; muestra las que llevan tiempo sin avanzar (§12-2) | Ven ●, Sup ● | E2-ORD-02 | — | M | pack ven·5, sup·3 |
| E2-ORD-09 | Condición de entrega a la vista del desarmador | §6.5 | La condición del listado oficial (capot sin traba, etc.) se muestra en la orden al sacarla | Pre ● | E2-ORD-03, E1-TRA-01 | — | S | pack pre desarmador·1 |
| E2-ORD-10 | Aviso "llegó a tu sucursal" | §6.5 | Cuando la pieza llega a la sucursal de retiro, aviso al vendedor que la pidió; si el trámite no la habilitó, el aviso lo dice | Ven ●, Log ● | E2-STK-03 | estados y avisos de la orden | S | pack ven·5, log·4 |
| E2-ORD-11 | Desarmar con el trámite sin finalizar | §6.3, §6.5 | Mandar a desarmar una pieza no habilitada pasa por la aprobación del supervisor | Ven ●, Sup ● | E2-ORD-02, E1-TRA-14 | si el pedido se cae pasados algunos días | S | pack sup·2 |
| E2-ORD-12 | Lista de los vehículos más desarmados | §6.5 · C.10 *Panel de supervisión* | Arma sola la lista con lo cargado por vehículo; la decisión sigue siendo de supervisión | Sup ● | E2-ORD-02 | — | S | pack sup·4 |
| E2-ORD-13 | El buscador confirma la pieza sugerida al verla | §10, §6.6 | Desde la respuesta a la consulta, confirma solo esa pieza, sin frenar su trabajo | Bus ● | E2-ORD-01, E1-STK-04 | — | S | pack bus·4 |
| E2-STK-01 | Depósito: recibir, pegar la oblea y ubicar | §6.4 · C.4 *Depósito* | Dos maneras en la misma pantalla: **piezas sueltas** de distintos vehículos y **el lote de un vehículo**; la oblea se pega **cuando el trámite lo habilita** (la que el ente asignó a esa pieza); ubica en estantería; registra quién hizo cada paso | Log ● | E1-STK-05, E1-TRA-15 | — | L | pack log·1-3 |
| E2-STK-02 | Alta de pieza con o sin documentación | §6.4 | Misma pantalla para las dos: vehículo, pieza del catálogo, foto (hasta 3), estado, ubicación; sin oblea → identificada por RP; motores: incluye girarlos | Log ●, Pre ● | E2-STK-01 | escala de estado; rótulo interno impreso | M | pack log·1 |
| E2-STK-03 | Movimiento entre sucursales con remito interno automático | §6.4, §6.6 · C.4 *Movimiento entre sucursales* | Mover genera **el remito interno solo**, listo para el libro de actas; control de la camioneta de fin de día contra la lista del sistema; **en destino se confirma pieza por pieza**; lo que no llega queda como diferencia | Log ●, Adm ● | E2-STK-01 | quién arma el despacho y su remito | L | pack log·4 |
| E2-STK-04 | Control de faltantes | §6.4 · C.4 *Control de faltantes* | Registro desde el celular con motivo y foto si corresponde; corregir ubicación o dar de baja; toda diferencia **identificada y explicada** con motivo y quién la cargó | Bus ●, Log ●, Sup ● | E2-STK-03 | — | M | pack bus·5, sup·6 |
| E2-STK-05 | Compactación | §6.4 · C.4 *Compactación y chatarra* · D-308, D-079, D-150 | Lista de **candidatos** con detalle (pedidas, vendidas, en depósito, faltantes); marcar **listo para compactar** con permiso (de arranque **Supervisión y dirección** + ajuste puntual a quien organiza los movimientos; **no** el rol Depósito y logística completo, que incluye a los choferes); **solo un vehículo dado de baja** = con su baja registral hecha (ya no está a nombre del titular); **no libera el lugar** hasta que se lo llevan; trámite de piezas sin finalizar → autorización; muestra señadas / comprometidas / órdenes abiertas **de lo que sigue puesto** y pide autorización; **compactar directo desde el patio** junto a "desarmar", con "¿está seguro?" + motivo obligatorio; constancia → histórico salvo pendientes; en el tramo E1–E3 el aviso se apoya en el importador diario | Sup ●, Log ●, Pre ● | E2-STK-01, E1-IMP-07, E1-IDE-08 | orden entre marcar, constancia y venta de chatarra | L | pack log·6, sup·4 |
| E2-STK-06 | Vehículo partido: chasis y cabina | §6.4 · D-281, D-288, D-307 | **Un solo RP**, dos estructuras con **ubicación propia**; cabina solo en camioneta y camión, con sus piezas identificadas una por una; el chasis ocupa un lugar del depósito; piezas del vehículo en **tres grupos** (sueltas, chasis, cabina); lo que queda puesto en el chasis se mueve y se compacta con él | Log ●, Ven ○ | E2-STK-01, E2-STK-05 | cómo se ven en el depósito y desde dónde se ubica cada parte | L | — |
| E2-STK-07 | Políticas de oblea en el depósito | §6.3 | Oblea perdida después de asignar → la pieza queda en el vehículo "solo para venta directa"; oblea pegada en la pieza equivocada → se corrige en la pieza; nunca se reasigna | Log ●, Adm ● | E2-STK-01, E1-TRA-11 | política de oblea equivocada / perdida | S | — |
| E2-CAS-01 | Pantalla de logística completa | §6.1 · D-289, D-305 | Suma a lo de la E1: **pedidos a las grúas** con estado y responsable, **cuánto le queda por desarmar** a cada vehículo, y **desde ahí se lo manda al desarme de interior** (con el pedido a las grúas si hace falta) **o a compactar** (mandar a desarmar y compactar desde ahí: Supervisión y dirección + ajuste puntual, igual que en E2-STK-05); la lista de los más desarmados vive acá y en E2-ORD-12, y el panel de la E3 la reutiliza | Log ●, Sup ● | E1-CAS-16, E2-ORD-07, E2-ORD-12, E2-STK-05 | cómo se agrupa; cómo se planifica qué pasa al interior y qué permiso lo habilita | M | pack log·5 |
| E2-IMP-01 | Carga de la planilla del buscador | §10, §11 | Entra **con la E2**, con la herramienta de importación (E1-IMP-06); informe de errores; la corre el Administrador del sistema o la persona designada por ajuste puntual | Sis ●, Bus ○ | E1-IMP-06, E2-ORD-03 | — | M | H-SIS-16 |
| E2-IDE-01 | Autorizaciones de la E2 enchufadas al mecanismo común | §6.5 | Pasar el límite de prioridad, ajuste por rechazo, desarmar con trámite sin finalizar, compactar con pendientes: todas por E1-IDE-08, configurables, con traza | Sup ● | E1-IDE-08 | — | S | pack sup·2 |

### 3.2 Entrega 3 — La venta y el cierre (9 semanas, final)

**Aceptación (§11, textual):** *"Facturan un día completo contra el entorno de homologación de ARCA (sin valor fiscal) y, con el visto bueno de ustedes, el primer día real ya en producción: la venta se carga una vez y de ahí salen el cobro, la factura con su CAE y el renglón con el RP y la oblea; el libro de ventas de ese día sale listo para imprimir, sin retoques a mano; y la carga acordada en el plan está completa."* **No se acepta por silencio: la firma el cliente.**

| Id | Título | § · Pantalla | Criterios resumidos | Roles | Depende de | §8 | Tam. | Historias |
|---|---|---|---|---|---|---|---|---|
| **Ventas** | | | | | | | | |
| E3-VEN-01 | Nueva venta con piezas con y sin documentación | §6.6 · C.6 *Nueva venta* | Busca piezas, completa RP y oblea, pone precio y envía a facturación ("enviar / pedir seña / tomar seña"); dos secciones (sin documentación: cantidad, repuesto, precio); alta de cliente en el momento **con aviso de duplicado**; borrador guardado, imprimible o enviable como cotización simple | Ven ● | E1-STK-02, E3-VEN-10 | diseño de la pantalla | L | pack ven·3, ·6 |
| E3-VEN-02 | Renglón sujeto a consulta | §6.6 | Renglón "a la espera de la consulta" no frena el resto; se confirma con precio o se da de baja sobre la misma venta | Ven ●, Bus ● | E3-VEN-01, E2-ORD-01 | — | M | — |
| E3-VEN-03 | El vendedor ve el estado del cobro | §6.6 | Seña pedida / cobrada por la caja; transferencia **pendiente de acreditar** hasta que administración la confirma (nunca sola) | Ven ●, Adm ● | E3-FAC-01 | — | M | — |
| E3-VEN-04 | Vender una pieza de otra sucursal | §6.6 | Se elige dónde retira el cliente; si es otra sucursal viaja con remito interno automático y el vendedor ve cuándo llegó; sin reparto a domicilio | Ven ●, Log ● | E3-VEN-01, E2-STK-03 | — | M | — |
| E3-VEN-05 | Consulta del cliente como borrador | §6.6 | Desde la misma búsqueda de stock, la pieza y opcionalmente nombre y teléfono; se encuentra por pieza o cliente; sobre ese borrador se cierra la venta, se pide el desarme o se consulta al buscador; acceso propio desde el inicio y desde ventas | Ven ● | E1-STK-02 | cómo se registra y se encuentra | M | pack ven·2 |
| E3-VEN-06 | Seña y reserva según la política | §6.6 · C.6 *Seña y reserva* | La seña queda **tomada cuando la caja la cobra** (el vendedor solo la **pide**; mientras está "pedida" la pieza no queda reservada); con transferencia queda tomada pero **pendiente de acreditar** hasta que administración la confirma, nunca sola; la reserva y la marca de desarme corren **desde que se toma**, no al pedir. Por producto: < $100.000 completo, ≥ $100.000 seña (monto o %) — valores configurables; reserva **15 días corridos**; reservada a nombre del cliente y visible a todos; vence → disponible; el reloj no corre si espera la habilitación; fuera de política con autorización; señas por vencer en el inicio del vendedor; saldo al despachar; devolución contra el mismo comprobante | Ven ●, Fac ●, Sup ● | E3-VEN-01, E3-FAC-01 | seña vencida; cómo revisa supervisión las señas | L | pack ven·3 |
| E3-VEN-07 | La seña pone en marcha el desarme | §6.6 | Al **tomar** la seña (cobro en caja), la orden queda marcada ("señada" o la palabra que elijan) y el desarmador lo ve; si no compra, la pieza pasa a stock | Ven ●, Pre ○ | E3-VEN-06, E2-ORD-02 | — | S | pack ven·4 |
| E3-VEN-08 | Aviso de orden de desarme sin seña | §6.6 · D-283 | Aviso al mando medio / supervisor con vendedor, producto y cliente; **no se emite si el cliente tiene cuenta corriente** | Sup ●, Ven ○ | E3-VEN-07, E3-FAC-09 | a quién llega | S | — |
| E3-VEN-09 | Dos vendedores con el mismo cliente | §6.6 | Muestra quién tiene la gestión y desde cuándo; deja seguir y registra; reconoce por ficha (nombre, teléfono, CUIT) o teléfono si está | Ven ● | E3-VEN-01 | — | S | — |
| E3-VEN-10 | Lista de precios | §6.6 · C.6 *Lista de precios* | Por tipo de pieza, marca, modelo (versión y combustible) y año, **año por año o por rango**; variantes de una misma pieza; la pestaña del Excel es solo una agrupación, no la clave; fecha de carga y **aviso de precio desactualizado**; modificar es un permiso; mismo precio en todas las sucursales; sin aumentos parejos | Ven ○, Sup ● | E1-TRA-01 | cómo se ordenan las variantes | L | pack ven (ojo) |
| E3-VEN-11 | Pieza sin precio | §6.6 | El vendedor **pide** el precio desde la venta (no lo carga); **lo carga quien tiene `ventas.modificar_precios`** (mando medio de Ventas y quienes arman la lista, por ajuste) y queda con su especificación completa (modelo, versión, año); el mostrador muestra "sin precio sugerido" sin bloquear | Ven ●, Sup ● | E3-VEN-10 | — | S | — |
| E3-VEN-12 | Precio sugerido en la consulta del mostrador | §6.4 | El precio aparece en la consulta para quien tiene el permiso | Ven ● | E3-VEN-10, E1-STK-02 | — | S | pack ven·1 |
| E3-VEN-13 | Señar una pieza a confirmar o con el trámite sin finalizar | §6.3, §6.6 | Pieza a confirmar: avisa y sigue (queda quién siguió); trámite sin finalizar: aprobación del supervisor; no se factura ni entrega sin habilitación | Ven ●, Sup ● | E3-VEN-06, E1-TRA-14 | — | S | pack sup·2 |
| **Facturacion** | | | | | | | | |
| E3-FAC-01 | Factura electrónica conectada con ARCA | §6.7 · C.7 *Cobro y facturación* | Factura A, B y nota de crédito con CAE; **si ARCA no responde**, venta y cobro se registran, la pieza se entrega con remito, el comprobante queda en **pendientes**, reintenta solo y avisa; **nunca facturado dos veces** (clave de operación); homologación antes de producción. **Se emite por la API de Cuonti (ADR-005)**, mandando siempre el `punto_venta` de la caja que cobra; la NC de una devolución va por renglones (una por pieza) | Fac ● | E1-IDE-03, E3-FAC-15 | — | XL | pack fac·1-3 |
| E3-FAC-02 | El renglón: RP en el código, oblea y RP en la descripción | §6.7 · D-306, D-058 | Código = RP; descripción = nombre + oblea (RUDAC) + RP (+ certificado de baja y número de 04D / IPV cuando corresponde), **automático**; sin documentación: nombre + RP; bonificación por renglón | Fac ● | E3-FAC-01 | límite de la bonificación y quién la aprueba | M | pack fac·3 |
| E3-FAC-03 | Comprobante interno de respaldo; registrado y facturado cruzados | §6.7 | En cada operación se elige factura ARCA o comprobante interno; toda venta queda registrada; venta ↔ comprobante vinculados en los dos sentidos | Fac ● | E3-FAC-01 | — | M | pack fac·3 |
| E3-FAC-04 | Piezas con documentación pendientes de facturar | §6.7 · D-309, D-304 | Lista con oblea, RP y venta de origen; al facturarse queda **en qué comprobante ARCA se facturó cada una**; **cada oblea solo en el renglón de su propia pieza** (test negativo: no se puede poner la oblea de una pieza en el renglón de otra) | Fac ●, Adm ○ | E3-FAC-03 | — | M | — |
| E3-FAC-05 | Remito de entrega y facturación parcial | §6.7 · C.7 *Remito de entrega* | Remito con piezas, RP y oblea; contra él se factura **el total, un %, un monto o los renglones** elegidos; registra la fecha de entrega (corre la garantía) | Fac ● | E3-FAC-01 | — | L | pack fac·4 |
| E3-FAC-06 | Puntos de venta y caja por sucursal | §6.7 | Puntos de venta sin límite fijado; cada cajero factura lo de su sucursal y **consulta las operaciones de las otras** | Fac ● | E3-FAC-15 | — | M | pack fac (ojo) |
| E3-FAC-07 | Medios y condición de pago | §6.7 | Contado, transferencia, crédito, débito, cheque físico y electrónico, cuenta corriente, Mercado Pago, pagaré; uno o varios por venta con su importe, plazo, vencimiento y **recargo de tarjeta calculado**; **invariante 7 — avisa, no bloquea** (§6.7: "avisar antes de emitir. Qué se factura y cómo sigue siendo decisión de Aval"): antes de emitir, si lo facturado de la venta (acumulado en todos sus comprobantes) queda por debajo de lo cobrado con medios que documentan, **muestra la diferencia y exige confirmarla**; queda registrado **quién confirmó, cuándo y por cuánto**; sin confirmación no se emite; **no** pide autorización de un superior y **no** hay bloqueo en la base; la facturación parcial (E3-FAC-05) sigue siendo legítima; sin cuotas | Fac ● | E3-FAC-01 | — | L | pack fac·2 |
| E3-FAC-08 | Concepto de lo que no va al comprobante | §6.7 · D-301 | Lista corta editable; queda cuánto y en concepto de qué | Fac ● | E3-FAC-03 | lista de conceptos | S | — |
| E3-FAC-09 | Cuenta corriente de clientes | §6.7 · C.7 *Cuenta corriente* | Saldos, pagos y recibos | Fac ● | E3-FAC-01 | límite por cliente y qué pasa si se supera | L | pack fac·5 |
| E3-FAC-10 | Notas de crédito | §6.7 · C.7 *Nota de crédito* | Encadenada al comprobante original; la pieza vuelve al stock con su oblea y su historia | Fac ● | E3-FAC-01 | — | M | pack fac·5 |
| E3-FAC-11 | No se factura ni se entrega sin habilitación | §6.3 | Bloqueo en el backend para piezas pendientes de habilitación | Fac ● | E1-TRA-14 | — | S | pack fac (ojo) |
| E3-FAC-12 | Cierre de caja del día | §6.7 | Por cajero y sucursal, abierto por medio de pago con el detalle detrás; se imprime; diferencia registrada con comentario y quién cerró; supervisión ve todos | Fac ●, Sup ○ | E3-FAC-07 | contra qué se controla cada medio y qué pasa con una diferencia | M | — |
| E3-FAC-13 | Conciliación de lo que entra al banco | §6.7 | Administración sube el extracto; cruza solo por importe y nombre, CUIT o documento; lo no reconocido queda **pendiente de asignar**; **la acreditación la confirma administración**, nunca sola; Mercado Pago directo se **evalúa** (no comprometido) | Adm ●, Fac ● | E3-FAC-07 | cuentas, formatos y tolerancia | L | — |
| E3-FAC-14 | Gastos generales | §6.7 | Fecha, concepto de lista, importe, medio de pago, comprobante adjunto; exportables; sin plan de cuentas | Adm ● | — | lista de conceptos | S | — |
| E3-FAC-15 | Más de una razón social | §6.7 | Cada una con datos fiscales, certificado ARCA y puntos de venta propios; comprobantes, libros y reportes por una o todas; sin retenciones | Sis ●, Fac ○ | — | — | M | — |
| E3-FAC-16 | Venta del vehículo entero | §6.1 · D-291 | La arma **Administración** (lleva el circuito de los 08 y esa facturación, cuenta corriente y cobros aparte del desarmadero), con un casillero propio `ventas.vehiculo_entero`; el vendedor de mostrador **no** la tiene de arranque. Como cualquier venta, con el vehículo como renglón (marca, modelo, año, dominio, certificado de baja si corresponde); el comprobante sale por el circuito normal de facturación: ARCA, remito y cuenta corriente con el plazo pactado | Adm ●, Fac ● | E3-FAC-05, E3-FAC-09 | — | M | H-ADM-38, H-VEN-28 |
| E3-FAC-17 | Venta de chatarra | §6.4 | Una venta más con su comprobante, incluida la facturación a la compactadora | Fac ●, Sup ○ | E2-STK-05, E3-FAC-01 | orden entre marcar, constancia y venta | S | — |
| **Posventa** | | | | | | | | |
| E3-POS-01 | Garantías vigentes | §6.8 · C.8 *Garantías vigentes* | Motores y cajas 30 días corridos, generales 15 (configurables), desde la entrega o el retiro registrados; días restantes a la vista | Ven ●, Fac ● | E3-FAC-05 | segundo control al despachar motores | M | — |
| E3-POS-02 | Condiciones de la garantía | §6.8 | Las del cliente, cargadas, a la vista en la venta e imprimibles con el comprobante | Ven ○, Fac ○ | E3-POS-01 | — | S | — |
| E3-POS-03 | Reclamo con su recorrido | §6.8 · C.8 *Reclamo* | El vendedor decide si entra; cuándo, quién, cuánto llevó y cómo terminó; deriva a facturación para NC y devolución; el mando medio revisa los de alto valor | Ven ●, Fac ●, Sup ● | E3-POS-01, E3-FAC-10 | desde qué valor revisa el mando medio | L | pack ven·6, sup·5 |
| E3-POS-04 | Cambio de pieza | §6.8 · D-268 | NC por la que vuelve + factura por la nueva; si la nueva no está desarmada, entra al pedido de desarme; el resuelto en el mostrador **también se carga en el panel**, distinguido | Ven ●, Fac ● | E3-POS-03 | cómo queda un cambio resuelto en el mostrador; quién lo da de alta | M | pack ven·6 |
| E3-POS-05 | Devolución o cambio sin reclamo previo | §6.8 | En el mismo panel, **motivo obligatorio**; NC y factura de reemplazo; por encima de un importe configurable aprueba un superior | Ven ●, Sup ● | E3-POS-03 | — | M | — |
| E3-POS-06 | La pieza que vuelve | §6.8 | Conserva oblea y número, registra que volvió y por qué; se revende o va a compactación (facturada a la compactadora) | Log ●, Fac ● | E3-POS-03 | — | S | — |
| E3-POS-07 | Conformidad de la entrega | §6.8 · D-285, D-287 | La toma **la caja que entrega**, sobre el remito de entrega; si la pieza **se despacha**, la toma quien la despacha (Depósito y logística); firma en pantalla (trazo con fecha y quién la tomó) **o** adjunto en papel; el sistema captura y guarda, sin prometer valor legal | Fac ●, Log ●, Ven ○ | E3-FAC-05 | en qué momento se pide la firma y qué se guarda (valor inicial: al cerrar la entrega del remito, opcional frente al adjunto) | M | — |
| **Libros** | | | | | | | | |
| E3-LIB-01 | Libro de ventas | §6.9 · C.9 | Columnas exactas (comprobante · razón social · detalle de piezas); Excel real e impresión paginada para el libro de actas; por razón social o todas | Adm ● | E3-FAC-01 | — | M | pack adm·6 |
| E3-LIB-02 | Libro de remitos internos | §6.9 | Número · razón social · detalle, desde los remitos de la E2 | Adm ● | E2-STK-03 | — | M | pack adm·6 |
| E3-LIB-03 | Libro de compras | §6.9 | Dominio · certificado de baja · detalle del vehículo, desde las facturas del proveedor de la E1 | Adm ● | E1-CAS-09 | — | M | pack adm·6 |
| E3-LIB-04 | Archivo consultable | §6.9 | Comprobantes, remitos, planillas del trámite y libros archivados y consultables para una inspección | Adm ●, Sup ○ | E3-LIB-01 | — | M | — |
| **Panel** | | | | | | | | |
| E3-PAN-01 | Panel por niveles | §6.10 · C.10 | Pocos indicadores en la portada, detalle por módulo, escalonado (mando medio: su área; dirección: por sector y mando medio, vendidas y desarmadas por día y mes con comparativas, ingresados, órdenes enviadas vs. desarmadas); repite las listas de más desarmados y de candidatos a compactar, que viven en la E2 | Sup ● | E2-ORD-02, E3-VEN-01 | lista definitiva de indicadores | L | pack sup·1 |
| E3-PAN-02 | Cuánto tarda cada orden | §6.10 | Desde que se pide hasta lista, con promedio por sector | Sup ● | E2-ORD-02 | — | M | pack sup·1 |
| E3-PAN-03 | Desempeño por vendedor | §6.10 | Ventas, importe y cantidad de clientes con compra | Sup ● | E3-VEN-01 | — | M | — |
| E3-PAN-04 | Consultas que terminaron en venta | §6.10 · D-286 | El cociente sobre las consultas registradas; sin presupuesto formal ni tasa de cierre por vendedor | Sup ● | E3-VEN-05 | — | S | — |
| E3-PAN-05 | Exportar a Excel cualquier listado | §6.10 | Eligiendo filas y orden; componente común que ya usa el registro de actividad desde la E1 | todos ● | E1-IDE-05 | — | M | — |
| **Casos08 (cierre)** | | | | | | | | |
| E3-C08-01 | Salida del 08: venta, factura de salida y baja o cambio | §6.11 ("la salida") | Factura de salida **obligatoria** si estuvo a nombre de Aval o entró con factura o autofactura; venta como vehículo entero, armada por Administración (E3-FAC-16); baja o cambio impositivo; caso cerrado con todos sus comprobantes | Adm ●, Fac ● | E3-FAC-16, E1-C08-04 | si la autofactura pasa a emitirse desde el sistema | M | — |
| E3-C08-02 | Quién paga el mantenimiento | §6.11 | Vendido → a la **cuenta corriente del cliente**, a facturación o con remito; no vendido → lo absorbe la empresa, visible como costo del vehículo parado | Adm ●, Fac ● | E1-C08-06, E3-FAC-09 | interés por lo adelantado; facturación o remito | L | — |
| E3-C08-03 | 08 antieconómico: sale por piezas | §6.11 | No lleva factura de salida del vehículo ni genera cuenta corriente al cliente | Adm ● | E1-C08-08 | — | S | — |
| E3-C08-04 | Comprobante del ingreso en el camino corto | §6.11 | El que se acuerde con el cliente | Adm ●, Fac ● | E1-C08-02, E3-FAC-03 | qué comprobante se emite | S | — |
| **Importacion (E3)** | | | | | | | | |
| E3-IMP-01 | Clientes | §10 | Más de 7.000, migrados automáticamente, con detección de duplicados | Fac ○ | E1-IMP-06 | — | L | — |
| E3-IMP-02 | Saldos de cuenta corriente | §10 | Saldos a la fecha de corte de la E3; el detalle anterior queda en el sistema viejo | Fac ○ | E3-FAC-09, E3-IMP-01 | — | M | — |
| E3-IMP-03 | Lista de precios | §10 | Entra **con la E3**; la corre quien tenga `importacion.ejecutar` **y** `ventas.modificar_precios`; la mayoría de las hojas directo; Carrocería, Llantas y Cortes con trabajo previo nuestro (puede requerir preguntar valores puntuales); las ~78 piezas sin precio siguen el camino "pieza sin precio" (E3-VEN-11) | Sis ●, Sup ○ | E3-VEN-10, E1-IMP-06 | — | L | — |
| E3-IMP-04 | Ventas con garantía vigente | §10 | Comprobante, cliente y piezas, para atender un reclamo | Ven ○, Fac ○ | E3-POS-01 | — | M | — |
| E3-IMP-05 | Día del cambio de la E3 | §10 | Desde qué número sigue cada punto de venta; casos a mitad de trámite; corte del importador diario de ventas (deja de hacer falta) | Adm ●, Fac ● | E3-FAC-06, E1-IMP-07 | — | S | — |
| **Identidad (E3)** | | | | | | | | |
| E3-IDE-01 | Autorizaciones de la E3 enchufadas al mecanismo común | §6.5, §6.6, §6.8 | Seña fuera de política, señar con trámite sin finalizar, devolución por encima del importe: todas por E1-IDE-08 | Sup ● | E1-IDE-08 | — | S | pack sup·2 |

---

## 4. Orden de construcción de la Entrega 1 y estimación contra el plazo

### 4.1 Orden sugerido (por dependencias)

| Tramo | Línea A — Identidad y transversal | Línea B — Casos | Línea C — Tramites | Línea D — Predio y Stock | Línea E — Importacion |
|---|---|---|---|---|---|
| **Antes de la conformidad** (si Juani lo autoriza, ver R0) | IDE-01, IDE-03, IDE-09 | CAS-01 | TRA-01; prueba de lectura de PDF reales (base de TRA-05) | PRE-01, STK-01 (modelo) | IMP-06, ensayo de lectura del sistema actual |
| **Semana 1** | IDE-02, IDE-04, IDE-08, AVI-01, AVI-02 | CAS-02, CAS-03, CAS-05, CAS-06 | TRA-02, TRA-04, **TRA-05** (XL, camino crítico) | PRE-02, PRE-09 (base fuera de línea) | IMP-01, IMP-02 |
| **Semana 2** | IDE-05, IDE-06, IDE-07, AVI-03 | CAS-04, CAS-07, CAS-08, CAS-09, CAS-10, CAS-11 | TRA-03, TRA-06, TRA-07, TRA-08, TRA-09, TRA-11 | PRE-03, PRE-04, PRE-05, PRE-06, PRE-07 | **IMP-03** (XL) |
| **Semana 3** | puerta de staging por módulo, QC de la E1 | CAS-12…16, C08-01…08 | TRA-10, TRA-12…15 | **STK-02** (XL), STK-03, STK-04, STK-05, PRE-08, PRE-10 | IMP-04, IMP-05, IMP-08 |
| **Ventana de prueba (10 días hábiles)** | correcciones que impiden operar | — | — | — | **IMP-07** (importador diario): tiene que estar antes de que la E1 pase a uso diario, no antes de la prueba |

Razones del orden: Identidad y parámetros primero (todo endpoint necesita la matriz de permisos y la configuración); Casos antes que Tramites (el trámite cuelga del caso); el catálogo (TRA-01) antes que la recepción y la planilla (las dos proponen piezas del catálogo); Predio antes que Stock (la pieza puesta apunta a la zona y el sector); la consulta del mostrador al final porque lee de todo lo anterior; la importación corre en paralelo desde el día uno porque su riesgo es el dato real, no el código.

**Camino crítico de la prueba de aceptación** (los diez vehículos): IDE-01/03 → CAS-01/02/05 → TRA-01 → TRA-05 → PRE-01/02/03 → STK-01/02, más IMP-03/04/05 para "el stock acordado ya está cargado".

### 4.2 Estimación contra las 3 semanas

> ✅ **Decisión de Juani (18-dic-2026):** la Entrega 1 se mantiene en **3 semanas**. Lo que no llegue a pulirse se trabaja en el período de **adaptación y mejora** que sigue a la semana 3, sin recortar alcance. Los recortes de 4.4 quedan como referencia, no se aplican.

- **Esfuerzo de la E1:** 74 ítems ≈ **90 días-línea** (18 S, 37 M, 16 L, 3 XL).
- **Capacidad en 15 días hábiles**, reservando el 20 % para la puerta de staging por módulo, el QC, la capacitación y las correcciones de la prueba:

| Líneas en paralelo | Capacidad | Semanas que haría falta para 90 |
|---|---|---|
| 3 | 36 | ≈ 7,5 |
| 4 | 48 | ≈ 5,6 |
| 5 (una por columna de 4.1) | 60 | ≈ 4,5 |

🔴 **Con lo que sabemos hoy, la Entrega 1 completa no entra en 3 semanas.** Ni con cinco líneas. La cifra se recalibra con la velocidad real de los primeros diez ítems; si la velocidad sale el doble de lo estimado, entra justo con cinco líneas y sin margen.

### 4.3 Riesgos de plazo de la Entrega 1

| # | Riesgo | Señal temprana | Impacto |
|---|---|---|---|
| 1 | La planilla del ente (TRA-05) no se lee bien: PDF escaneados, varias hojas, cinco grafías del mismo número | Tasa de lectura < 95 % con los PDF reales en el tramo previo | Bloquea la prueba de aceptación ("las piezas quedan cargadas solas") |
| 2 | La migración (IMP-03/04/05) trae datos sucios: obleas duplicadas, ubicaciones en texto libre, casos sin RP | Informe de la primera corrida con > 5 % de filas rechazadas | Bloquea "el stock acordado ya está cargado" |
| 3 | El plan de carga del predio llega tarde (depende de Aval) | Sin plan firmado al final de la semana 1 | La fecha de la E1 se corre (§11: no se da por incumplida) |
| 4 | La consulta del mostrador no contesta en segundos | p95 > 2 s con volumen real en staging | §12 criterio 1 |
| 5 | La recepción pasa de 5 minutos con guantes | Primera prueba en el predio | Impide operar |
| 6 | El circuito de los 08 (8 ítems, ≈ 10 días-línea) no tiene boceto y se diseña en la entrega | Diseño sin validar al empezar la semana 2 | Se come la semana 3 |
| 7 | La puerta de roles en paralelo exige una base por runner y datos por rol antes de la primera subida | Sin `matriz-roles-modulos.md` ni bases e2e al cerrar el Sprint 0 | Ningún módulo sube a staging |

### 4.4 Recortes propuestos si el plazo peligra (para Juani; los que cambian lo que recibe el cliente van a Maxi para los plazos)

Ninguno saca alcance de la Etapa 1: **mueven cuándo llega**. Nada se entrega a medias en silencio: lo que se mueva se dice por escrito antes de la fecha.

| # | Propuesta | Ahorra en la ventana de 3 semanas | ¿Cambia lo que recibe el cliente en la E1? |
|---|---|---|---|
| **R0** | **Arrancar el núcleo apenas Juani apruebe arquitectura y modelo, sin esperar la conformidad** (Identidad, catálogo, lectura de PDF, modelo de pieza, herramienta de importación). Cada semana previa vale ≈ 16–20 días-línea con 4–5 líneas. Riesgo: si la firma trae cambios, se rehace esa parte (entra como decisión nueva). | 16–20 por semana | No |
| **R1** | El **importador diario de ventas (IMP-07)** y el **día del cambio (IMP-08)** se terminan en la **ventana de prueba** de la E1: la prueba de aceptación no los usa, pero la puesta en uso diario sí. | 2,5 | No |
| **R2** | **Los 08 en la E1 = el caso, la lista, la decisión de factura, la espera y el camino largo** (C08-01/02/03/08). Los **trámites impositivos, la exención, estadía y flota, el mantenimiento y la denuncia de venta** (C08-04/05/06/07) se entregan **con la E2**. §11 dice "arrancan en la Entrega 1 —su caso, sus trámites y su seguimiento—" (D-303): esto es mover "sus trámites" a la semana 6. **Contradice §11: solo vale con acuerdo escrito de Aval al firmar**; sin ese acuerdo, C08-04…07 van en la E1. | 5,5 | **Sí** → Juani y **acuerdo escrito de Aval** |
| **R3** | **Órdenes de pago multi-factura (CAS-10) y reclamo automático de la factura faltante (CAS-11)** pasan a la E2. Lo que mide §12 criterio 7 (impagos y sin factura a la vista, CAS-09) **se queda** en la E1. | 2 | **Sí** (son del sector compras, que D-303 puso en la E1) → Juani |
| **R4** | **Carga por voz (PRE-10)** a la E2: el documento ya dice "se prueba con ustedes en el predio durante las primeras entregas"; la alternativa de foto y texto corto está desde la E1. | 1 | No |
| **R5** | **Control del catálogo en la baja digital (TRA-12)** a la E2: su mecanismo se cierra con el cliente antes de construirlo (§8), así que no puede empezar el día uno. | 1 | Marginal |
| **R6** | **Pantalla de logística (CAS-16)** entera a la E2: la mitad de sus acciones son de la E2. Los traslados y bateas siguen en la E1 en la ficha del caso. **Contradice §7 punto 1 y §11 (D-303), que la ponen en el caso de la E1**: el documento ya resuelve la parte de la E2 con el criterio de §6.4 "cada una de esas acciones se habilita con la entrega de su módulo" (E1-CAS-16 → E2-CAS-01). **Solo vale con acuerdo escrito de Aval.** | 1 | **Sí** → Juani y **acuerdo escrito de Aval** |

Con **R0 (una semana) + R1…R6** y **cinco líneas**: 90 − 13 = 77 días-línea contra 60 + 20 = 80 → **entra, sin margen** (con la salvedad de que R2 y R6 solo se aplican con acuerdo escrito de Aval; sin él, esos 6,5 días-línea se quedan en la E1). Lo que se mueve (≈ 10,5) cae en la E2, que es la más liviana: 26,5 + 10,5 + los adelantos de la E3 (≈ 10) ≈ 47, dentro de su capacidad con 4 líneas (48). Sin R0, la recomendación es que **Maxi confirme al firmar un plazo de 5 semanas para la E1** (el número de semanas se fija con la propuesta de trabajo, §11 y D-303) en lugar de prometer 3 y correrlo después.

### 4.5 La Entrega 3 (la más riesgosa): qué se adelanta y qué se recorta

- **Esfuerzo:** 56 ítems ≈ **62,5 días-línea** en la ventana de las semanas 7 a 9 (capacidad 48 con 4 líneas, 60 con 5). La E2 es la más liviana (≈ 26,5) y es donde conviene adelantar.
- **Se puede adelantar sin romper el alcance de cada entrega** (se construye antes y **se habilita en la E3**; el cliente no ve nada nuevo antes de tiempo):

| Qué | Cuándo | Por qué no rompe el alcance |
|---|---|---|
| Integración con la API de Cuonti (E3-FAC-01) contra su sandbox: cuenta por razón social, emisión, webhook y reconciliación (ADR-005). No se programa ARCA: ya lo resuelve Cuonti | E1–E2 | Es infraestructura interna; no hay pantalla |
| Razones sociales y puntos de venta como modelo (E3-FAC-15) | E1 | La E1 ya registra facturas del proveedor; nadie factura hasta la E3 |
| Motor de libros: impresión paginada + Excel real (E3-LIB-01…04) | E2 | El libro de compras sale de datos de la E1 y el de remitos de la E2; se publica en la E3 |
| Exportar cualquier listado a Excel (E3-PAN-05) | E1 | El registro de actividad ya exige exportar (§5.2) |
| Preparación de la lista de precios (las tres hojas con trabajo) y ensayos de migración de clientes | E2 | Trabajo nuestro sobre copias locales; se carga en la E3 |
| Lista de precios como modelo (E3-VEN-10) | E2 | Las equivalencias de la E2 usan rangos de años parecidos (§8) |
| Captura de firma en pantalla (E3-POS-07) | E2 | Componente; se usa en la entrega de la E3 |

  Adelantar eso saca ≈ 10 días-línea de la ventana de la E3 → ≈ 52,5: entra con 5 líneas, no con 4.
- **Recorte propuesto si la E3 peligra:** el **cierre de caja, la conciliación y los gastos generales** (E3-FAC-12/13/14, ≈ 3,5) se terminan **dentro de los 10 días hábiles de prueba de la E3**; ARCA, ventas, cuenta corriente, libros y garantías —lo que mide la aceptación— no se tocan. La E3 sigue siendo la última y **no se acepta por silencio**, así que el cliente firma con todo adentro. Cambia lo que recibe el día de la entrega → **Juani, y Maxi por el plazo**.
- **Fuera de discusión en cualquier recorte:** la conexión directa de Mercado Pago (no está comprometida: "evaluamos") y la autofactura electrónica (solo si se confirma que el comprobante la admite, §8) no se cuentan como alcance a recortar porque no son compromiso.

---

## 5. Matriz §12 — los 8 criterios de resultado

| # | Criterio (textual, §12) | Ítems que lo cumplen |
|---|---|---|
| 1 | El **"¿lo tenés?" se responde en segundos** desde el mostrador, con ubicación y estado — y con la foto de la pieza cuando esté cargada. | E1-STK-02, E1-STK-01, E1-STK-03, E1-PRE-03, E1-TRA-05, E1-IMP-04, E1-IMP-05, E1-STK-04, E2-ORD-13, E2-STK-02 |
| 2 | **Ninguna orden de desarme se pasa de largo**: todas tienen estado, responsable y aviso, y el sistema muestra las que llevan tiempo sin avanzar. | E2-ORD-02, E2-ORD-03, E2-ORD-04, E2-ORD-08, E2-ORD-10, E1-AVI-01, E3-PAN-02 |
| 3 | **Cada pieza con documentación sale con su RP y su oblea impresos en el comprobante sin que nadie los escriba a mano.** | E3-FAC-02, E3-FAC-04, E3-FAC-05, E1-TRA-05, E1-STK-01 |
| 4 | **Los libros de actas salen del sistema listos para imprimir**, sin armado manual. | E3-LIB-01, E3-LIB-02, E3-LIB-03, E3-LIB-04, E1-CAS-09, E2-STK-03 |
| 5 | **La gestión ante el ente está siempre a la vista**: qué bajas esperan aprobación y cuánto tiempo lleva cada una sin avanzar. | E1-TRA-07, E1-TRA-04, E1-TRA-08, E1-TRA-09 |
| 6 | **Cada operación se carga una sola vez**: de esa única carga salen la venta, el cobro, la factura y el libro, sin re-tipear en otro sistema ni en planillas. | E3-VEN-01, E3-FAC-01, E3-FAC-03, E3-FAC-05, E3-LIB-01, E2-STK-03 |
| 7 | **El sistema muestra en todo momento qué vehículos están impagos o sin su factura cargada.** | E1-CAS-09, E1-CAS-11, E1-CAS-10 |
| 8 | El sistema **mantiene el stock con su ubicación** a partir de lo que se carga en la recepción y en el desarme, y deja de depender de la memoria de las personas. | E1-PRE-02, E1-PRE-03, E1-STK-01, E1-PRE-06, E1-IMP-07, E2-ORD-02, E2-STK-01, E2-STK-03, E2-STK-04 |

Si se aplica R3, el criterio 7 se sigue cumpliendo en la E1 con E1-CAS-09. R2 y R6 no tocan ningún criterio de §12, pero cambian lo que §11 promete para la E1 (los trámites de los 08 y la pantalla de logística, D-303): **solo se aplican con acuerdo escrito de Aval**; la pantalla de logística sigue el criterio §6.4 "cada acción se habilita con la entrega de su módulo".

---

## 6. Lo que depende de Aval (§11)

Se deja por escrito al firmar. Si se atrasa, **se corre esa entrega, no se da por incumplida** (§11).

| Qué | Para qué | Pega en | Fecha límite propuesta (desde la conformidad) |
|---|---|---|---|
| **Plan de carga del predio**: cuántos vehículos, con cuánta gente y en qué semanas | Define el mínimo cargado para aceptar la E1 (E1-IMP-05, E1-STK-04) | **E1** | Al firmar; a más tardar fin de la semana 1 |
| Copia del sistema actual y de las planillas (posiciones por sector, lista de precios, planilla del buscador) | Migración (E1-IMP-01…05, E2-IMP-01, E3-IMP-03) | E1 / E2 / E3 | Al firmar (las posiciones); semana 3 (buscador); semana 5 (precios) |
| Diez vehículos suyos y el PDF de una planilla ya tramitada | La prueba de aceptación de la E1 | **E1** | Semana 2 |
| **Cómo, quién y cuánto** de la carga diaria del listado de ventas, y una muestra del listado | E1-IMP-07 (valor inicial: listado "Piezas Vendidas" tal como lo exportan) | **E1** (uso diario) | Al firmar |
| Día del cambio de cada bloque: desde qué número sigue el RP; cuánto histórico se trae | E1-IMP-03, E1-IMP-08 | E1 | Semana 2 |
| Formato del listado diario de bajas concluidas (§8) | E1-TRA-08 | E1 | Semana 2 (no bloquea: hay carga caso por caso) |
| Configuración inicial de permisos, acompañando la reorganización de puestos | E1-IDE-03 | E1 | Semana 2 (no bloquea: arranca con la propuesta del pack) |
| **Gestión ante ARCA**: certificado (producción, y el de homologación para probar), clave fiscal con el servicio de factura electrónica delegado, **alta de los puntos de venta** para web services | E3-FAC-01, E3-FAC-06, E3-FAC-15, prueba de homologación | **E3** | **Semana 5** (deja tres semanas para homologar antes de la prueba de la semana 9) |
| Formatos de los extractos bancarios y cuentas a conciliar (§8) | E3-FAC-13 | E3 | Semana 6 |
| Desde qué número sigue cada punto de venta | E3-IMP-05 | E3 | Semana 8 |
| El contador de Aval: valor documental de la firma en pantalla (no bloquea) | E3-POS-07 | E3 | — |

---

## 7. Dudas

Todas resueltas: ver `docs/dudas.md` (cada una con su fuente y dónde quedó aplicada en este backlog).

---

## 8. Trazabilidad ítem → historias (`docs/historias/`)

Las historias son las que corre la puerta de staging (una sesión por historia, con el usuario de ese rol). "—" = el ítem no tiene historia propia de rol (es modelo, infraestructura o transversal) y se cubre con tests de feature. Si se aplica un recorte de §4.4, la columna "entrega" de las historias afectadas se mueve con el ítem.

| Ítem | Historias |
|---|---|
| E1-IDE-01 | H-SIS-10, H-PRE-01 |
| E1-IDE-02 | H-SIS-02, H-SIS-04 |
| E1-IDE-03 | H-SIS-03, H-SIS-08, H-SIS-11, H-ADM-36, H-ADM-37, H-LOG-18, H-LOG-19, H-PRE-18, H-SUP-25 |
| E1-IDE-04 | H-SIS-05, H-SIS-12 |
| E1-IDE-05 | H-SIS-07, H-SUP-24 |
| E1-IDE-06 | H-SIS-06, H-SIS-13 |
| E1-IDE-07 | H-SIS-01, H-ADM-01, H-VEN-01, H-LOG-01, H-PRE-01 |
| E1-IDE-08 | H-SUP-12 |
| E1-IDE-09 | H-ADM-03 |
| E1-AVI-01 | — |
| E1-AVI-02 | H-SIS-09 |
| E1-AVI-03 | H-ADM-10 |
| E1-CAS-01 | H-ADM-10 |
| E1-CAS-02 | H-ADM-02, H-ADM-03 |
| E1-CAS-03 | H-ADM-01 |
| E1-CAS-04 | H-ADM-10 |
| E1-CAS-05 | H-ADM-07 |
| E1-CAS-06 | H-ADM-09 |
| E1-CAS-07 | H-ADM-05, H-LOG-11 |
| E1-CAS-08 | H-ADM-06 |
| E1-CAS-09 | H-ADM-08 |
| E1-CAS-10 | H-ADM-08 |
| E1-CAS-11 | H-ADM-25 |
| E1-CAS-12 | — |
| E1-CAS-13 | H-SUP-22, H-SIS-08, H-ADM-36 |
| E1-CAS-14 | H-ADM-22, H-SUP-12 |
| E1-CAS-15 | H-ADM-04 |
| E1-CAS-16 | H-LOG-13 |
| E1-C08-01 | H-ADM-27, H-PRE-09 |
| E1-C08-02 | H-ADM-28 |
| E1-C08-03 | H-ADM-28 |
| E1-C08-04 | H-ADM-29 |
| E1-C08-05 | H-ADM-30 |
| E1-C08-06 | H-ADM-31 |
| E1-C08-07 | H-ADM-29 |
| E1-C08-08 | H-SUP-23 |
| E1-TRA-01 | H-ADM-23 |
| E1-TRA-02 | H-ADM-11, H-ADM-13 |
| E1-TRA-03 | H-ADM-12 |
| E1-TRA-04 | H-ADM-11 |
| E1-TRA-05 | H-ADM-14 |
| E1-TRA-06 | — |
| E1-TRA-07 | H-ADM-18 |
| E1-TRA-08 | H-ADM-19 |
| E1-TRA-09 | H-ADM-15 |
| E1-TRA-10 | H-VEN-11, H-ADM-20 |
| E1-TRA-11 | H-ADM-16, H-ADM-17 |
| E1-TRA-12 | — |
| E1-TRA-13 | — |
| E1-TRA-14 | H-ADM-18, H-VEN-02 |
| E1-TRA-15 | — |
| E1-PRE-01 | H-SUP-05 |
| E1-PRE-02 | H-PRE-02, H-PRE-03 |
| E1-PRE-03 | H-PRE-05 |
| E1-PRE-04 | H-PRE-06, H-PRE-07 |
| E1-PRE-05 | H-PRE-08, H-ADM-21, H-SUP-06 |
| E1-PRE-06 | H-PRE-04, H-LOG-11 |
| E1-PRE-07 | H-SUP-04, H-PRE-03 |
| E1-PRE-08 | — |
| E1-PRE-09 | H-PRE-10 |
| E1-PRE-10 | — |
| E1-STK-01 | — |
| E1-STK-02 | H-VEN-02, H-LOG-18 |
| E1-STK-03 | H-VEN-04 |
| E1-STK-04 | H-BUS-07 |
| E1-STK-05 | — |
| E1-IMP-01 … 04 | — (tests de importación con copias locales) |
| E1-IMP-05, E1-IMP-06 | H-SIS-15 |
| E1-IMP-07, E1-IMP-08 | — |
| E2-ORD-01 | H-BUS-02, H-BUS-03, H-VEN-06 |
| E2-ORD-02 | H-VEN-07, H-PRE-15, H-PRE-17, H-BUS-08 |
| E2-ORD-03 | H-PRE-11, H-PRE-12, H-PRE-13, H-BUS-01, H-BUS-04 |
| E2-ORD-04 | H-PRE-14, H-PRE-16, H-BUS-09, H-SUP-10 |
| E2-ORD-05 | H-VEN-09, H-VEN-24, H-SUP-07 |
| E2-ORD-06 | H-VEN-08, H-VEN-05 |
| E2-ORD-07 | H-LOG-12 |
| E2-ORD-08 | H-VEN-10, H-SUP-14, H-SUP-28 |
| E2-ORD-09 | H-PRE-11 |
| E2-ORD-10 | H-VEN-10 |
| E2-ORD-11 | H-SUP-08, H-VEN-25 |
| E2-ORD-12 | H-SUP-17 |
| E2-ORD-13 | H-BUS-05 |
| E2-STK-01 | H-LOG-02, H-LOG-03, H-LOG-06 |
| E2-STK-02 | H-LOG-04, H-LOG-05 |
| E2-STK-03 | H-LOG-08, H-LOG-09 |
| E2-STK-04 | H-LOG-10, H-BUS-06, H-SUP-19 |
| E2-STK-05 | H-LOG-15, H-LOG-16, H-LOG-17, H-LOG-20, H-LOG-22, H-SUP-11, H-ADM-26 |
| E2-STK-06 | H-LOG-07 |
| E2-STK-07 | — |
| E2-CAS-01 | H-LOG-14, H-LOG-22, H-SUP-17 |
| E2-IMP-01 | H-SIS-16 |
| E2-IDE-01 | H-SUP-07, H-SUP-08, H-SUP-10, H-SUP-11 |
| E3-VEN-01 | H-VEN-13 |
| E3-VEN-02 | H-VEN-16 |
| E3-VEN-03 | H-VEN-19, H-FAC-19 |
| E3-VEN-04 | H-VEN-18 |
| E3-VEN-05 | H-VEN-12 |
| E3-VEN-06 | H-VEN-14, H-SUP-09, H-SUP-16 |
| E3-VEN-07 | H-VEN-14 |
| E3-VEN-08 | H-SUP-15 |
| E3-VEN-09 | H-VEN-17 |
| E3-VEN-10 | H-SUP-20, H-VEN-23 |
| E3-VEN-11 | H-VEN-27 |
| E3-VEN-12 | H-VEN-03 |
| E3-VEN-13 | H-VEN-15, H-SUP-09 |
| E3-FAC-01 | H-FAC-01, H-FAC-07, H-VEN-26 |
| E3-FAC-02, E3-FAC-03 | H-FAC-03 |
| E3-FAC-04 | H-FAC-06, H-FAC-17 |
| E3-FAC-05 | H-FAC-08 |
| E3-FAC-06 | H-FAC-12, H-FAC-18 |
| E3-FAC-07 | H-FAC-02, H-FAC-04 |
| E3-FAC-08 | H-FAC-05 |
| E3-FAC-09 | H-FAC-11 |
| E3-FAC-10 | H-FAC-10 |
| E3-FAC-11 | H-FAC-16 |
| E3-FAC-12 | H-FAC-13, H-SUP-21 |
| E3-FAC-13 | H-ADM-33, H-FAC-19 |
| E3-FAC-14 | H-ADM-34 |
| E3-FAC-15 | H-ADM-35 |
| E3-FAC-16 | H-ADM-38, H-VEN-28 |
| E3-FAC-17 | H-FAC-14 |
| E3-POS-01, E3-POS-02, E3-POS-06 | — |
| E3-POS-03 | H-VEN-20, H-SUP-18, H-FAC-10 |
| E3-POS-04 | H-VEN-20 |
| E3-POS-05 | H-VEN-21, H-SUP-13 |
| E3-POS-07 | H-FAC-09, H-LOG-21 |
| E3-LIB-01 … 04 | H-ADM-32 |
| E3-PAN-01 | H-SUP-01, H-SUP-26 |
| E3-PAN-02, E3-PAN-03 | H-SUP-02 |
| E3-PAN-04 | H-SUP-03 |
| E3-PAN-05 | — |
| E3-C08-01, E3-C08-02 | H-FAC-15 |
| E3-C08-03, E3-C08-04 | — |
| E3-IMP-01, E3-IMP-02, E3-IMP-04, E3-IMP-05 | — |
| E3-IMP-03 | H-SIS-17 |
| E3-IDE-01 | H-SUP-09, H-SUP-13 |

---

*Fuentes leídas:* `sdr-final.md` §4–§12 y Anexo C; `2026-12-18-prompt-desarrollo-etapa-1.md` §1–§4; `decisiones.md` (D-051, D-098, D-108, D-128, D-130, D-175, D-177, D-187, D-191, D-204, D-277, D-281, D-283, D-286…D-290, D-303…D-309); `preguntas-abiertas.md` (búsquedas por tema para cada duda); `generar.mjs` (`PAGINAS`, `MATRIZ`); `ADR-001-glosario.md`.
