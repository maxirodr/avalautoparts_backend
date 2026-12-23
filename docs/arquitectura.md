# Arquitectura — Aval Autopartes · Etapa 1

- **Estado:** propuesta (Sprint 0, 18-dic-2026). La aprueba Juani **antes** de escribir código de negocio.
- **Rol que la firma:** CTO / Arquitecto.
- **Marco:** §3 del prompt de desarrollo (`C:\NexoSmart\Projects\avalautoparts\docs\handoff\2026-12-18-prompt-desarrollo-etapa-1.md`). Este documento **concreta** ese marco; no lo cambia.
- **Contrato funcional:** documento del sistema v2.1 (`C:\NexoSmart\Projects\avalautoparts\docs\sdr\sdr-final.md`). Las secciones se citan como §X.Y.
- **Nombres:** se respeta el glosario de `docs/adr/ADR-001-glosario.md` (sustantivos del cliente en español sin tildes, verbos y sufijos técnicos en inglés).

| ADR | Tema |
|---|---|
| ADR-001 | Glosario (ya escrito) |
| ADR-002 | Monolito modular: módulos, límites, comunicación, verificación |
| ADR-003 | Capas y casos de uso: Actions, DTOs, transacciones, Repository |
| ADR-004 | Permisos: matriz editable propia, ajustes por persona, admin por área |
| ADR-005 | Facturación electrónica por la API `/pub/v1` de Cuonti (no se programa ARCA en Aval): puerto `EmisorComprobantes`, idempotencia `external_ref` + `Idempotency-Key`, webhooks, bandeja de pendientes |
| ADR-006 | Celular sin señal (PWA + cola local) y borradores; avisos por polling |
| ADR-007 | Archivos y fotos privados, 3×2, HEIC, thumbnails |
| ADR-008 | Read model de la consulta del mostrador |
| ADR-009 | Importación de la planilla PDF del ente y formatos de oblea |

---

## 1. Visión general

**Un solo backend Laravel (API REST) + una SPA React**, en dos repos. El backend es un **monolito modular**: un proceso, una base MySQL, Redis para cache / colas / locks / rate limiting, y Supervisord para workers y scheduler. No hay microservicios: 41 usuarios y ~175.000 piezas no lo justifican, y el costo de consistencia distribuida sería enorme para un sistema donde **una venta, su cobro y su comprobante tienen que quedar en la misma transacción** (§6.7, §12.6).

```mermaid
flowchart LR
    subgraph Transversales
        IDN[Identidad<br/>usuarios · permisos · actividad · autorizaciones]
        AVI[Avisos<br/>sistema + correo]
        IMP[Importacion<br/>carga inicial · planillas · ventas del sistema viejo]
    end

    CAS[Casos<br/>RP · ficha · documentos · traslados · pagos]
    C08[Casos08<br/>circuito del 08]
    TRA[Tramites<br/>bajas · obleas · semáforo · catálogo]
    PRE[Predio<br/>ubicaciones · recepción · zona/sector · movimientos]
    STK[Stock<br/>piezas · estanterías · remitos · compactación · mostrador]
    ORD[Ordenes<br/>consultas al buscador · órdenes de desarme]
    VEN[Ventas<br/>venta · seña · reserva · precios · clientes]
    FAC[Facturacion<br/>ARCA · cobros · cta cte · caja · razones sociales]
    POS[Posventa<br/>garantías · reclamos · conformidad]
    LIB[Libros<br/>ventas · remitos · compras]
    PAN[Panel<br/>indicadores por nivel]

    C08 --> CAS
    C08 --> FAC
    TRA --> CAS
    PRE --> CAS
    PRE --> TRA
    STK --> CAS
    STK --> TRA
    STK --> PRE
    ORD --> STK
    ORD --> PRE
    ORD --> VEN
    ORD --> FAC
    VEN --> STK
    VEN --> TRA
    VEN --> CAS
    FAC --> VEN
    FAC --> STK
    FAC --> TRA
    POS --> FAC
    POS --> STK
    LIB --> FAC
    LIB --> STK
    LIB --> CAS
    PAN --> ORD
    PAN --> VEN
    PAN --> FAC
    PAN --> CAS
    IMP --> CAS
    IMP --> STK
    IMP --> VEN
    IMP --> PRE
    IMP --> TRA
    IMP --> FAC

    CAS -. eventos .-> AVI
    TRA -. eventos .-> AVI
    ORD -. eventos .-> AVI
    VEN -. eventos .-> AVI
    FAC -. eventos .-> AVI
    PRE -. eventos .-> STK
    VEN -. eventos .-> STK
    VEN -. eventos .-> ORD
    TRA -. eventos .-> STK
```

- **Flecha llena** = dependencia de **interfaz pública** (`Contracts`): el de la izquierda llama al de la derecha. Las dependencias forman un **grafo acíclico**; si un módulo "de abajo" necesita reaccionar a uno "de arriba", lo hace **escuchando un evento**, nunca llamándolo (flecha punteada).
- **Identidad** es transversal: todos los módulos la usan para autorizar (Gate/Policy), y ninguna dependencia vuelve hacia ella. **Avisos** solo consume eventos y la interfaz `Avisar`.
- **Shared kernel** (`app/Shared`): lo poco que usan todos — value objects comunes (`Rp`, `NumeroOblea`, `Importe`), la clase base de evento, `Parametros`, `Archivos`, idempotencia, respuesta JSON. Cambiarlo requiere ADR.

## 2. Los 14 módulos

Formato de cada ficha: **Responsabilidad** · **Interfaz pública** (`app/Modules/<Modulo>/Contracts`, lo único que otro módulo puede invocar) · **Publica** · **Consume**. Los eventos se detallan en §3.

