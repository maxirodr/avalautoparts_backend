# Matriz de trazabilidad — sección → regla → historia → test

- **Estado:** esqueleto (Sprint 0, 18-dic-2026). Dueño: QA. La completan el Analista (reglas, desde `docs/especificacion/<modulo>.md`), el PO (historias) y quien escribe cada test.
- **Fuente:** documento del sistema v2.1, `C:\NexoSmart\Projects\avalautoparts\docs\sdr\sdr-final.md`. Las historias viven en `docs/historias/*.md` (ids `H-<ROL>-NN`); hasta que estén, la columna dice el rol del pack que la va a tener (`H-ADM-?`).
- **Cómo se lee una fila:** la regla está resumida; **el criterio de aceptación es siempre el párrafo de la sección citada**, no este resumen.

**Tipos de test:** `U` unit de dominio · `F` feature/API (permitido + denegado + IDOR) · `A` arquitectura · `C` componente (Vitest) · `P` flujo Playwright · `H` historia por rol (puerta de staging) · `R` material real local · `V` volumen/rendimiento · `QC` verificación del producto terminado.
**Estado:** `pendiente` → `escrito` → `verde` (con link a la corrida o al run de CI).

---

## 1. Los 8 criterios de resultado (§12, textuales)

> *"Estos son los criterios con los que vamos a medir el resultado —una vez completadas la puesta en marcha de cada bloque y la carga inicial acordada (secciones 10 y 11)—, los mismos objetivos que motivaron el proyecto:"*

| # | Criterio (textual, §12) | Entrega | Historia(s) | Tipo de test | Test(s) | Estado |
|---|---|---|---|---|---|---|
| C-1 | El **"¿lo tenés?" se responde en segundos** desde el mostrador, con ubicación y estado — y con la foto de la pieza cuando esté cargada. | 1 | H-VEN-? (consulta del mostrador) | V + F + H + QC | pendiente | pendiente |
| C-2 | **Ninguna orden de desarme se pasa de largo**: todas tienen estado, responsable y aviso, y el sistema muestra las que llevan tiempo sin avanzar. | 2 | H-VEN-?, H-PRE-?, H-BUS-?, H-SUP-? | U (máquina de estados) + F + H + QC | pendiente | pendiente |
| C-3 | **Cada pieza con documentación sale con su RP y su oblea impresos en el comprobante sin que nadie los escriba a mano.** | 3 | H-FAC-?, H-VEN-? | F + P + H + QC | pendiente | pendiente |
| C-4 | **Los libros de actas salen del sistema listos para imprimir**, sin armado manual. | 3 | H-ADM-?, H-FAC-? | F + R + QC | pendiente | pendiente |
| C-5 | **La gestión ante el ente está siempre a la vista**: qué bajas esperan aprobación y cuánto tiempo lleva cada una sin avanzar. | 1 | H-ADM-? (bandeja del trámite), H-SUP-? | U (reglas de bandeja) + F + H + QC | pendiente | pendiente |
| C-6 | **Cada operación se carga una sola vez**: de esa única carga salen la venta, el cobro, la factura y el libro, sin re-tipear en otro sistema ni en planillas. | 3 | H-VEN-?, H-FAC-? | F + P + H + QC | pendiente | pendiente |
| C-7 | **El sistema muestra en todo momento qué vehículos están impagos o sin su factura cargada.** | 1 | H-ADM-?, H-SUP-? | F + H + QC | pendiente | pendiente |
| C-8 | El sistema **mantiene el stock con su ubicación** a partir de lo que se carga en la recepción y en el desarme, y deja de depender de la memoria de las personas. | 1 y 2 | H-PRE-?, H-LOG-?, H-VEN-? | U + F + P + H + QC | pendiente | pendiente |

---

## 2. Los 8 invariantes del dominio (§3 del prompt de desarrollo)

Son reglas que **hace cumplir el código**, no la UI: cada una se prueba en dominio **y** por la API (intentando romperla directamente, sin pasar por la pantalla).

