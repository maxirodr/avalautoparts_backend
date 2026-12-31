# ADR-001 — Glosario: cómo se nombra el dominio en el código

- **Estado:** propuesto (Sprint 0, 18-dic-2026) — lo aprueba Juani junto con la arquitectura.
- **Rol que lo firma:** CTO / Arquitecto.
- **Fuente:** documento del sistema v2.1 (`C:\NexoSmart\Projects\avalautoparts\docs\sdr\sdr-final.md`), §1 "vocabulario" del prompt de desarrollo.

## Contexto

El cliente habla con palabras propias (RP, oblea, seña, batea, semáforo, corte) que no tienen traducción fiel al inglés. Traducirlas obliga a cada persona —y a cada agente de IA— a mantener una tabla mental de equivalencias, y es la fuente clásica de bugs de entendimiento ("¿`Sticker` es la oblea o la etiqueta del 04D?"). A la vez, el framework (Laravel, React) y las palabras técnicas genéricas están en inglés.

## Decisión

**Una sola regla, sin excepciones caso por caso:**

1. **Los sustantivos del dominio se escriben con la palabra del cliente, en español, sin tildes y con `ñ → ni`.** Clases, tablas, columnas, enums, rutas de la API, carpetas de features: `Caso`, `Oblea`, `Senia`, `Compania`, `OrdenDesarme`.
2. **Todo lo técnico va en inglés**: verbos de métodos y casos de uso, sufijos de capa y palabras del framework. `RegisterCasoAction`, `AssignObleaToPieza`, `CasoController`, `CasoResource`, `ObleaRepository`, `findByRp()`, `isApto()`.
3. **Lo que provee el framework conserva su nombre en inglés**: `User`, `Role`, `Permission`, `notifications`, `jobs`, `personal_access_tokens`. El rol de negocio se llama igual en la UI ("Vendedor"), pero la entidad técnica es `Role`.
4. **Tablas**: snake_case, plural en español: `casos`, `piezas`, `obleas`, `ordenes_desarme`, `senias`, `companias`. **Columnas**: snake_case en español para lo de dominio (`fecha_fin_tramite`, `numero_siniestro`) y en inglés para lo técnico (`created_at`, `deleted_at`, `idempotency_key`).
5. **Enums**: el *case* interno es estable y en español sin tildes (`OrdenDesarmeEstado::EnDesarme`); **la etiqueta que ve el cliente es configuración** (§8: "las palabras exactas de cada estado"), nunca el nombre del *case*.
6. **En el frontend**: carpetas de features con el nombre del módulo en minúscula (`src/features/casos`), componentes en PascalCase con el sustantivo del cliente (`CasoFicha`, `ObleaScanner`), hooks `use*` (`useCasoByRp`).
7. 🔴 **Nunca en texto que vea el cliente**: códigos internos (P-XX, D-XXX, RN-XX, ADR-XXX), *"en negro"* (se dice **con / sin documentación** y **comprobante interno de respaldo**), *"Ruta 3"* (se dice **Ruta**).

## Glosario