### Casos — §6.1
- **Responsabilidad:** alta del caso con su **RP**, ficha del vehículo, tipo de caso (04D, IPV, 04C, 04CAM, 08), compañías y tramitadores, transportes, traslados por tramo y bateas (costo repartido), orden de traslado y carátula imprimibles, documentos del caso, fotos del vehículo, factura del proveedor, órdenes de pago, gastos del vehículo, cotización en dólares, anulación, **Caso Complicado**.
- **Interfaz pública:** `CasoLookup` (`porRp`, `porDominio`, `porChasis`, `resumen`), `DatosVehiculo` (marca/modelo/año/versión/combustible/tipo de vehículo), `CasoBloqueos` (`estaComplicado`, `estaAnulado`), `FotosDelCaso` (para la foto de respaldo del mostrador), `ComprasParaLibro` (query del libro de compras), `RegistrarCasoPorIdentificar` (lo usa Predio).
- **Publica:** `CasoRegistrado`, `CasoEstadoCambiado`, `CasoAnulado`, `CasoMarcadoComplicado`, `CasoComplicadoLevantado`, `VehiculoActualizado`, `FacturaProveedorFaltante`, `TrasladoRegistrado`.
- **Consume:** `VehiculoRecibido` (estado del caso), `TramiteFinalizado`, `CompactacionRegistrada` (pasa al histórico si no queda nada abierto).

### Tramites — §6.3
- **Responsabilidad:** los dos circuitos de baja (Strategy `CircuitoBaja`: `Fisica04D`, `DigitalIpv`), formularios de baja (dos en el 04CAM), semáforo, bandejas (por enviar, esperando aprobación, por vencer, en camino), fecha de fin de trámite y alarma de los 365 días, reiterativo, constancia del ingeniero, número grabado, declaración de recuperables congelada, **catálogo oficial de piezas** (APC/C, asterisco, condición de entrega, activable con fecha), **stock de obleas por número** y su asignación, **importación de la planilla del ente** (ADR-009).
- **Interfaz pública:** `CatalogoPiezas` (`paraTipoVehiculo`, `porId`, `condicionDeEntrega`), `HabilitacionPiezas` (`estaHabilitada(piezaId)`, `pasoDelTramite(casoId)`), `TramiteDeCaso` (`semaforo`, `esApto`, `estaDadoDeBaja`), `ObleasDePieza` (`obleaAsignada(piezaId)`, `validarObleaParaPieza(piezaId, NumeroOblea)`), `RegistrarFinTramite` (la usa Importacion con el listado del día).
- **Publica:** `TramiteEnviado`, `TramiteAprobado`, `TramiteFinalizado`, `TramiteSinAvanzar`, `TramitePorVencer`, `PlanillaImportada`, `ObleaAsignada`, `StockObleasBajo`, `PedidoUrgenteTramite`.
- **Consume:** `CasoRegistrado` (crea el trámite según tipo), `VehiculoRecibido` (bandeja "ya en depósito"), `TrasladoRegistrado` (bandeja "en camino").

### Predio — §6.2
- **Responsabilidad:** **ubicaciones** (las cinco + depósitos de terceros) con sus funciones editables (tablas `ubicaciones` y `ubicaciones_funciones`: el dueño es el módulo más bajo que las usa; Stock ya depende de Predio, sin ciclo), recepción desde el celular (apto / no apto, diferencias contra las fotos, comentario, fotos), **por identificar** (sin RP: se lo asigna administración al completar el alta, D-033), zonas y sectores con su tope, ubicación provisoria, cambio de ubicación del vehículo, **ocupación** (celular: lugares libres; computadora: planificación y resumen), **pedidos de movimiento** a las grúas, lista de trabajo del día del predio. La **pantalla de logística** (§6.1, D-305) la compone el frontend con endpoints de tres dueños: traslados y bateas (Casos), pedidos y ocupación (Predio), más desarmados y las acciones desarmar / compactar (Stock); así ningún módulo depende de los otros dos para esa pantalla.
- **Interfaz pública:** `Ubicaciones` (`porId`, `conFuncion(funcion)`, `funciones(ubicacionId)`), `UbicacionVehiculo` (`actual(casoId)`, `estaEnLugarQueDesarma`), `OcupacionPredio` (read model).
- **Publica:** `VehiculoRecibido`, `VehiculoPorIdentificar`, `VehiculoUbicado`, `VehiculoMovido`, `VehiculoRetirado`, `PedidoMovimientoCompletado`.
- **Consume:** `OrdenDesarmePedida` (genera el pedido de movimiento si el auto está donde no se desarma), `CompactacionRegistrada` (libera el lugar al retirarse).

### Stock — §6.4 (+ equivalencias de §6.5)
- **Responsabilidad:** depósitos de autopartes y estanterías con capacidad (sobre las `ubicaciones` de Predio), **piezas** (sugerida / confirmada / descartada; con / sin documentación; estado de conservación; hasta tres fotos; tres grupos sueltas / chasis / cabina), **estructuras del vehículo partido**, remitos internos automáticos, confirmación en destino, faltantes, ajustes de stock con autorización, compactación y su constancia, **códigos de equivalencia**, **read model del mostrador** (ADR-008), lista de los vehículos más desarmados.
- **Interfaz pública:** `PiezasDeVehiculo`, `DisponibilidadPieza` (`estaDisponible`, `estaPuesta`, `ubicacion`, `atributosParaPrecio`), `ReingresarPieza` (Posventa), `MoverPiezaASucursal` (Ventas), `ConsultaMostrador` (búsqueda), `EquivalenciasDePieza`, `RemitosParaLibro`.
- **Publica:** `PiezaStockeada`, `PiezaConfirmada`, `PiezaMovida`, `RemitoInternoGenerado`, `PiezaRecibidaEnDestino`, `FaltanteRegistrado`, `AjusteStockAplicado`, `VehiculoPartido`, `VehiculoMarcadoParaCompactar`, `CompactacionRegistrada`.
- **Consume:** `VehiculoRecibido` (**carga las piezas como sugeridas**), `SeniaTomada` / `ReservaLiberada` (estado de la pieza), `TramiteFinalizado` y `ObleaAsignada` (habilitación e identificación), `OrdenDesarmePedida` / `OrdenDesarmeCompletada` / `OrdenRechazada` (la pieza sale del vehículo; contador de órdenes abiertas por vehículo que usa la compactación), `EntregaRegistrada`, `NotaCreditoEmitida`, `VehiculoActualizado` (reproyección del mostrador).

