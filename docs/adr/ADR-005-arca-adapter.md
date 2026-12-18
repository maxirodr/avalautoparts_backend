# ADR-005 — Facturación electrónica: Aval emite por la API de Cuonti

- **Estado:** aceptado en lo principal (Juani, 18-dic-2026: *"para ARCA acordate que tenemos Cuonti, la key, eso ya está programado"*) · **las dos brechas quedaron cerradas en producción de Cuonti el 18-dic-2026** (commit `fd4bfb3d` de `contador_digital`): punto de venta por comprobante y nota de crédito por renglones. **Aceptado completo.**
- **Rol:** CTO / Arquitecto.
- **Reemplaza** a la versión anterior de este ADR, que proponía un adapter propio contra WSAA/WSFEv1.
- **Fuentes:** documento v2.1 §6.7 y §11 (Entrega 3); contrato de la API: `C:\NexoSmart\Projects\contador_digital\docs\api-publica\GUIA-IA.md` (§1 reglas, §5 flujo, §8 idempotencia, §10 webhooks, §15 checklist), `SPEC.md`, `openapi.yaml` y el SDK PHP `packages/cuonti-php`.

## Contexto

Aval necesita Factura A, Factura B y notas de crédito con CAE (§6.7), varias razones sociales con su certificado, contingencia si ARCA no responde y **ninguna operación facturada dos veces**. NexoSmart ya tiene eso resuelto y en producción en Cuonti: la API privada `/pub/v1` ("Cuonti es a los sistemas de NexoSmart lo que Mercado Pago es a Cuonti"), que ya usan otros sistemas del portfolio. Cuonti es **el único emisor fiscal** de NexoSmart: numeración serializada, CAE, PDF y Libro IVA. Reimplementar WSAA/WSFE en Aval duplicaría lo más delicado del sistema.

§6.7 dice que *"la facturación va dentro del sistema, no en un servicio aparte"*: lo que promete es que **el usuario no carga la venta dos veces ni entra a otro sistema**. Se cumple igual: todo se opera desde Aval; Cuonti queda detrás, invisible para el cliente.

## Decisión

1. **Aval es una integración de Cuonti.** Una credencial `ck_sandbox_…` para desarrollo y staging, y una `ck_live_…` para producción, las dos **solo en el `.env` del backend** (nunca en el front, en el repo, en fixtures ni en logs). El navegador jamás habla con Cuonti.
2. **Cada razón social de Aval es una cuenta de Cuonti** (`POST /cuentas` con `external_ref = razon-social-<id>`), con su CUIT, su certificado y sus puntos de venta. `razones_sociales.cuonti_cuenta_id` guarda el `cta_…`. **Siempre se manda `Cuonti-Cuenta`**, aunque hoy haya una sola razón social (§6.7: la segunda se activa sin rehacer nada).
3. **Puerto del dominio** en `Facturacion`: `EmisorComprobantes` con `emitir(SolicitudComprobante): ResultadoEmision`, `emitirNotaCredito(...)`, `consultar(external_ref)`. Una sola implementación de infraestructura, `CuontiEmisorComprobantes`, sobre el SDK `cuonti-php`, y un **doble para tests y para la puerta de staging** (`FakeEmisorComprobantes`), imposible de activar en producción.
4. **El renglón (§6.7, D-306)** se arma en el dominio de Aval y viaja ya resuelto: `codigo` = RP (≤ 50), `descripcion` = nombre de la pieza + oblea (RUDAC) + RP (+ certificado de baja y número de 04D o IPV cuando corresponde; ≤ 255), `cantidad`, `unidad_medida`, `precio_unitario`, `bonificacion_porcentaje`. Las piezas sin documentación: nombre + RP. Una oblea va **solo en el renglón de su propia pieza** (D-304, D-309).
5. **Tipo de comprobante**: Aval decide A o B por la condición de IVA del cliente y la manda explícita (o `auto`, que da el mismo resultado: RI→RI = A, resto = B). El **comprobante interno de respaldo** no pasa por Cuonti: es un documento de Aval.
6. **Idempotencia en las dos capas del contrato**:
   - `external_ref` = id estable del comprobante en Aval (`comprobante-<uuid>`); la NC lleva el suyo (`nc-<uuid>`). Es la red de seguridad sin vencimiento.
   - `Idempotency-Key` **derivada del pedido** (`sha256(external_ref | json canónico)`), nunca aleatoria por intento — el SDK ya lo hace.
   - `200` y `202` son éxito; `200` = ya existía, no se duplicó.