| # | Invariante | Sección | Tipo de test | Cómo se prueba | Test(s) | Estado |
|---|---|---|---|---|---|---|
| I-1 | El RP es correlativo, único de por vida y nunca se reutiliza, ni siquiera si el caso se anula. | 6.1 | U + F + A | Anular el caso `900005` y dar de alta otro → recibe el siguiente; dos altas concurrentes → dos RP distintos y consecutivos (sin huecos por carrera); restricción única en base; no existe endpoint que edite el RP. | pendiente | pendiente |
| I-2 | Una oblea pertenece a una sola pieza, para siempre (D-304). No hay reasignación. | 6.3 | U + F + H | Asignar `AB00000007` (en cualquiera de sus grafías) a una segunda pieza → rechazado; la histórica `09900007` cargada como `0009900007` o `9900007` en otra pieza → bloqueada y a revisión (la unicidad de los formatos numéricos se evalúa **sin ceros a la izquierda**, D-186); restricción única en base sobre esa forma; ninguna ruta acepta cambiar la pieza de una oblea; dos asignaciones con la misma clave de idempotencia → una. | pendiente | pendiente |
| I-3 | Una pieza sin documentación se identifica por el RP del vehículo del que salió. | 6.4 | U + F | Alta de pieza sin oblea → queda con el RP de origen y se encuentra por RP en la consulta; no se puede crear sin vehículo de origen. | pendiente | pendiente |
| I-4 | Un vehículo partido conserva un solo RP y tiene dos estructuras ubicables (chasis y cabina); la pieza apunta a la estructura, no al vehículo entero (D-281, D-288, D-307). | 6.4 | U + F + H | Partir `ZZ040ZZ` → un RP, dos estructuras con ubicación propia; cabina solo en camioneta/camión (en auto → rechazado); mover el chasis mueve sus piezas puestas. | pendiente | pendiente |
| I-5 | Marcar un vehículo para compactar no libera su lugar: el lugar queda libre cuando el vehículo se retira. | 6.4 | U + F + H | Sector `Garrafas A1` lleno → marcar uno → sigue lleno → registrar el retiro → queda un lugar. | pendiente | pendiente |
| I-6 | Solo se compacta un vehículo dado de baja (= baja registral hecha: ya no está a nombre del titular, D-150), y nunca algo que un cliente ya pagó sin autorización de un superior. | 6.4 | U + F + H | Sin baja registrada → rechazado; un 08 → rechazado salvo que haya vuelto al circuito de baja (o aprobación de superior si el trámite de piezas no está finalizado); con pieza señada **puesta** u orden abierta → exige autorización; con la pieza señada ya en el depósito → no la exige. | pendiente | pendiente |
| I-7 | **Avisa, no bloquea** (§6.7: "puede controlar esa regla… y avisar antes de emitir. Qué se factura y cómo sigue siendo decisión de Aval"; D-282). Antes de emitir, si lo facturado de la venta (acumulado en todos sus comprobantes) queda por debajo de lo cobrado con medios que documentan, el sistema muestra la diferencia y **exige confirmarla**; queda registrado quién confirmó, cuándo y por cuánto. No pide autorización de un superior ni hay bloqueo en la base. | 6.7 | U + F | Venta cobrada entera con tarjeta y facturada por un porcentaje → sin `confirmar_cobertura` no se emite (`422` con la diferencia); con la confirmación se emite y queda la traza; una facturación parcial que cubre lo documentado no avisa. | `test_factura_por_menos_de_lo_documentado_avisa_y_exige_confirmacion`, `test_sin_confirmacion_no_se_emite` | pendiente |
| I-8 | Toda venta queda registrada, con factura electrónica o con comprobante interno de respaldo, según lo que marque Aval. | 6.6, 6.7 | U + F + H | Venta con ARCA caída (fake PV `9002`) → la venta y el cobro quedan, el comprobante va a pendientes, se reintenta solo y no se factura dos veces; no existe venta sin comprobante. | pendiente | pendiente |

---

## 3. §5 — Las personas y los permisos (Entrega 1)