### Ordenes — §6.5
- **Responsabilidad:** consultas al buscador (ida y vuelta con foto), órdenes de desarme (State: pedida → en desarme → lista, + rechazada, esperando el auto), encaminamiento por ubicación y área (exterior / interior), dirigidas a personas, reasignación, nota libre, condición de entrega a la vista, rechazo con motivo, **prioridad "cliente esperando"** (Strategy de prioridad con límite configurable), aviso de stock existente (sin bloquear), pantalla de trabajo del día del buscador y del desarmador, tablero de órdenes.
- **Interfaz pública:** ninguna hacia otros módulos. El mostrador y la venta piden el desarme llamando al **endpoint** de Ordenes desde la SPA; la compactación conoce las órdenes abiertas por los eventos que escucha Stock (una dependencia Stock → Ordenes cerraría un ciclo).
- **Usa:** `Senias::tieneSeniaTomada` (Ventas) y `CuentaCorrienteConsulta::tieneCuenta` (Facturacion) para decidir `OrdenSinSenia`; `UbicacionVehiculo` (Predio) para encaminar.
- **Publica:** `OrdenDesarmePedida`, `OrdenSinSenia`, `OrdenTomada`, `OrdenDesarmeCompletada`, `OrdenRechazada`, `OrdenDemorada`, `ConsultaBuscadorRespondida`.
- **Consume:** `SeniaTomada` (marca la orden como señada), `VehiculoMovido` / `VehiculoRecibido` (la orden sigue al auto; sale de "esperando el auto"), `PiezaRecibidaEnDestino` (aviso al vendedor: llegó a su sucursal).

### Ventas — §6.6
- **Responsabilidad:** venta (con y sin documentación, renglón sujeto a consulta, borrador imprimible como cotización), clientes (detección de duplicado), **seña y reserva** (política por producto, 15 días, excepción con autorización, el reloj no corre si espera habilitación), lista de precios (pieza / marca / modelo / versión / combustible / año o rango / variante, con fecha de carga), piezas sin precio, **consulta del cliente** como borrador, aviso de dos vendedores con el mismo cliente.
- **Interfaz pública:** `VentaParaFacturar` (renglones, cliente, retiro), `Senias` (`marcarTomada` — la invoca la caja; `tieneSeniaTomada`), `ClienteLookup`. Expone además el endpoint de **precios sugeridos por lote** que usa el mostrador (ADR-008).
- **Publica:** `SeniaTomada`, `ReservaPorVencer`, `ReservaLiberada`, `PrecioActualizado`, `PrecioDesactualizado`, `ConsultaRegistrada`, `VentaEnviadaAFacturar`, `VentaCerrada`.
- **Consume:** `TramiteFinalizado` (reanuda el reloj de la reserva), `ConsultaBuscadorRespondida` (confirma o da de baja el renglón sujeto a consulta).

### Facturacion — §6.7
- **Responsabilidad:** comprobantes (Factura A, B, nota de crédito, comprobante interno de respaldo), **emisión por la API de Cuonti** (ADR-005: no se programa ARCA; webhook de Cuonti y reconciliación), bandeja de pendientes, remito de entrega y facturación parcial, cobros con varios medios, condición de pago y recargo de tarjeta, **cuenta corriente**, piezas con documentación **pendientes de facturar** (D-309), conceptos fuera del comprobante, **cierre de caja**, **conciliación** de extractos, gastos generales, **razones sociales** y puntos de venta.
- **Interfaz pública:** `CuentaCorrienteConsulta` (`tieneCuenta(clienteId)` — la usa Ordenes para `OrdenSinSenia`), `EmitirNotaCredito` (Posventa), `CargarACuentaCorriente` (Casos08), `ComprobantesParaLibro`, `EntregasDeVenta`.
- **Publica:** `CobroRegistrado`, `ComprobanteAutorizado`, `ComprobantePendienteArca`, `ComprobanteRechazadoArca`, `NotaCreditoEmitida`, `EntregaRegistrada`, `DiferenciaDeCaja`.
- **Consume:** `VentaEnviadaAFacturar`.

### Posventa — §6.8
- **Responsabilidad:** garantías (plazos por tipo de producto, desde la entrega), condiciones escritas, panel de reclamos **para todos los casos** (D-268), devolución y cambio con o sin reclamo, aprobación por importe, pieza que vuelve (reingreso con su oblea), **conformidad de la entrega** (firma en pantalla o adjunto).
- **Interfaz pública:** `GarantiaVigente` (`de(renglonId)`).
- **Publica:** `ReclamoRegistrado`, `ReclamoCerrado`, `PiezaDevuelta`.
- **Consume:** `EntregaRegistrada` (fija `garantia_hasta`).

### Libros — §6.9
- **Responsabilidad:** las tres salidas (ventas, remitos internos, compras) con sus columnas exactas, exportación a Excel real y PDF paginado, por razón social o todas, archivo consultable.
- **Interfaz pública:** ninguna (hoja del grafo).
- **Publica / consume:** nada. **Lee** por las interfaces de consulta `ComprobantesParaLibro`, `RemitosParaLibro`, `ComprasParaLibro`.

### Panel — §6.10
- **Responsabilidad:** indicadores por nivel (portada + detalle), tiempos de desarme, desempeño por vendedor, **conversión de consultas en venta** (D-286), exportación a Excel de cualquier listado (componente compartido del Http).
- **Interfaz pública:** ninguna.
- **Consume:** `ConsultaRegistrada`, `VentaCerrada` (tabla propia `panel_conversion_diaria`), `OrdenDesarmeCompletada` (tiempos). El resto lo lee por interfaces de consulta, con cache de 5 minutos.