7. **Asíncrono y con contingencia (§6.7 "si ARCA no responde")**: la venta y el cobro se registran en Aval **en la misma transacción** que crea el `Comprobante` en estado `pendiente`; el envío a Cuonti es un **job en cola** (después del commit). Cuonti responde `202 procesando`; el CAE llega por **webhook** `comprobante.autorizado` / `comprobante.rechazado` / `nota_credito.autorizada`, con firma verificada sobre el cuerpo crudo (±300 s, comparación en tiempo constante, dedupe por `entrega_id`, procesamiento en cola). **Reconciliación por polling** (`GET /comprobantes?external_ref=`) de lo que siga `procesando` pasado un rato. Si Cuonti mismo no responde (5xx, timeout), el job reintenta con backoff y **la misma** clave; la pieza se puede entregar con su remito y el comprobante queda en la **bandeja de pendientes** con aviso (§6.7).
8. **Un rechazo de ARCA no se reintenta solo**: queda `rechazado` con su `error.code` a la vista en la bandeja, y re-emitir exige que una persona corrija la causa (nuevo `external_ref` derivado). Se ramifica por `error.code`, nunca por el mensaje; se loguea el `request_id`.
9. **Datos que vuelven** (CAE, número, punto de venta, fecha, PDF) se guardan en el `Comprobante` de Aval: de ahí salen el libro de ventas del ente (§6.9), la lista de pendientes de facturar con el comprobante en que se facturó cada pieza (D-309) y el cruce venta ↔ comprobante (§6.7).
10. **Certificado**: los avisos `cuenta.certificado_por_vencer` / `_vencido` se convierten en **avisos de Aval** a quien tenga el permiso de facturación de esa razón social. El alta y renovación del certificado de Aval la hace NexoSmart con ellos (es lo que §11 llama "lo que hay que gestionar ante ARCA").
11. **Entornos**: desarrollo y staging contra la credencial **sandbox** (homologación, sin valor fiscal) — es exactamente la prueba de aceptación de la Entrega 3 (*"facturan un día completo contra el entorno de homologación de ARCA"*). La puerta de staging por roles usa el doble; la sandbox real se usa de a un runner.

## Brechas de la API de Cuonti — cerradas (en producción desde el 18-dic-2026)

Juani las derivó a la sesión de Cuonti el 18-dic y quedaron en producción el mismo día (`contador_digital` `fd4bfb3d`, contrato en `docs/api-publica/GUIA-IA.md`):

1. ✅ **Punto de venta por sucursal.** `POST /comprobantes` acepta `punto_venta` opcional: el **número** de ARCA (nunca un id), validado contra los puntos de venta activos de la cuenta (`422 punto_venta_invalido` con `details.puntos_venta`). Si viene, gana sobre el predeterminado sin cambiarlo; cada punto de venta numera por su cuenta. Sin `punto_venta` y con varios activos sin predeterminado → `422 cuenta_punto_venta_ambiguo`.
   - **Cómo lo usa Aval:** **siempre** manda `punto_venta`: el de la caja/sucursal desde la que se cobra (§6.7, *"cada cajero factura lo de su sucursal"*). Nunca depende del predeterminado de la cuenta. El número de punto de venta de cada caja es un dato configurable de la sucursal en Aval. `punto_venta` es parte del cuerpo: entra en el cálculo de la `Idempotency-Key`.
   - `GET /cuenta/puntos-venta` lista los válidos: el panel de Aval lo usa para validar la configuración de cada caja antes de facturar.
2. ✅ **Nota de crédito por renglón.** `POST /comprobantes/{id}/notas-credito` acepta `renglones` (mismo esquema que `items`), **excluyente con `monto`**. El total sale de los renglones con el mismo cálculo de IVA; cada renglón tiene que usar un IVA que la factura tuvo (`422 payload_invalido`), y no puede superar lo que queda por acreditar (`422 nota_credito_excede_saldo`). La NC sale con el punto de venta **de la factura** (no acepta `punto_venta`) y su PDF nombra la pieza devuelta.
   - **Cómo lo usa Aval:** la NC de una devolución (§6.7, §6.8) se emite **por renglones**: uno por pieza que vuelve, con su descripción. Aval guarda además qué renglón de su venta y qué oblea cubre cada renglón de la NC (el libro de ventas lo arma Aval).

## Alternativas descartadas

- **Adapter propio WSAA/WSFEv1 en Aval** (la versión anterior de este ADR): duplica numeración, tokens, certificados y contingencia que ya están resueltos y probados en Cuonti; dos emisores fiscales en NexoSmart.
- **Copiar los módulos fiscales de Cuonti a Aval** (D-118 ya lo descartó): trae la complejidad contable de Cuonti y se desincroniza.

## Consecuencias

- La Entrega 3 se achica: el ítem "ARCA" pasa de construir un emisor a **integrar una API ya hecha** (checklist §15 de la guía). Se puede integrar contra sandbox desde la Entrega 1 sin mostrarlo.
- Aval depende de la disponibilidad de Cuonti; la bandeja de pendientes y el reintento cubren la caída igual que cubrirían la de ARCA.
- El rate limit es de 60 req/min por credencial (compartido por todas las cuentas): sobra para ~1.200 operaciones/mes, pero el polling de reconciliación tiene que ser espaciado.
- Las brechas 1 y 2 se resolvieron en el repo de Cuonti, con su propia suite (`phpunit.pub.xml`); Aval solo consume el contrato publicado.