| Id | Regla | Sección | Historia(s) | Tipo | Test(s) | Estado |
|---|---|---|---|---|---|---|
| R-5.1-01 | Ocho roles de arranque; son el punto de partida, no una lista cerrada (se dividen, combinan o crean). | 5.1 | H-SIS-? | F + H | pendiente | pendiente |
| R-5.1-02 | Perfil de colaborador externo con permisos recortados, no activo por defecto. | 5.1 | H-SIS-? | F | pendiente | pendiente |
| R-5.1-03 | Facturación factura lo de su sucursal y puede consultar las operaciones de las otras. | 5.1 | H-FAC-? | F (IDOR) + H | pendiente | pendiente |
| R-5.1-04 | Supervisión y dirección incluye un perfil de solo lectura que ve todo y no modifica nada. | 5.1 | H-SUP-? | F (todas las rutas) | pendiente | pendiente |
| R-5.2-01 | Panel de permisos: crear roles y tildar qué ve y qué hace cada uno; el cambio rige sin programador (y sin reloguear). | 5.2 | H-SIS-? | F + P + H | pendiente | pendiente |
| R-5.2-02 | Roles preseteados; algunos pueden quedar fijos para que nadie los borre. | 5.2 | H-SIS-? | F | pendiente | pendiente |
| R-5.2-03 | Una persona puede tener varios roles y los permisos se suman. | 5.2 | H-SIS-? | U + F | pendiente | pendiente |
| R-5.2-04 | Ajustes a una persona puntual: sumar o quitar un acceso sin crear un rol; el ajuste se aplica último, así que "quitar" gana sobre el rol. | 5.2 | H-SIS-? | F | `test_ajuste_personal_quitar_gana_sobre_el_rol` | pendiente |
| R-5.2-05 | Administrador general que nombra administradores por área; cada uno administra solo su área. | 5.2 | H-SIS-? | F (IDOR por área) | pendiente | pendiente |
| R-5.2-06 | La visibilidad entre áreas es configuración (Compras solo Compras; Ventas y Logística comparten; supervisor ve lo de su equipo). | 5.2 | H-SUP-?, H-ADM-? | F (IDOR) | pendiente | pendiente |
| R-5.2-07 | "Caso Complicado" es un permiso protegido, transferible desde el panel: dos casilleros protegidos (poner y levantar) con el mismo titular de arranque. | 5.2 | H-SIS-?, H-ADM-? | F | pendiente | pendiente |
| R-5.2-08 | Registro de actividad: quién, qué, cuándo, ingresos y desde dónde; consultable, exportable, filtrable por usuario. | 5.2 | H-SIS-? | F + H | pendiente | pendiente |
| R-5.2-09 | Horario de acceso por perfil: fuera de franja no entra y avisa el intento a quienes se eligió; solo se avisa cuando se rompe la restricción. Con varios roles, la franja efectiva es la unión. | 5.2 | H-SIS-? | U + F + H | `test_franja_con_varios_roles_es_la_union` | pendiente |
| R-4-01 | Recuperación de contraseña solo por correo. | 4, C.0 | todos | F + P | pendiente | pendiente |
| R-4-02 | Las cargas largas se guardan solas y se retoman; en el celular, lo cargado sin señal se envía al volver, una sola vez. En una computadora compartida, el borrador y la cola de envío son de su usuario: al cerrar sesión con pendientes avisa, y nunca se envían con la sesión de otro (ADR-006). | 4 | H-PRE-?, H-ADM-? | C + P (offline) | pendiente | pendiente |
| R-4-03 | Avisos dentro del sistema para todos; correo opcional por usuario. | 4 | todos | F | pendiente | pendiente |
| R-ver-precios | Ver precios es un permiso: sin él, no aparecen en ninguna pantalla (ni en el payload). | 6.4 | H-LOG-?, H-VEN-? | F + H | pendiente | pendiente |

---

## 4. §6.1 — Compra, alta del caso y traslado (Entrega 1)