### Casos08 — §6.11
- **Responsabilidad:** el circuito completo del 08 sobre un `Caso` con `TipoCaso::Formulario08`: ¿lleva factura?, espera con plazo, camino corto y largo, transferencias y sus dos demoras, trámites impositivos de entrada y salida, exención de patentes y su control de suma, estadía y flota con su seguro, cuotas de patente y multas, denuncia de venta, quién paga el mantenimiento, factura de salida, vuelta al circuito de baja.
- **Interfaz pública:** ninguna hacia otros módulos.
- **Publica:** `Caso08EsperaVencida`, `Demora08Vencida`, `CuotaPatentePorVencer`, `ExencionNoCierra`, `Caso08PasadoABaja`.
- **Consume:** `CasoRegistrado` (cuando es 08), `VentaCerrada` (venta del vehículo entero).

### Identidad — §5
- **Responsabilidad:** usuarios, login y recuperación por correo, **matriz de permisos editable** (ADR-004), roles, ajustes por persona, administradores por área, horario de acceso, **registro de actividad**, y el mecanismo transversal de **autorización de un superior** (`Autorizacion`, §6.5 "las excepciones siempre dejan huella").
- **Interfaz pública:** `PermisoResolver` (`tiene(user, permiso)`), `Autorizaciones` (`solicitar(SolicitudDeAutorizacion)`, `pendienteDe(tipo, sujeto)`; la acción la aplica el `ManejadorDeAutorizacion` que registra el módulo dueño, en la misma transacción que la aprobación), `DirectorioDePersonas` (personas por rol o permiso, la usa Avisos).
- **Publica:** `PermisosCambiados`, `IntentoFueraDeHorario`, `AutorizacionSolicitada`, `AutorizacionFueResuelta`.
- **Consume:** nada.

### Avisos — transversal (§4)
- **Responsabilidad:** avisos dentro del sistema para todos, correo opcional por usuario (arranca activado para quienes el cliente indique), correos a tramitadores **configurables por compañía** (§6.1), deduplicación, registro de qué se avisó, a quién y cuándo. Mapea evento → tipo de aviso → destinatarios (por permiso, rol o persona, configurable).
- **Interfaz pública:** `Avisar` (`a(Destinatarios, AvisoData)`).
- **Consume:** todos los eventos marcados "aviso" en §3. **Publica:** nada.

### Importacion — §10
- **Responsabilidad:** el pipeline genérico de carga (subir → leer → previsualizar → validar → aplicar), migración del sistema actual (casos, stock, clientes, marcas y modelos, compañías, transportes), planillas Excel (posiciones por sector, lista de precios, planilla del buscador), **listado diario de ventas del sistema viejo** (descuenta stock mientras convivan los dos bloques), listado diario de bajas concluidas, saldos de cuenta corriente, ventas con garantía vigente.
- **Regla:** **nunca escribe tablas ajenas**: aplica cada fila llamando a la interfaz pública del módulo dueño. Idempotente por hash de archivo + número de fila.
- **Publica:** `ImportacionAplicada`. **Consume:** nada.

## 3. Eventos de dominio

Todos extienden `App\Shared\Domain\EventoDominio` (id UUIDv7, `ocurrido_at`, `actor_id`) y se nombran en pasado con el sustantivo del cliente. Hay **dos modos** y el modo es parte del contrato del evento:

- **sync** — listener en la **misma transacción** que la acción que lo publica. Solo para reacciones que sostienen un invariante (si fallan, se deshace todo). No hacen IO externo.
- **async** — `ShouldQueue` + `afterCommit`: se encolan recién cuando la transacción confirmó. Avisos, proyecciones e indicadores. Los listeners son **idempotentes** (el id del evento se registra en `eventos_procesados` por listener).