| Palabra del cliente | En el código | Qué es | Sección |
|---|---|---|---|
| Caso | `Caso` | El expediente de un vehículo comprado: lo que da de alta administración. Lleva el RP. | 6.1 |
| RP | `Rp` (value object) | Número interno correlativo del vehículo. **Único de por vida, nunca se reutiliza**, ni si el caso se anula. Se asigna en el alta, aunque el vehículo esté en tránsito. | 6.1 |
| Vehículo / ficha | `Vehiculo` | Los datos físicos del vehículo de un caso: dominio, marca, modelo, año, motor, chasis, combustible, GNC, color. 1:1 con `Caso`. | 6.1 |
| Tipo de caso | `TipoCaso` (enum) | `Baja04D`, `Ipv`, `Baja04C`, `Baja04Cam`, `Formulario08`. | 6.1 |
| Variante del 08 | `Variante08` (enum) | `RecuperoRobo`, `PagoDiferencia`, `PagoDiferenciaFacturado`. | 6.1, 6.11 |
| Compañía / tramitador | `Compania`, `Tramitador` | La aseguradora que asigna el vehículo y sus contactos. | 6.1 |
| Transporte / grúa | `Transporte` | Propios o de terceros. | 6.1 |
| Traslado / tramo | `Traslado`, `TramoTraslado` | El viaje del vehículo, tramo por tramo, con costo. | 6.1 |
| Batea | `Batea` | Varios vehículos trasladados juntos; el costo se reparte en partes iguales. | 6.1 |
| Orden de traslado | `OrdenTraslado` | El impreso que sale de la ficha. | 6.1 |
| Pedido de movimiento | `PedidoMovimiento` | Lo que se le pide al equipo de grúas (incluye lo que genera una orden de desarme sobre un vehículo que está donde no se desarma). | 6.2, 6.5 |
| Documento del caso | `DocumentoCaso` | Título, formulario firmado, certificado de baja, planilla del ente, factura del proveedor, constancia del ingeniero… | 6.1, 6.3 |
| Factura del proveedor | `FacturaProveedor` | Puede cubrir varios vehículos. | 6.1 |
| Orden de pago | `OrdenPago` | Un pago que cubre varias facturas del proveedor. | 6.1 |
| Gasto | `GastoCaso` / `GastoGeneral` | Del vehículo (trámite, traslado, reparación) o general (§6.7). | 6.1, 6.7 |
| Caso complicado | `caso.complicado` + permiso protegido | Bloquea el desarme. | 6.1 |
| Ubicación | `Ubicacion` | Cada uno de los cinco lugares (Centro, Ruta, Parque Industrial, Garrafas, La Loma) y los depósitos de terceros, **con funciones editables** (`FuncionUbicacion`: vende, desarma exterior, desarma interior, guarda autos, guarda autopartes). | 6.2, 6.4 |
| Predio | `Ubicacion` con función "guarda autos" | Donde están los vehículos. En la UI se dice "predio". | 6.2 |
| Zona / sector | `Zona`, `Sector` | Letra + número dentro de un predio, **con tope de vehículos** editable. | 6.2 |
| Depósito de autopartes | `Ubicacion` con función "guarda autopartes" | Donde se pegan las obleas y se ubican las piezas (lo que en Ruta llaman "el taller"). | 6.4 |
| Estantería | `Estanteria` | Sector con nombre dentro de un depósito de autopartes, con capacidad opcional. | 6.4 |
| Sucursal | `Ubicacion` con función "vende" | Donde el cliente retira. | 6.4 |
| Estructura del vehículo | `EstructuraVehiculo` (`TipoEstructura`: `Chasis`, `Cabina`) | Las partes ubicables de un vehículo partido. **Un solo RP, dos estructuras con ubicación propia** (la cabina solo en camioneta y camión). Una pieza puede apuntar a una estructura. Partir = `PartirVehiculoAction`; el grupo de una pieza (suelta / chasis / cabina) se deriva de su estructura. | 6.4 |
| Planilla del buscador | `TipoImportacion::PlanillaBuscador` · `RevisionDelBuscador` | Lo que el buscador tiene anotado de cada vehículo: qué piezas siguen puestas y en qué estado. Se carga con la herramienta de importación y confirma o descarta las sugeridas. | 10, 11 |
| Recepción | `Recepcion` | El registro del receptor en el predio: apto / no apto, diferencias contra las fotos, fotos, comentario. | 6.2 |
| Por identificar | `Caso` en estado `PorIdentificar` | Vehículo que llegó sin caso cargado. | 6.2 |
| Pieza | `Pieza` | Una pieza concreta de un vehículo concreto. Grupo: suelta / chasis / cabina. **Sugerida** o **confirmada**. Con o sin documentación. | 6.2, 6.4 |
| Pieza del catálogo | `PiezaCatalogo` | El listado oficial del ente (código, clasificación APC / C, asterisco = requiere ingeniero), activable con fecha. | 6.3 |
| Pieza sugerida / confirmada | `Pieza.confirmacion` (`Sugerida`, `Confirmada`, `Descartada`) | Lo que el sistema propone vs. lo que alguien verificó. | 6.2, 10 |
| Con / sin documentación | `Pieza.con_documentacion` | Con oblea del ente (o el documento del motor del 04CAM) / identificada por el RP. | 6.4 |
| Oblea / RUDAC | `Oblea`, `NumeroOblea` (value object) | La etiqueta del ente. **Atada a una sola pieza de por vida — nunca se reasigna.** Formatos que conviven: histórica (8 dígitos, código de barras), etiqueta del 04D (10 dígitos), nueva (2 letras + 8 dígitos, QR); extensible. | 6.3 |
| Tipo de oblea | `TipoOblea` (enum) | `Historica`, `Provisoria`, `Definitiva`. | 6.3 |
| Stock de obleas | `CompraObleas`, `Oblea.estado` | Compradas, llegadas, asignadas, disponibles por número, dadas de baja / denunciadas. | 6.3 |
| Trámite / baja | `Tramite` | La gestión ante el ente de un caso. Circuito: `CircuitoBaja::Fisica04D` o `::DigitalIpv`. | 6.3 |
| Formulario de baja | `FormularioBaja` | Un caso puede tener más de uno (04CAM: chasis y motor). | 6.1 |
| Semáforo | `SemaforoTramite` (enum) | `Rojo` (sin enviar), `Blanco` (enviado, esperando), `Azul` (finalizado). Etiquetas configurables. | 6.3 |
| Fecha de fin de trámite | `tramite.fecha_fin_tramite` | Arranca los 365 días. | 6.3 |
| Planilla del ente | `PlanillaEnte` | El PDF que se importa y del que salen piezas y obleas. | 6.3 |
| Planilla de individualización | `PlanillaIndividualizacion` | El PDF del ente que se imprime para el sector que pega obleas. | 6.3 |
| Reiterativo | `ReenvioTramite` | El reenvío de la planilla pasado el plazo configurado. | 6.3 |
| Constancia del ingeniero | `ConstanciaIngeniero` | Informe firmado + constancia, para las piezas con asterisco. | 6.3 |
| Número grabado | `Pieza.numero_grabado` | Motor / chasis: obligatorio para recuperar esas piezas. | 6.3 |
| Consulta al buscador | `ConsultaBuscador` | El ida y vuelta vendedor ↔ buscador. **No confundir con la consulta del cliente.** | 6.5 |
| Consulta del cliente | `ConsultaCliente` | El borrador que deja el vendedor desde la búsqueda; alimenta el indicador de conversión. | 6.6, 6.10 |
| Orden de desarme | `OrdenDesarme` | `EstadoOrden`: `Pedida → EnDesarme → Lista` (+ `EsperandoAutorizacion`, `EsperandoAuto`, `Rechazada`; dudas.md DN-84). Abierta = todavía no está lista ni rechazada: una sola por pieza. `AreaDesarme`: `Exterior` / `Interior`. | 6.5 |
| Mi trabajo de hoy | `TrabajoDelDia` (query) | La pantalla que comparten el buscador y el desarmador: las consultas y las órdenes que les llegan hoy, donde trabajan. | 6.5 |
| Mensaje de la consulta | `MensajeConsulta` | Cada ida o vuelta del hilo vendedor ↔ buscador, con su foto. | 6.5 |
| Cliente esperando | `OrdenDesarme.prioridad = ClienteEsperando` | Con límite por vendedor (configurable) y autorización para pasarlo. | 6.5 |
| Rechazo | `RechazoOrden` | Con motivo obligatorio (`MotivoRechazo`: rota, no era, no está, otro). Si corrige el stock lleva `EstadoAjusteDeStock`: `Pendiente → Aplicado` / `NoAprobado`. | 6.5 |
| Faltante | `Faltante` | La pieza que no está donde el sistema dice. | 6.4 |
| Compactación | `Compactacion` (`EstadoCompactacion`, `ViaCompactacion`) | La marca «listo para compactar» de un vehículo o de una parte del partido, con lo que el sistema controló al marcarlo. No libera el lugar: eso pasa con el retiro. | 6.4 |
| Candidato a compactar | `UnidadACompactar` | Un vehículo dado de baja (o una parte del partido) que sigue parado en un predio o en el depósito. | 6.4 |
| Retiro | `RetiroDeVehiculos`, `VehiculoRetirado` | El vehículo salió del predio: recién ahí su zona y su sector quedan libres. | 6.1, 6.4 |
| Dado de baja | `BajaRegistral` | El vehículo ya no está a nombre de su titular: la baja registral está cargada en el caso. | 6.4 |
| Envío a desarme | `EnvioADesarme` (`EstadoEnvioADesarme`) | La decisión de logística de mandar un vehículo al desarme de interior, con el pedido a las grúas si hace falta. | 6.1 |
| Ajuste de stock | `AjusteStock` | Requiere autorización cuando nace de un rechazo. | 6.4 |
| Autorización de un superior | `Autorizacion` | Transversal: toda excepción que pide aprobación deja su traza. | 6.5 |
| Remito interno | `RemitoInterno` | Se genera solo al mover piezas. | 6.4 |
| Renglón del remito interno | `RemitoInternoLinea` | Una pieza del remito, con lo que decía al salir (RP, oblea, estado, estante); en destino se confirma si llegó. | 6.4 |
| Remito de entrega | `RemitoEntrega` | Al cliente; base de la facturación parcial. | 6.7 |
| Compactación | `Compactacion` | Marca "listo para compactar" (no libera el lugar) + constancia. | 6.4 |
| Corte | `Pieza` de tipo corte | Sección del vehículo que se vende. | 6.4 |
| Equivalencia | `CodigoEquivalencia` | Mismo código para la misma pieza en varios modelos, con rango de años. | 6.5 |
| Modelo de una equivalencia | `CodigoEquivalenciaItem` | Un modelo al que le sirve la pieza de un código, entre dos años (incluidos), con una nota opcional. | 6.5 |
| Stock existente | `StockExistente` | Lo que ya está en un depósito, igual o equivalente a la pieza que se quiere mandar a desarmar: dispara el aviso, no bloquea. | 6.5 |
| Más desarmados | `VehiculosMasDesarmados` | Lista de vehículos a medio desarmar, por la parte de sus piezas que ya no está puesta. Información para decidir, sin acción. | 6.5 |
| Venta / renglón | `Venta`, `RenglonVenta` | Dos secciones: con y sin documentación. Renglón sujeto a consulta. | 6.6 |
| Seña / reserva | `Senia`, `Reserva` | La seña reserva la pieza (15 días configurables) y marca la orden. | 6.6 |
| Lista de precios | `Precio` | Por tipo de pieza, marca, modelo/versión/combustible, año o rango, variante; con fecha de carga. | 6.6 |
| Cliente | `Cliente` | Ficha buscable por nombre, teléfono o CUIT. | 6.6 |
| Comprobante | `Comprobante` (`TipoComprobante`: `FacturaA`, `FacturaB`, `NotaCredito`, `InternoRespaldo`) | Lo que emite el sistema. | 6.7 |
| Pendiente de facturar | `PiezaPendienteFacturar` | Pieza con documentación vendida sin factura fiscal, con el comprobante ARCA en que luego se facturó. | 6.7 |
| Razón social / punto de venta | `RazonSocial`, `PuntoVenta` | Varias razones sociales, cada una con sus puntos de venta y su certificado. | 6.7 |
| Medio / condición de pago | `MedioPago`, `CondicionPago`, `Cobro` | Uno o varios medios por venta, con importe, plazo y recargo. | 6.7 |
| Cuenta corriente | `CuentaCorriente`, `MovimientoCuentaCorriente` | Saldos, pagos y recibos de clientes con cuenta. | 6.7 |
| Cierre de caja | `CierreCaja` | Por cajero y sucursal. | 6.7 |
| Conciliación | `Conciliacion`, `Acreditacion` | Extracto subido; lo no reconocido queda pendiente de asignar. | 6.7 |
| Reclamo / garantía | `Reclamo`, `Garantia` | Panel de reclamos para todos los casos, incluidos devolución y cambio sin reclamo previo. | 6.8 |
| Conformidad de la entrega | `ConformidadEntrega` | Firma en pantalla (trazo) o adjunto en papel. | 6.8 |
| Libros del ente | `LibroVentas`, `LibroRemitos`, `LibroCompras` | Las tres salidas imprimibles. | 6.9 |
| Aviso | `Aviso`, `AvisoDestinatario`, `PreferenciaAviso` | Dentro del sistema para todos; correo opcional por usuario. Cada destinatario (persona o tramitador) queda registrado con su canal y su estado. | 4, transversal |
| Texto armado del aviso (mensaje preseteado) | `PlantillaAviso` | Los mensajes preseteados del tracking del sistema actual, uno por movimiento; llegan con la importación (`RegistroMensajesPreseteados`) y los edita el administrador. | 4, 6.1, 10, DN-05 |
| Registro de actividad | `RegistroActividad` | Quién hizo qué, cuándo y desde dónde. | 5.2 |
| Horario de acceso | `FranjaAcceso` | Por perfil; fuera de franja no entra y avisa. | 5.2 |
| Importación (corrida) | `Importacion`, `ImportacionFila` | Un archivo cargado con la herramienta de importación: cada fila validada, cargada o rechazada con su motivo. | 10 |
| Id del sistema actual | `MapeoLegado` | Qué id nuevo le corresponde a cada id del sistema actual, para que volver a migrar no duplique. | 10 |

Lo del circuito del 08 (§6.11) usa las mismas reglas: `Caso` con `TipoCaso::Formulario08`, `TramiteImpositivo`, `ExencionPatentes`, `CuotaPatente`, `Multa`, `Estadia`, `Flota`, `DenunciaVenta`.

## Consecuencias

- Un agente que lee `ObleaAsignada` sabe exactamente de qué habla el documento, sin tabla intermedia.
- Se mezclan dos idiomas en un mismo nombre (`AssignObleaToPieza`). Es deliberado: el verbo dice qué hace el código y el sustantivo dice de qué habla el negocio.
- Si un sustantivo nuevo aparece, se agrega a esta tabla en el mismo PR que lo introduce.