| Id | Regla | Historia(s) | Tipo | Test(s) | Estado |
|---|---|---|---|---|---|
| R-6.1-01 | Administración da de alta el caso y se asigna el RP: correlativo, único de por vida, sin reinicio por año ni por sucursal (I-1). | H-ADM-? | U + F + H | pendiente | pendiente |
| R-6.1-02 | La ficha guarda dominio, marca, modelo, submodelo, año, motor, chasis, siniestro, compañía, tramitador, color, combustible, GNC, Artículo 20 BIS y los números del trámite. | H-ADM-? | F + H | pendiente | pendiente |
| R-6.1-03 | Un caso con más de un formulario guarda todos sus números; en el 04CAM son dos (chasis y motor) y se sabe cuál es cuál. | H-ADM-? | U + F + H | pendiente | pendiente |
| R-6.1-04 | Tipo de caso: 04D, IPV, 04C, 04CAM, 08 con sus variantes (recupero de robo, pago por diferencia; "facturado" = si lleva factura); 04C con costo configurado por compañía. | H-ADM-? | U + F | pendiente | pendiente |
| R-6.1-05 | En el 04CAM el motor genera stock al cargar el caso, con documentación propia; el resto sale sin documentación. | H-ADM-?, H-VEN-? | F + H | pendiente | pendiente |
| R-6.1-06 | Los 08 no se desarman ni se compactan (salvo compra antieconómica que vuelve al circuito de baja). | H-ADM-? | U + F | pendiente | pendiente |
| R-6.1-07 | El caso se sigue por estado; administración filtra por estado; cada avance sale por correo al tramitador con textos armados (los preseteados del sistema actual, migrados y editables por el administrador). | H-ADM-? | F + H | pendiente | pendiente |
| R-6.1-08 | A quién le llega cada aviso se configura por compañía; queda registrado qué se avisó, a quién y cuándo. | H-ADM-? | F | pendiente | pendiente |
| R-6.1-09 | Orden de traslado imprimible; grúa propia o de tercero, quién, costo y comentario; ubicación por tramo. | H-ADM-?, H-LOG-? | F + H | pendiente | pendiente |
| R-6.1-10 | Batea: el traslado se registra una vez y el costo se reparte en partes iguales; prepara el contenido del remito para el talonario legal y los datos del COT. | H-ADM-? | U + F + H | pendiente | pendiente |
| R-6.1-11 | Pantalla de logística: en la E1 traslados, bateas, ubicación, aptos y lugares libres; pedidos a grúas, mandar a desarmar o a compactar se habilitan con la E2 ("cada una de esas acciones se habilita con la entrega de su módulo") (D-305). | H-LOG-? | F + H | pendiente | pendiente |
| R-6.1-12 | Documentos del caso digitalizados en la ficha; el sistema muestra cuáles faltan. Archivos privados por endpoint autorizado. | H-ADM-? | F (incl. IDOR de archivos) + H | pendiente | pendiente |
| R-6.1-13 | Parte económica: costo, estado de pago (se adeuda / para pagar / pagado), factura del proveedor, traslado, gastos; se ve qué vehículos están impagos o sin factura (C-7). | H-ADM-?, H-SUP-? | F + H | pendiente | pendiente |
| R-6.1-14 | Una factura del proveedor cubre varios vehículos; una orden de pago cubre varias facturas, se imputa sola, un comprobante y un aviso; el pago factura por factura sigue disponible. | H-ADM-? | U + F + H | pendiente | pendiente |
| R-6.1-15 | Costos en dólares con la cotización del **Banco Nación** del día del pago (valor medio compra/venta) tomada sola; sin cotización publicada → último día hábil anterior, marcado; fuente caída → "cotización pendiente" con carga manual marcada; nunca un valor inventado; la venta siempre en pesos. | H-ADM-? | U + F (fuente externa con doble) | pendiente | pendiente |
| R-6.1-16 | El vehículo tiene ubicación y estado desde el primer día (en tránsito, depósito de terceros, predio). | H-ADM-?, H-LOG-? | F + H | pendiente | pendiente |
| R-6.1-17 | Fotos sin tope; llevadas a 3×2 (recorte o fondo blanco) y con peso reducido; no se fuerza una medida. | H-ADM-?, H-PRE-? | U + F + P | pendiente | pendiente |
| R-6.1-18 | Caso Complicado: queda bloqueado y separado hasta que se levante la marca (poner y levantar son dos permisos protegidos). | H-ADM-? | F + H | pendiente | pendiente |
| R-6.1-19 | Caso anulado: motivo y autorización, aviso a la compañía, el RP se conserva, sale de las listas de trabajo y queda visible para los libros. | H-ADM-?, H-SUP-? | U + F + H | pendiente | pendiente |
| R-6.1-20 | Compañías (tramitadores, correos) y transportes/grúas son listas administradas; se eligen, no se escriben. | H-ADM-? | F | pendiente | pendiente |

## 5. §6.2 — Recepción en el predio (Entrega 1)

| Id | Regla | Historia(s) | Tipo | Test(s) | Estado |
|---|---|---|---|---|---|
| R-6.2-01 | El receptor registra desde el celular por patente, chasis u otro dato; ve resumen, RP y apto / no apto. | H-PRE-? | F + P (celular) + H | pendiente | pendiente |
| R-6.2-02 | Ubicación = predio + zona (letra) + sector (número), editables. | H-PRE-?, H-SIS-? | U + F | pendiente | pendiente |
| R-6.2-03 | Cada zona y sector tiene tope propio y editable (se verifican los dos); un sector lleno no se puede elegir; el valor inicial nunca bloquea la importación de posiciones. | H-PRE-?, H-LOG-? | U + F + H | pendiente | pendiente |
| R-6.2-04 | Ubicación provisoria y cambio de ubicación por quien tenga el permiso. | H-PRE-?, H-LOG-? | F (denegado incluido) + H | pendiente | pendiente |
| R-6.2-05 | Vehículo no cargado: se registra igual como "por identificar" (foto, dominio, ubicación, comentario), **sin RP** (se asigna cuando administración completa el alta), aviso a administración y señalado a supervisión. | H-PRE-?, H-ADM-?, H-SUP-? | F + H | pendiente | pendiente |
| R-6.2-06 | Administración elige al alta las piezas recuperables y las no recuperables que se stockean; el predio corrobora qué llegó y en qué estado. | H-ADM-?, H-PRE-? | F + H | pendiente | pendiente |
| R-6.2-07 | Al darlo por recibido, las piezas quedan en stock asociadas al vehículo y su ubicación; lo no verificado queda "sugerida". | H-PRE-?, H-VEN-? | U + F + H | pendiente | pendiente |
| R-6.2-08 | Los 08 se reciben sin cargar piezas. | H-PRE-? | F + H | pendiente | pendiente |
| R-6.2-09 | La pantalla da por presentes las piezas y el receptor marca solo lo que falta o está roto, contra las fotos del caso; sin fotos, marca todo lo roto; fotos se suman después. | H-PRE-? | P (celular) + H | pendiente | pendiente |
| R-6.2-10 | El no apto se recibe y se ubica igual, con su motivo. | H-PRE-? | F + H | pendiente | pendiente |
| R-6.2-11 | Ocupación en el celular: solo lugares libres por sector. En la computadora: planificación por predio y resumen en números de todos los predios. | H-PRE-?, H-LOG-?, H-SUP-? | F + P + H | pendiente | pendiente |
| R-6.2-12 | La recepción entra en cinco minutos por auto (control a simple vista). | H-PRE-? | QC (cronometrado en el predio) | pendiente | pendiente |