| Evento | Publica | Consumidores (modo) | Para qué |
|---|---|---|---|
| `CasoRegistrado` | Casos | Tramites (sync), Casos08 (sync), **Stock (sync)**, Avisos (async) | crea el trámite según el tipo; abre el expediente del 08; el motor del 04CAM entra al stock; aviso al tramitador |
| `CasoEstadoCambiado` | Casos | Casos08 (después del commit), Avisos (async) | cierra el expediente del 08 anulado o histórico; correo al tramitador según la configuración de la compañía |
| `TramoIniciado` | Casos | Predio (sync), Tramites (async) | el vehículo salió: libera su zona y sector; bandeja "en camino" |
| `TramoTerminado` | Casos | Predio (sync) | llegó a ese destino del recorrido (al predio lo hace entrar la recepción) |
| `DatosDelVehiculoCambiados`, `FotosDelCasoCambiadas` | Casos | Stock proyección (async) | la consulta del mostrador muestra lo corregido en la ficha |
| `OrdenDePagoConfirmada` | Casos | Casos (después del commit) | un solo aviso al tramitador por orden |
| `DocumentoDelMotorCargado` | Casos | **Stock (sync)** | ata el formulario del motor del 04CAM a su pieza |
| `CasoVolvioALaBaja` | Casos | Tramites (sync) | el 08 que se decide desarmar queda esperando que administración elija el tipo de baja; ahí se abre su trámite |
| `VehiculoRecibido` | Predio | **Stock (sync)**, Casos (sync), Tramites (async), Ordenes (async), Avisos (async) | **carga las piezas que le corresponden como sugeridas** (no en los 08); "por identificar" avisa a administración y supervisión |
| `VehiculoMovido` | Predio | Ordenes (async), Stock (async, proyección) | la orden sigue al auto |
| `PiezaStockeada` | Stock | **Stock (sync)**, Stock proyección (async) | **genera el remito interno solo**; actualiza el mostrador |
| `PiezaMovida` | Stock | **Stock (sync)**, Stock proyección (async) | **genera el remito interno solo** |
| `PiezaRecibidaEnDestino` | Stock | Ordenes (async), Avisos (async) | aviso al vendedor: la pieza llegó a su sucursal |
| `SeniaTomada` | Ventas | **Stock (sync)**, **Ordenes (sync)**, Avisos (async) | **reserva la pieza** a nombre del cliente y **marca la orden** como señada |
| `OrdenSinSenia` | Ordenes | Avisos (async) | aviso al mando medio, **salvo cliente con cuenta corriente** (D-283): el filtro lo hace Ordenes antes de publicar, consultando `CuentaCorrienteConsulta` |
| `OrdenDesarmePedida` | Ordenes | Stock (sync), Predio (async), Avisos (async) | contador de órdenes abiertas del vehículo; **pedido de movimiento a las grúas** si el auto está donde no se desarma |
| `OrdenDesarmeCompletada` / `OrdenRechazada` | Ordenes | Stock (sync), Panel (async), Avisos (async) | la pieza sale del vehículo; tiempos de desarme; rechazo con motivo |
| `OrdenDemorada` | Ordenes (scheduler) | Avisos (async) | "ninguna orden se pasa de largo" (§12.2) |
| `TramiteFinalizado` | Tramites | Stock (async), Ventas (async), Casos (async), Avisos (async) | habilita las piezas; reanuda el reloj de la reserva |
| `ObleaAsignada` | Tramites | Stock (async, proyección), Avisos (async) | la pieza queda identificada por su oblea |
| `TramiteSinAvanzar` / `TramitePorVencer` | Tramites (scheduler) | Avisos (async) | reiterativo; alarma de los 365 días |
| `StockObleasBajo` | Tramites (scheduler) | Avisos (async) | reposición de obleas |
| `PrecioDesactualizado` | Ventas (scheduler) | Avisos (async) | precio sin actualizar hace más de N días |
| `PrecioActualizado` | Ventas | Ventas (async) | invalida la cache de precios sugeridos del mostrador (ADR-008) |
| `ReservaPorVencer` | Ventas (scheduler) | Avisos (async) | el vendedor ve las señas que vencen |
| `ReservaLiberada` | Ventas | Stock (sync) | la pieza vuelve a disponible |
| `ConsultaRegistrada` | Ventas | Panel (async) | indicador de conversión (D-286) |
| `VentaCerrada` | Ventas | Panel (async), Casos08 (async) | indicador de conversión; venta del 08 |
| `VentaEnviadaAFacturar` | Ventas | Facturacion (async) | aparece en la caja |
| `ComprobantePendienteArca` / `ComprobanteRechazadoArca` | Facturacion | Avisos (async) | contingencia de ARCA (ADR-005) |
| `EntregaRegistrada` | Facturacion | Stock (sync), Posventa (async) | la pieza sale; arranca la garantía |
| `NotaCreditoEmitida` | Facturacion | Stock (sync) | la pieza vuelve con su oblea y su historia |
| `CompactacionRegistrada` | Stock | Casos (async), Predio (async) | histórico; el lugar se libera al retirarse |
| `AutorizacionSolicitada` / `AutorizacionFueResuelta` | Identidad | Avisos (async) | pedido al superior y respuesta |
| `IntentoFueraDeHorario` | Identidad | Avisos (async) | aviso a quienes el cliente elija |

Regla para crecer: **se extiende agregando un listener, no un `if`** en la acción que publica.

## 4. Capas dentro de cada módulo

```
app/Modules/<Modulo>/
├── Contracts/        interfaz pública (interfaces + DTOs de lectura). Lo único que otro módulo importa.
├── Events/           eventos que publica el módulo (también públicos).
├── Http/             Controllers, FormRequests, Resources, routes.php
├── Application/      Actions (un caso de uso por clase), DTOs de entrada/salida, Queries (query objects)
├── Domain/           Models (entidades Eloquent), Enums, ValueObjects, States, Strategies, Rules (políticas de negocio puras), Exceptions
├── Infrastructure/   implementaciones de Contracts, adapters externos (API de Cuonti, PDF, storage), Repositories cuando hacen falta, Listeners
├── Database/         Migrations, Seeders, Factories (del módulo)
├── Providers/        <Modulo>ServiceProvider: bindings, rutas, listeners, scheduler, tablas que posee
└── README.md         reglas y secciones del documento que cubre
```

**Dependencias solo hacia adentro:** `Http → Application → Domain`; `Infrastructure` implementa interfaces de `Domain`/`Contracts`. El Domain no importa `Http`, `Application`, `Infrastructure` ni facades. Detalle y excepción de Eloquent en ADR-003.

### Dónde va cada patrón

| Patrón | Dónde vive | Ejemplos |
|---|---|---|
| **State** | `Domain/States` — una clase por estado con sus transiciones válidas; el modelo delega | `CasoEstado`, `TramiteEstado` (+ semáforo derivado), `PiezaEstado`, `OrdenDesarmeEstado`, `ComprobanteEstado` |
| **Strategy** | `Domain/Strategies`, elegida por un `Resolver` del Application | `CircuitoBaja` (`Fisica04D`, `DigitalIpv`), `CalculoPrioridadOrden`, `PoliticaSenia`, `FormatoOblea` (ADR-009), `ParserPlanillaEnte` |
| **Policy (Laravel)** | `Http`/`Application` — autorización por objeto (alcance, IDOR) alimentada por la matriz (ADR-004) | `VentaPolicy`, `CasoPolicy`, `ComprobantePolicy` |
| **Regla de negocio pura** | `Domain/Rules` — sin framework, testeable con unit tests | `CompactacionPermitida`, `CoberturaComprobante`, `TopeSector`, `LimiteClienteEsperando` |
| **Observer** | eventos de dominio + listeners en `Infrastructure/Listeners` (§3) | remito interno, avisos, proyecciones |
| **Read model** | tabla de proyección del módulo dueño + `Application/Queries` | `mostrador_piezas` (Stock, ADR-008), ocupación del predio (Predio: query de agregación sobre las ubicaciones vigentes; ~3.500 filas, no necesita materializarse) |
| **Query objects** | `Application/Queries/<Listado>Query` con filtros componibles (`Filtro` por campo) | búsqueda por pieza, RP, oblea, marca/modelo/año/versión/combustible, ubicación; bandejas del trámite |
| **Adapter** | `Infrastructure/<Externo>` detrás de un puerto del Domain | `EmisorComprobantes` → API de Cuonti (ADR-005); `LectorPdf` → poppler (ADR-009); `AlmacenArchivos` → disco privado (ADR-007) |
| **Repository** | solo donde aísla consultas complejas o la importación (ADR-003) | `PiezaProyeccionRepository`, repositorios de staging de Importacion |