## 6. §6.3 — El trámite de baja y las obleas (Entrega 1)

| Id | Regla | Historia(s) | Tipo | Test(s) | Estado |
|---|---|---|---|---|---|
| R-6.3-01 | Dos circuitos (04D físico e IPV digital), elegidos caso por caso. | H-ADM-? | U (estrategia) + F | pendiente | pendiente |
| R-6.3-02 | Importa la planilla del ente en PDF (varias hojas) y carga las piezas sola; valida que cada oblea sea la asignada a esa pieza. | H-ADM-? | F + R + H | pendiente | pendiente |
| R-6.3-03 | Los formatos de número conviven (8 dígitos, 10 dígitos, 2 letras + 8) y se agrega uno nuevo sin rehacer nada. Grafías iguales: mayúsculas, espacios, guiones, puntos, "RUDAC"/"N°", paréntesis y **ceros a la izquierda entre los numéricos**; el `AA`+8 no se compara con los numéricos; se guarda la grafía leída. | H-ADM-?, H-LOG-? | U | `test_oblea_de_8_de_10_y_sin_ceros_es_la_misma`, `test_oblea_con_letras_no_se_iguala_a_una_numerica` | pendiente |
| R-6.3-04 | Guarda e imprime la planilla de individualización del ente y los papeles del trámite (firmado y aprobado). | H-ADM-? | F + H | pendiente | pendiente |
| R-6.3-05 | Bandeja con cuánto tiempo lleva cada baja en su estado; separa por finalizar, por vencer, puede esperar y en camino (C-5). | H-ADM-? | U + F + H | pendiente | pendiente |
| R-6.3-06 | Administración registra la aprobación; desde ahí el sistema habilita las piezas, corta la espera y actualiza la bandeja. | H-ADM-? | F + H | pendiente | pendiente |
| R-6.3-07 | 365 días desde la fecha de fin de trámite; avisa antes de que venza (valor inicial configurable: primer aviso y "por vencer" a los 90 días, segundo aviso a los 30); el listado del día se sube en una operación (o caso por caso con la misma alarma). | H-ADM-? | U + F + H | pendiente | pendiente |
| R-6.3-08 | Semáforo rojo → blanco → azul; no se envía hasta tener la documentación física en Bahía Blanca. | H-ADM-? | U (máquina de estados) + F | pendiente | pendiente |
| R-6.3-09 | Tres momentos de la pieza; pendiente de habilitación se muestra igual pero no se factura ni entrega; señar o desarmar antes pasa por aprobación del supervisor. | H-VEN-?, H-SUP-? | U + F + H | pendiente | pendiente |
| R-6.3-10 | 04D parado más del plazo configurable (5 días hábiles): avisa, pide confirmar el reenvío, pantalla propia de reenvíos; el archivo se puede reemplazar antes de reenviar. | H-ADM-? | U + F + H | pendiente | pendiente |
| R-6.3-11 | Rechazo formal con motivo: se rehace sobre el mismo caso conservando lo cargado; obleas consumidas registradas; aviso al vendedor con cliente esperando. | H-ADM-? | F | pendiente | pendiente |
| R-6.3-12 | Pedido urgente de un vendedor a administración, con aviso cuando está. | H-VEN-?, H-ADM-? | F + H | pendiente | pendiente |
| R-6.3-13 | Constancia del ingeniero para las piezas con asterisco; avisa si falta el anexo firmado antes de presentar; guarda los dos archivos. | H-ADM-? | F + H | pendiente | pendiente |
| R-6.3-14 | Número grabado de fábrica obligatorio para recuperar motor y chasis; se toma de la ficha si ya está. | H-ADM-? | U + F | pendiente | pendiente |
| R-6.3-15 | La lista de recuperables es declaración jurada: registra quién y cuándo, se congela al presentar. | H-ADM-? | F (inmutable tras presentar) | pendiente | pendiente |
| R-6.3-16 | Catálogo oficial completo; propone solo lo que corresponde según auto/camioneta/camión; desactivar rige hacia adelante y conserva la historia. | H-ADM-?, H-SIS-? | U + F | pendiente | pendiente |
| R-6.3-17 | Control del catálogo también en la baja digital (mecanismo a cerrar, §8). | H-ADM-? | pendiente de especificación | pendiente | pendiente |
| R-6.3-18 | Stock de obleas IPV: compradas, llegadas, asignadas, cada número disponible; tipos histórica / provisoria / definitiva; aviso por nivel calculado. | H-ADM-? | U + F + H | pendiente | pendiente |
| R-6.3-19 | Oblea en la pieza equivocada se corrige en la pieza, no cruzando piezas (I-2). | H-LOG-? | F (rechazo de reasignación) | pendiente | pendiente |
| R-6.3-20 | Oblea perdida antes de asignar: baja del stock con registro para la denuncia. Después de asignada: solo para venta directa, no va a estantería. | H-ADM-?, H-LOG-? | U + F | pendiente | pendiente |

## 7. §6.4 — Stock y ubicaciones (Entrega 1, con partes de la 2)

| Id | Regla | Entrega | Historia(s) | Tipo | Test(s) | Estado |
|---|---|---|---|---|---|---|
| R-6.4-01 | Cinco ubicaciones con funciones editables; depósitos de terceros con sus vehículos. | 1 | H-SIS-?, H-LOG-? | F | pendiente | pendiente |
| R-6.4-02 | Depósitos de autopartes con estanterías con nombre y capacidad opcional, cargada al crearla (arrancan sin tope); muestra lugares libres. | 2 | H-LOG-? | U + F + H | pendiente | pendiente |
| R-6.4-03 | Consulta del mostrador en segundos por pieza, RP, oblea, marca/modelo/año/versión/combustible o ubicación; estantería de cada sucursal y piezas puestas en vehículos, con foto (C-1). Vara interna de QA, no contractual: p95 ≤ 2 s del lado del servidor. | 1 | H-VEN-? | V + F + H | pendiente | pendiente |
| R-6.4-04 | Desde la consulta: sumar a la venta, pedir desarme o mandar al buscador (cada acción con la entrega de su módulo). | 2 y 3 | H-VEN-? | F + H | pendiente | pendiente |
| R-6.4-05 | Ver precios es un permiso (ver R-ver-precios). | 1 | H-LOG-? | F | pendiente | pendiente |
| R-6.4-06 | Dos poblaciones: con documentación (oblea) y sin documentación (por RP, I-3); el motor del 04CAM con su documento propio; las dos se dan de alta desde la misma pantalla. | 1 | H-LOG-05, H-VEN-? | U + F + H | `tests/Modules/Stock/Feature/AltaDePiezaTest.php` (alta desde el depósito, backend) | escrito (backend verde, suite local 31-dic; falta H) |
| R-6.4-07 | Hasta tres fotos por pieza; si no tiene, se muestran las del caso; descargar o compartir. | 1 | H-LOG-?, H-VEN-? | F + H | pendiente | pendiente |
| R-6.4-08 | Estado de la pieza calificado al stockearla (muy bueno / bueno / regular / malo) con observación. | 1 | H-LOG-? | F | pendiente | pendiente |
| R-6.4-09 | Recorrido físico: se desarma sin oblea, viaja con remito, en el depósito se pega la oblea si el trámite lo habilita y se ubica; registra quién hizo cada paso; piezas sueltas y lote de un vehículo en la misma pantalla. | 2 | H-LOG-02, H-LOG-03, H-LOG-06 | F + H | `tests/Modules/Stock/Feature/DepositoTest.php`, `tests/Modules/Stock/Feature/ObleasEnDepositoTest.php` | escrito (backend verde, suite local 31-dic; falta H) |
| R-6.4-10 | Vehículo partido chasis / cabina (I-4): tres grupos en el stock; el chasis ocupa lugar del depósito; sus piezas puestas se mueven con él; la orden y el pedido a las grúas van a la parte que tiene la pieza; el tipo de un partido no se cambia. | 2 | H-LOG-07 | U + F + H | `tests/Modules/Stock/Feature/VehiculoPartidoTest.php`, `tests/Modules/Ordenes/Feature/VehiculoPartidoEnOrdenesTest.php` | escrito (backend verde, suite local 31-dic; falta H) |
| R-6.4-11 | Mover mercadería genera el remito interno solo; en destino se confirma pieza por pieza; lo que no llega va a faltantes. | 2 | H-LOG-08, H-LOG-09 | F + H (remito de 32 líneas) | `tests/Modules/Stock/Feature/RemitosInternosTest.php` | escrito (backend verde, suite local 31-dic; falta H) |
| R-6.4-12 | Faltante registrado desde el celular con motivo; ajuste que nace de un rechazo pasa por aprobación de superior. | 2 | H-BUS-06, H-LOG-10, H-SUP-19 | F + H | `tests/Modules/Stock/Feature/FaltantesTest.php` (el ajuste por rechazo solo queda bloqueado: lo arma Órdenes) | escrito (backend verde, suite local 31-dic; falta H) |
| R-6.4-13 | Compactación: marcar no libera el lugar (I-5); solo vehículos dados de baja y control de lo señado/comprometido (I-6); confirmación y motivo; pasa al histórico salvo algo abierto. Marcar para compactar: Supervisión y dirección + ajuste puntual; un chofer no lo hace. | 2 | H-LOG-15, H-LOG-16, H-LOG-17, H-LOG-20, H-LOG-22, H-SUP-11, H-ADM-26 | F + H | `tests/Modules/Stock/Feature/CompactacionTest.php`, `tests/Modules/Casos/Feature/PaseAlHistoricoTest.php` | escrito (backend verde, suite local 31-dic; falta H) |
| R-6.4-14 | Venta de chatarra como una venta más con su comprobante. | 3 | H-FAC-? | F | pendiente (Entrega 3; cuelga de `compactaciones`, dudas.md DN-131) | pendiente |