## 5. Cómo se hacen cumplir los 8 invariantes

Ninguno depende de la UI. Cada uno tiene **guardia en el dominio + respaldo en la base + test con nombre de regla**.

| # | Invariante | Dominio | Base de datos | Test |
|---|---|---|---|---|
| 1 | **RP correlativo, único de por vida, nunca reutilizado** | `AsignarRp` toma el siguiente valor de `secuencias` con `SELECT … FOR UPDATE` dentro de la transacción del alta. `Caso` no tiene borrado (ni `SoftDeletes`): la anulación es un **estado** (`Anulado`) que conserva el RP. El valor inicial es el "desde qué número sigue" del día de corte (§10), cargado una vez | `UNIQUE(casos.rp)`; FKs hacia `casos` con `RESTRICT`, nunca `CASCADE`; el modelo `Caso` lanza excepción en `delete()` | `test_rp_no_se_reutiliza_al_anular_caso`, `test_altas_concurrentes_no_duplican_rp` |
| 2 | **Una oblea pertenece a una sola pieza, para siempre** | `Oblea::asignarA(Pieza)` falla si ya tiene pieza. No existe ningún caso de uso que la cambie (D-304). La corrección por pegado equivocado se resuelve **sobre la pieza** según lo que defina el cliente (§8) | `UNIQUE(obleas.numero_sin_ceros)`: la identidad de la oblea es el número sin ceros a la izquierda (8, 10 dígitos o el "RUDAC" de la factura son la misma, D-186; ADR-009 §3); `UNIQUE(obleas.pieza_vigente_id)` (una vigente por pieza; la provisoria reemplazada sigue en la misma pieza); la asignación es `UPDATE … WHERE id=? AND pieza_id IS NULL` y se verifica la fila afectada; historial de la oblea append-only | `test_oblea_asignada_no_se_puede_asignar_a_otra_pieza`, `test_doble_clic_no_asigna_dos_veces`, `test_misma_oblea_con_y_sin_ceros_no_entra_dos_veces` |
| 3 | **Pieza sin documentación se identifica por el RP de su vehículo** | `Pieza` nace de un caso y copia su `rp`; `IdentificacionPieza` (VO) = oblea si la tiene, si no RP; excepciones explícitas: motor del 04CAM con su documento propio, y la pieza **migrada** que se compró a otro desarmadero, que no tiene caso y se identifica por su código interno (va en lugar del RP en la factura; no se inventa caso ni RP, §10) | `piezas.caso_id` y `piezas.rp` obligatorios salvo `chk_piezas_caso_legado`: `caso_id IS NOT NULL OR (origen = 'migracion' AND codigo_interno_legado IS NOT NULL)`; `chk_piezas_rp` ata `rp` a `caso_id` | `test_pieza_sin_documentacion_se_busca_por_rp`, `test_pieza_sin_caso_solo_si_es_migrada_con_codigo_interno` |
| 4 | **Vehículo partido: un solo RP, dos estructuras ubicables; la pieza apunta a la estructura** | `PartirVehiculo` crea `EstructuraVehiculo` (`Chasis` y, solo en camioneta y camión, `Cabina`) con ubicación propia; **no crea caso ni RP**. Las piezas puestas se reasignan a su estructura (D-281, D-288, D-307) | `UNIQUE(estructuras_vehiculo.caso_id, tipo)`; `piezas.estructura_id` nullable | `test_partir_vehiculo_conserva_un_solo_rp`, `test_auto_no_tiene_cabina` |
| 5 | **Marcar para compactar no libera el lugar** | `MarcarParaCompactar` solo cambia el estado. El lugar lo libera únicamente `RegistrarRetiroVehiculo` (Predio), al cerrar la ubicación vigente | ocupación = ubicaciones con `retirado_at IS NULL` | `test_marcar_para_compactar_no_libera_el_sector` |
| 6 | **Solo se compacta un vehículo dado de baja, y nunca algo pagado sin autorización** | `CompactacionPermitida` (regla pura) consulta `TramiteDeCaso::estaDadoDeBaja` (= baja registral hecha: hay formulario de baja registrado para el caso —en el 04CAM, el del chasis— y no es un 08, salvo un 08 vuelto al circuito de baja; D-150), piezas **puestas** señadas o comprometidas (estado propio de Stock) y el contador de órdenes abiertas del vehículo (alimentado por los eventos de Ordenes); si falta algo, lanza `RequiereAutorizacion` (lo resuelve `Autorizaciones`) | — | `test_compactar_vehiculo_con_pieza_seniada_exige_autorizacion` |
| 7 | **Antes de facturar por menos de lo que la forma de pago deja documentado, el sistema avisa y la diferencia queda confirmada** (D-282, §6.7: "avisar antes de emitir. Qué se factura y cómo sigue siendo decisión de Aval") | `CoberturaComprobante` (regla pura) **devuelve una advertencia, no lanza**. Se mide **por venta, acumulado**: lo facturado en todos los comprobantes fiscales de la venta contra lo cobrado con medios "documentados" (la lista es un parámetro), para no dar avisos falsos en la facturación parcial. Si hay diferencia, `EmitirComprobante` exige `confirmar_cobertura = true` y registra quién confirmó, cuándo y por cuánto (+ registro de actividad). No pide autorización de un superior (no está entre las excepciones de §6.5) | sin `CHECK` ni trigger: guarda la instantánea `importe_documentado_minimo` y `cobertura_confirmada_por` / `_at` | `test_factura_por_menos_de_lo_documentado_avisa_y_exige_confirmacion`, `test_sin_confirmacion_no_se_emite` |
| 8 | **Toda venta queda registrada, con factura o comprobante interno** | `CerrarVenta` crea en la misma transacción el comprobante fiscal (aunque quede **pendiente** de ARCA) o el comprobante interno de respaldo, según lo que marque Aval por renglón; no hay otro camino a `Cerrada` | verificación nocturna `integridad:verificar` (venta cerrada sin comprobante → aviso) | `test_cerrar_venta_sin_comprobante_es_imposible` |

Reglas hermanas que se hacen cumplir igual: **no se factura ni se entrega una pieza sin habilitar** (`HabilitacionPiezas`, §6.3); **Caso Complicado bloquea el desarme** (`CasoBloqueos` en `PedirDesarme`); **un sector lleno no se puede elegir**, y tampoco una zona llena: cada una tiene su tope propio y se verifican los dos (`TopeSector` con `FOR UPDATE` sobre la zona y el sector, D-246).

## 6. Flujo de una request

```
SPA (cookie Sanctum + X-XSRF-TOKEN [+ Idempotency-Key])
 → /api/v1/<modulo>/...                           routes.php del módulo
 → middleware: auth:sanctum · franja.acceso · throttle · idempotencia · registro.actividad
 → FormRequest: authorize() = permiso de la matriz; rules() = forma del dato
 → Controller (delgado): $request->toData() → Action
 → Action::execute(DTO, Actor):
       Gate/Policy del objeto (alcance, IDOR)
       DB::transaction {
           reglas de dominio · transiciones de estado · persistencia
           eventos sync
       }
       eventos async (afterCommit)
 → API Resource (oculta lo que el permiso no deja ver, p. ej. precios)
 → { data, message, errors }
```

### Convención de respuesta

Todas las respuestas, éxito o error, tienen la misma forma. Un `ApiResponse` del Shared y el `Handler` de excepciones la garantizan.

```json
{ "data": { }, "message": "Caso registrado con RP asignado.", "errors": null }
```

| Situación | HTTP | `data` | `errors` |
|---|---|---|---|
| éxito | 200 / 201 | recurso o colección | `null` |
| listado | 200 | colección + `meta` de paginación (por defecto, 25 por página) | `null` |
| validación de forma | 422 | `null` | `{ "campo": ["mensaje"] }` |
| regla de negocio violada (`ReglaDeNegocioException`) | 422 | `null` | `{ "regla": "codigo_estable", "detalle": "texto para el usuario" }` |
| hace falta autorización de un superior (`RequiereAutorizacion`) | 409 | `null` | `{ "autorizacion": { "tipo": "...", "motivo": "..." } }` → la SPA ofrece pedirla |
| hace falta confirmar un aviso (p. ej. facturar por menos de lo documentado, invariante 7) | 409 | `null` | `{ "confirmacion": { "tipo": "...", "detalle": "..." } }` → la SPA muestra la diferencia y reenvía con la confirmación |
| sin sesión / sin permiso / fuera de horario | 401 / 403 | `null` | `{ "acceso": "codigo" }` (403 también para objeto ajeno: no se revela si existe) |
| reenvío idempotente | el código original | la respuesta original | — |

Los `message` y `detalle` están en el idioma del cliente y **nunca** muestran códigos internos (P-XX, D-XXX, ADR) ni stack. Los IDs que salen en la API son **UUIDv7** (las claves internas son enteros); eso habilita los IDs generados en el celular sin señal (ADR-006).

## 7. Configuración de negocio

Ningún número de negocio es una constante (§3 "sin números mágicos"). Viven en la tabla **`parametros`**, editable desde el panel por quien tenga `parametros.editar`, con historial.

- **Modelo:** `parametros(clave UNIQUE, modulo, tipo [dinero|dias|dias_habiles|entero|porcentaje|booleano|lista|hora], valor JSON, descripcion, updated_by, updated_at)` + `parametros_historial` (append-only: quién, cuándo, valor anterior y nuevo).
- **Acceso tipado:** cada módulo declara sus claves en un enum propio `app/Modules/{Modulo}/Contracts/{Modulo}Parametro` (implementa `ParametroDelModulo`): un case por clave, que sabe su tipo, su descripción y **su valor inicial** (`null` = "a definir"). `ModuleServiceProvider` lo registra solo, así ninguna línea toca un archivo compartido. El código pide `app(Parametros::class)->dinero(VentasParametro::SeniaUmbralPagoCompleto)`; nunca la clave suelta. Un parámetro "a definir" lanza `ParametroSinValorException` (422 `parametro_sin_valor`): nunca se inventa un número. Cache invalidada al guardar. El seeder siembra los nuevos y **nunca pisa** un valor ya guardado.
- **Permisos:** igual, cada módulo declara los suyos en `Contracts/{Modulo}Permiso` (implementa `PermisoDelModulo`); el seeder sincroniza el catálogo (lo que deja de declararse queda `obsoleto`, nunca se borra). Ver ADR-004 y el README de Identidad.
- **Instantánea en la entidad:** cuando un valor fija un plazo, se **copia al crear** la entidad (`reserva_hasta`, `garantia_hasta`, `vence_tramite_at`). Cambiar el parámetro rige de ahí en adelante, no reescribe lo ya pactado.
- **Días hábiles:** calendario `feriados` editable + sábados y domingos.
- **Etiquetas de estado:** tabla `etiquetas_estado (maquina, valor, etiqueta, color)`: el *valor* es estable, la palabra que ve el cliente se edita (§8). Cada enum de estado implementa `EstadoConEtiqueta` y el módulo lo declara en `estados()` de su ServiceProvider; se lee con `EtiquetasEstado::de($estado)`. Cada enum declara también `circuito()`, el nombre legible de su circuito («Estado del trámite», «Dónde está la pieza»): `GET /etiquetas-estado` y el PUT devuelven por fila `circuito` y `estado` (la palabra original, `etiquetaInicial()`), para que la pantalla «Palabras de los estados» muestre a qué corresponde cada palabra sin códigos internos, aunque el cliente la haya cambiado (E1-IDE-09). Nombres por máquina, con palabras del SDR: Casos — «Estado del caso» (§6.1, §6.2), «Estado de pago de la unidad» (§6.1 «su estado de pago»), «Traslado del vehículo» (§6.1 «Compra, alta del caso y traslado»), «Movimientos del caso» (§6.1 «cada movimiento»); Stock — «Confirmación de la pieza» (§6.2, §6.4), «Conservación de la pieza» (§6.4), «Habilitación de la pieza para la venta» (§6.3 «habilitada para la venta»), «Dónde está la pieza» (§6.4); Trámites — «Semáforo del trámite» (§6.3 «los semáforos que usan hoy»), «Estado del trámite» (§6.3).