## 8. §10 — Importador diario de ventas del sistema viejo (Entrega 1)

| Id | Regla | Historia(s) | Tipo | Test(s) | Estado |
|---|---|---|---|---|---|
| R-10-01 | Carga diaria del listado "Piezas Vendidas" del sistema actual (valor inicial; el "cómo, quién y cuánto" se firma, §10): cruce por oblea sin ceros a la izquierda, si no por RP + pieza del catálogo; lo que no cruza o cruza con más de una pieza no se descuenta solo y va a una lista manual; idempotente por archivo y por fila; la fila que desaparece ("Recuperar Venta") devuelve la pieza. | H-ADM-? | U + F + R | pendiente | pendiente |

---

## 9. Entrega 2 — cada historia del backlog con sus tests de backend (al 31-dic)

Todas las del backlog §3.1 «Entrega 2». Los tests están en `tests/Modules/<Módulo>/Feature/`. Estado: **verde** = escrito y pasando en la suite local; la corrida humana (H) y la del front quedan para la puerta de la entrega. Transversales: `Ordenes/AlcanceYPermisosTest.php` (permitido y denegado por ruta), `Ordenes/PalabrasDeLosEstadosTest.php`, `tests/Feature/Http/CoberturaDeAutorizacionTest.php` (ninguna ruta sin casillero).