| Clave (ejemplo) | Valor inicial | Fuente |
|---|---|---|
| `ventas.senia.umbral_pago_completo` | $100.000 | §6.6 |
| `ventas.reserva.dias` | 15 corridos | §6.6 |
| `posventa.garantia.dias_motor_caja` | 30 corridos | §6.8 |
| `posventa.garantia.dias_general` | 15 corridos | §6.8 |
| `posventa.devolucion.importe_requiere_superior` | a definir con el cliente (§8) | §6.8 |
| `tramites.plazo_fin_tramite.dias` | 365 | §6.3 |
| `tramites.reiterativo.dias_habiles` | 5 | §6.3, §8 |
| `tramites.alarma_365.dias_aviso` | [90, 30] | §6.3, D-187 |
| `ordenes.cliente_esperando.limite_por_vendedor` | a definir (§8) | §6.5 |
| `ordenes.demora.minutos_aviso` | a definir | §6.5 |
| `ventas.precio.dias_desactualizado` | a definir | §6.6 |
| `predio.sector.tope_inicial` / `predio.zona.tope_inicial` | a definir (§8); las estanterías arrancan sin tope | §6.2, D-277 |
| `stock.oblea_perdida.permite_estanteria` | no | §6.3, D-108 |
| `fotos.original_dias` | 30 | §6.1 |
| `facturacion.medios_documentados` | lista de medios (invariante 7: avisa, no bloquea) | §6.7, D-282 |
| `casos08.espera.dias` | a definir (30/60/90) | §6.11 |
| `tramites.obleas.meses_promedio_reposicion` | 3 | §6.3 |
| `arca.pendiente.minutos_aviso` | 15 | ADR-005 |

"A definir" = el valor inicial se acuerda en la entrega (§8). El parámetro existe desde el día uno; la construcción no espera.

## 8. Infraestructura de ejecución

- **Colas (Redis), un programa de Supervisord por cola:** `default`, `proyecciones` (mostrador, prioridad alta), `avisos`, `mail` (rate limit 1/s, Mailable, noreply + reply-to real), `facturacion` (envíos a Cuonti y webhooks entrantes; Cuonti serializa la numeración), `importacion`, `archivos`. Más `schedule:work`. Todo lo registra `php artisan supervisor:sync`.
- **Scheduler** (cada módulo registra lo suyo en su ServiceProvider): reservas por vencer / vencidas, precios desactualizados, trámites por vencer y reiterativos, órdenes demoradas, stock de obleas bajo, facturas del proveedor faltantes, plazos de los 08, barrido de pendientes de ARCA, verificación nocturna del mostrador e `integridad:verificar`.
- **Infra NexoSmart:** `/health`, `/errors`, canal `errors`, `ERRORS_TOKEN` (`/bug-report setup`). Raíz `{"status":"ok"}`, sin `X-Powered-By` ni `Server`, HTTPS forzado.
- **Zona horaria:** la base guarda UTC; las reglas de fecha (días hábiles, franja de acceso, vencimientos) se calculan en `America/Argentina/Buenos_Aires`.
- **Dinero:** entero en centavos (`Importe`), nunca `float`. Porcentajes en puntos básicos.
- **Librerías base** (mantenidas y livianas): Pest (con `arch()`), Larastan, `openspout/openspout` (Excel por streaming, §6.9/§6.10), `barryvdh/laravel-dompdf` (remitos, orden de traslado, carátula, libros paginados), `intervention/image` v3 (ADR-007). Sin paquete de permisos (ADR-004).

## 9. Mapa sección del documento → módulo

| Sección | Módulo(s) | Nota |
|---|---|---|
| §4 Cómo se va a usar | frontend (PWA, ADR-006), Avisos, Identidad | cargas que se guardan solas, sin señal, recuperación por correo |
| §5.1–5.2 Personas y permisos | Identidad | ADR-004 |
| §6.1 Compra, alta, traslado | Casos (+ Predio para la pantalla de logística) | 04C y 04CAM son el circuito del caso |
| §6.2 Recepción en el predio | Predio (+ Stock para las piezas sugeridas) | |
| §6.3 Trámite y obleas | Tramites | ADR-009 |
| §6.4 Stock y ubicaciones | Stock (+ Predio, dueño de `ubicaciones`) | ADR-008 (mostrador) |
| §6.5 Consultas y órdenes | Ordenes (+ Stock para equivalencias) | |
| §6.6 Ventas, señas, precios | Ventas | |
| §6.7 Facturación, cobros, cta cte, bloque administrativo | Facturacion | ADR-005 |
| §6.8 Garantías y posventa | Posventa | |
| §6.9 Libros | Libros | |
| §6.10 Panel | Panel | |
| §6.11 Casos 08 | Casos08 (sobre Casos y Facturacion) | |
| §8 Definiciones durante el desarrollo | `parametros`, `etiquetas_estado`, matriz de permisos | configuración, no código |
| §10 Carga de la información | Importacion | |
| §12 Criterios de aceptación | 1: Stock (mostrador) · 2: Ordenes · 3: Facturacion · 4: Libros · 5: Tramites · 6: Ventas+Facturacion · 7: Casos · 8: Predio+Stock | matriz de trazabilidad de QA |
| Transversal "excepciones con huella" (§6.5) | Identidad (`Autorizaciones`) | |

## 10. Qué revisa el CTO en cada PR estructural

- Ningún módulo importa nada de otro salvo `Contracts` y `Events` (test de arquitectura, ADR-002).
- Ninguna consulta toca una tabla que el módulo no posee (ADR-002).
- Una Action por caso de uso, transacción explícita, eventos con su modo declarado (ADR-003).
- Cada endpoint con permiso y Policy de objeto, con test permitido / denegado / IDOR (ADR-004).
- Sin números de negocio en el código: todo valor viene de `parametros`.