| Historia | Regla (§) | Historias de usuario | Tests | Estado |
|---|---|---|---|---|
| E2-ORD-01 | §6.5 consulta al buscador: hilo con foto y tiempo de respuesta | H-BUS-02, H-BUS-03, H-VEN-06 | `Ordenes/ConsultaAlBuscadorTest.php` | verde |
| E2-ORD-02 | §6.5 orden de desarme: estados y encaminamiento; la orden sigue al vehículo | H-VEN-07, H-PRE-15, H-PRE-17, H-BUS-08 | `Ordenes/PedidoDeDesarmeTest.php`, `Ordenes/VehiculoPartidoEnOrdenesTest.php` | verde |
| E2-ORD-03 | §6.5 mi trabajo de hoy, buscador y desarmador | H-PRE-11, H-PRE-12, H-PRE-13, H-BUS-01, H-BUS-04 | `Ordenes/TrabajoDelDiaTest.php` | verde |
| E2-ORD-04 | §6.5 rechazo con motivo obligatorio; el ajuste de stock pasa por un superior | H-PRE-14, H-PRE-16, H-BUS-09, H-SUP-10 | `Ordenes/RechazoDeOrdenTest.php`, `Ordenes/BuscadorRechazaEnBasesConRolesTest.php`, `Stock/FaltantesTest.php` | verde |
| E2-ORD-05 | §6.5 prioridad «cliente esperando» con límite por vendedor | H-VEN-09, H-VEN-24, H-SUP-07 | `Ordenes/ClienteEsperandoTest.php` | verde |
| E2-ORD-06 | §6.5 aviso de stock existente con equivalencias, sin bloquear | H-VEN-08, H-VEN-05 | `Ordenes/AvisoDeStockExistenteTest.php`, `Stock/EquivalenciasTest.php` | verde |
| E2-ORD-07 | §6.5, §6.1 pedido de movimiento a las grúas con estado y responsable | H-LOG-12 | `Ordenes/PedidoDeMovimientoTest.php`, `Ordenes/VehiculoPartidoEnOrdenesTest.php` | verde |
| E2-ORD-08 | §6.5 tablero de órdenes y aviso por demora | H-VEN-10, H-SUP-14, H-SUP-28 | `Ordenes/TableroDeOrdenesTest.php` | verde |
| E2-ORD-09 | §6.5 condición de entrega a la vista del desarmador | H-PRE-11 | `Ordenes/TrabajoDelDiaTest.php` | verde |
| E2-ORD-10 | §6.5 aviso «llegó a tu sucursal» | H-VEN-10 | `Ordenes/LlegoATuSucursalTest.php` | verde |
| E2-ORD-11 | §6.3, §6.5 desarmar con el trámite sin finalizar pasa por el supervisor | H-SUP-08, H-VEN-25 | `Ordenes/DesarmeConTramiteSinFinalizarTest.php` | verde |
| E2-ORD-12 | §6.5 lista de los vehículos más desarmados | H-SUP-17 | `Ordenes/MasDesarmadosTest.php` | verde |
| E2-ORD-13 | §10 el buscador confirma la pieza sugerida al verla | H-BUS-05 | `Ordenes/ConsultaAlBuscadorTest.php`, `Stock/ConfirmarPiezasTest.php` | verde |
| E2-STK-01 | §6.4 depósito: recibir, pegar la oblea y ubicar | H-LOG-02, H-LOG-03, H-LOG-06 | `Stock/DepositoTest.php`, `Stock/DepositosTest.php`, `Stock/ObleasEnDepositoTest.php` | verde |
| E2-STK-02 | §6.4 alta de pieza con o sin documentación | H-LOG-04, H-LOG-05 | `Stock/AltaDePiezaTest.php` | verde |
| E2-STK-03 | §6.4 movimiento entre sucursales con remito interno automático | H-LOG-08, H-LOG-09 | `Stock/RemitosInternosTest.php` | verde |
| E2-STK-04 | §6.4 control de faltantes | H-LOG-10, H-BUS-06, H-SUP-19 | `Stock/FaltantesTest.php` | verde |
| E2-STK-05 | §6.4 compactación: candidatos, marcar sin liberar el lugar, autorizaciones, retiro, pase al histórico | H-LOG-15, H-LOG-16, H-LOG-17, H-LOG-20, H-LOG-22, H-SUP-11, H-ADM-26 | `Stock/CompactacionTest.php`, `Casos/PaseAlHistoricoTest.php` | verde |
| E2-STK-06 | §6.4 vehículo partido: un RP, chasis y cabina con ubicación propia | H-LOG-07 | `Stock/VehiculoPartidoTest.php`, `Ordenes/VehiculoPartidoEnOrdenesTest.php` | verde |
| E2-STK-07 | §6.3 políticas de oblea en el depósito | — | `Stock/ObleasEnDepositoTest.php` | verde |
| E2-CAS-01 | §6.1 pantalla de logística completa: pedidos a las grúas, cuánto queda por desarmar, mandar a desarmar o a compactar | H-LOG-14, H-LOG-22, H-SUP-17 | `Ordenes/LogisticaDeVehiculosTest.php`, `Casos/LogisticaConElPredioTest.php` (lo de la E1), `Stock/CompactacionTest.php` (`desde: logistica`) | verde |
| E2-IMP-01 | §10 carga de la planilla del buscador | H-SIS-16 | `Importacion/PlanillaDelBuscadorTest.php` | verde contra un formato supuesto (dudas.md DN-104): falta el archivo de Aval |
| E2-IDE-01 | §6.5 las autorizaciones de la E2 por el mecanismo común, con traza | H-SUP-07, H-SUP-08, H-SUP-10, H-SUP-11 | `Ordenes/AutorizacionesDeLaOrdenTest.php`, `Ordenes/ClienteEsperandoTest.php`, `Ordenes/RechazoDeOrdenTest.php`, `Ordenes/DesarmeConTramiteSinFinalizarTest.php`, `Stock/CompactacionTest.php` | verde |

---

## 10. Lo que falta cargar

- §6.5 a §6.11, §10 (importación) y §4 completo **regla por regla**, a medida que el Analista escriba `docs/especificacion/<modulo>.md` (la Entrega 2 está cubierta historia por historia en la sección 9).
- Las historias reales en cada fila, cuando `docs/historias/*.md` esté cerrado.
- La columna de test, a medida que se escriben (nombre del test o del spec).
