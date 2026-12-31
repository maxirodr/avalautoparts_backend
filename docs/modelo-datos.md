# Modelo de datos — Aval Autopartes · Etapa 1

- **Estado:** propuesto (Sprint 0, 18-dic-2026). **Lo aprueba Juani antes de la primera migración.**
- **Rol que lo firma:** DBA / modelado de datos.
- **Contrato:** documento del sistema v2.1 (`C:\NexoSmart\Projects\avalautoparts\docs\sdr\sdr-final.md`). Las secciones se citan como §X.Y.
- **Se alinea con:** ADR-001 (glosario), ADR-002 (monolito modular: cada tabla tiene **un** módulo dueño, FKs entre módulos **sí**, con `RESTRICT`), ADR-003 (transacciones, `lockForUpdate`, idempotencia), ADR-004 (permisos: tablas propias, sin spatie), ADR-005 (facturación por la API de Cuonti, `external_ref`), ADR-006 (outbox del celular, `borradores`), ADR-007 (`archivos`), ADR-008 (`mostrador_piezas`), ADR-009 (`NumeroOblea`, planilla del ente), `docs/arquitectura.md` (§5 invariantes, §7 parámetros, §8 dinero en centavos y UTC).
- **Fuentes de datos reales consultadas:** `estructura-sistema.md` (Cero4D), `analisis-entregables-2026-08-25.md`, `analisis-anexo-04d.md`, `analisis-planillas-dnrpa.md`, `analisis-fotos-obleas.md`, `como-funciona-aval.md`, decisiones D-016, D-033, D-107, D-112, D-276→D-281→D-288→D-307, D-282, D-283, D-286, D-304, D-309; para las dudas resueltas (`docs/dudas.md`): D-033, D-098, D-136, D-186, D-189, D-195, D-246, D-277.
- 🔴 **Todos los ejemplos de este documento son inventados** (dominio `ZZ999ZZ`, oblea `AB00000001`, RP `99001`). Ningún dato real del cliente.

---

## Índice

1. Convenciones
2. ERD general
3. ERD por módulo
4. Diccionario — Entrega 1 (detalle completo)
5. Diccionario — Entrega 2 (tablas, columnas clave, relaciones)
6. Diccionario — Entrega 3 (tablas, columnas clave, relaciones)
7. Cómo el modelo hace cumplir los 8 invariantes
8. Ubicaciones
9. Obleas
10. Estados, historial y etiquetas
11. Permisos (Identidad)
12. Parámetros de negocio
13. Idempotencia
14. Auditoría
15. Consultas pesadas
16. Migración Cero4D → modelo nuevo
17. Dudas del modelo (resueltas: `docs/dudas.md`)
18. Conteo de tablas

---

## 1. Convenciones

| Tema | Regla | Por qué |
|---|---|---|
| Motor | MySQL **8.0.32+** (recomendado 8.4 LTS), InnoDB, `utf8mb4` / `utf8mb4_0900_ai_ci` | `CHECK` se hace cumplir desde 8.0.16; columnas generadas `STORED` con índice; la collation **ai_ci** hace que "OPTICA" encuentre "ÓPTICA" |
| Nombres | ADR-001: tablas en español, plural, snake_case, sin tildes (`casos`, `ordenes_desarme`, `senias`); columnas de dominio en español (`fecha_fin_tramite`), técnicas en inglés (`created_at`, `idempotency_key`); tablas del framework en inglés (`users`, `jobs`, `sessions`). Identidad usa los nombres de ADR-004 (`permisos`, `rol_permiso`, `rol_user`…) | Un agente lee `obleas.pieza_id` y sabe de qué habla el documento |
| Clave primaria | `id BIGINT UNSIGNED AUTO_INCREMENT` | Interna. **Nunca sale por la API** |
| Id público | `uuid CHAR(36)` UUIDv7, `UNIQUE`, en toda tabla que expone la API | `arquitectura.md` §6. Además es la **idempotencia natural** de lo que se crea en el celular sin señal (ADR-003 §5): el celular genera el UUID y un reenvío choca contra el `UNIQUE` |
| Columnas estándar `[E]` | `id`, `uuid` (si se expone), `created_at`, `updated_at`, `created_by`, `updated_by` | `created_by`/`updated_by` → `users.id`, NULL = proceso del sistema |
| Tablas de historial `[H]` | `id`, `created_at`, `created_by`; **solo inserción** (append-only) | El usuario de la app en la base no necesita `UPDATE`/`DELETE` sobre ellas (propuesta de `seguridad.md` §registro) |
| Fechas | `DATETIME` en **UTC** (`$table->datetimes()`, no `timestamps()` → sin el límite de 2038); fechas de negocio sin hora como `DATE` | `arquitectura.md` §8: se guarda UTC, las reglas de calendario se calculan en `America/Argentina/Buenos_Aires` |
| Dinero | `BIGINT` en **centavos** (VO `Importe`), nunca `DECIMAL`/`FLOAT` en el código; porcentajes en **puntos básicos** (`INT`). Moneda en `CHAR(3)` solo donde puede no ser ARS | `arquitectura.md` §8 |
| Cotización | `DECIMAL(12,4)` | Es un tipo de cambio, no un importe |
| Estados | `VARCHAR(32)` con el valor del *case* del enum PHP (backed enum). **Sin `ENUM` de MySQL y sin `CHECK` de lista**, salvo donde el valor sostiene un invariante (se indica) | Agregar un estado es cambiar código, no hacer un `ALTER` sobre 175.000 filas. La palabra que ve el cliente vive en `etiquetas_estado` (§10) |
| FKs | `ON DELETE RESTRICT ON UPDATE RESTRICT` **siempre**. Única excepción: pivotes de **configuración** que no son historia (`rol_permiso` al borrar un rol no fijo y sin usuarios) → `CASCADE`, indicado en la tabla | Nada de cascadas que borren historia |
| Borrado | **No hay `SoftDeletes`** en ninguna tabla. Lo que el documento pide "anular sin borrar" es un **estado** con motivo (`casos.estado = anulado`, §6.1). Los maestros se **desactivan** (`activo = 0`). El borrado físico lo frena la FK `RESTRICT` | "Caso anulado ≠ borrado": la anulación conserva RP, historia, pago y factura a la vista para los libros |
| Tablas de otro módulo | FK **sí** (integridad); `join` desde el código **no** (ADR-002). Cada tabla lleva su **dueño** en el diccionario | ADR-002 §3 |
| Números del cliente | El **RP** es `INT UNSIGNED` (rango holgado hasta 4.294.967.295). Los números del ente (oblea, certificado, formulario) son **texto**, nunca número | Hay ceros a la izquierda y letras (§9) |

---

## 2. ERD general (alto nivel)

```mermaid
erDiagram
    casos ||--|| vehiculos : "ficha 1:1"
    casos ||--o{ documentos_caso : tiene
    casos ||--o{ traslados : "se mueve"
    casos ||--o| tramites : "baja 04D / IPV"
    casos ||--o| casos_08 : "si es 08"
    casos ||--o{ ubicaciones_vehiculo : "dónde estuvo"
    casos ||--o{ estructuras_vehiculo : "chasis / cabina"
    casos ||--o{ piezas : "una pieza sabe de qué auto salió"
    tramites ||--o{ tramite_piezas : "lista de recuperables"
    tramites ||--o{ obleas : "emitidas o asignadas"
    piezas ||--o| obleas : "oblea de por vida"
    piezas_catalogo ||--o{ piezas : "es un"
    estructuras_vehiculo ||--o{ piezas : "puesta en"
    estanterias ||--o{ piezas : "guardada en"
    piezas ||--o{ ordenes_desarme : "se pide (E2)"
    piezas ||--o{ renglones_venta : "se vende (E3)"
    ventas ||--o{ renglones_venta : tiene
    ventas ||--o{ comprobantes : "factura o interno (E3)"
    comprobantes ||--o{ comprobantes_renglones : tiene
    comprobantes_renglones }o--o| piezas : "RP + oblea de la pieza"
    comprobantes_renglones ||--o{ reclamos : "garantía (E3)"
    users }o--o{ roles : "varios roles"
```

**La cadena que el Anexo B le prometió al cliente** — *"una pieza siempre sabe de qué auto salió y una factura siempre sabe qué pieza tiene detrás"* — es literalmente `comprobantes_renglones.pieza_id → piezas.caso_id → casos.rp`, más `comprobantes_renglones.oblea_id → obleas` con una FK compuesta que impide imprimir la oblea de otra pieza (§7.2).

---

## 3. ERD por módulo

Solo claves y columnas que explican las relaciones. El detalle está en el diccionario.

### 3.1 Casos (E1) — §6.1

```mermaid
erDiagram
    companias ||--o{ tramitadores : tiene
    companias ||--o{ casos : asigna
    tramitadores ||--o{ casos : gestiona
    casos ||--|| vehiculos : "1:1"
    marcas ||--o{ modelos : tiene
    modelos ||--o{ vehiculos : es
    combustibles ||--o{ vehiculos : usa
    colores ||--o{ vehiculos : color
    casos ||--o{ casos_estados_historial : historia
    casos ||--o{ hitos_caso : "documentación, retiro, envío..."
    casos ||--o{ formularios_baja : "04D / IPV / dos 04 en 04CAM"
    casos ||--o{ documentos_caso : tiene
    tipos_documento ||--o{ documentos_caso : clasifica
    casos ||--o{ fotos_caso : tiene
    casos ||--o{ traslados : tiene
    traslados ||--o{ tramos_traslado : "tramo por tramo"
    bateas ||--o{ tramos_traslado : "viajan juntos"
    transportes ||--o{ tramos_traslado : lleva
    facturas_proveedor ||--o{ facturas_proveedor_casos : cubre
    casos ||--o{ facturas_proveedor_casos : "facturado en"
    ordenes_pago ||--o{ ordenes_pago_facturas : imputa
    facturas_proveedor ||--o{ ordenes_pago_facturas : "pagada por"
    casos ||--o{ gastos_caso : tiene
    cotizaciones_dolar ||--o{ casos : "costo en USD"

    casos {
        bigint id PK
        int rp UK "NULL solo en por_identificar"
        varchar tipo_caso
        varchar variante_08
        varchar estado
        bigint compania_id FK
        tinyint complicado
        bigint costo "centavos"
        varchar estado_pago
    }
    vehiculos {
        bigint id PK
        bigint caso_id UK
        varchar dominio
        bigint marca_id FK
        bigint modelo_id FK
        varchar submodelo
        smallint anio
        varchar tipo_vehiculo "auto camioneta camion"
    }
```

### 3.2 Tramites (E1) — §6.3

```mermaid
erDiagram
    casos ||--o| tramites : "baja"
    tramites ||--o{ tramites_estados_historial : historia
    tramites ||--o{ tramite_piezas : "declaración jurada"
    piezas_catalogo ||--o{ tramite_piezas : es
    piezas_catalogo ||--o{ piezas_catalogo_vigencias : "pedida desde / hasta"
    piezas_catalogo ||--o{ pieza_catalogo_alias : "cómo la escribe el ente"
    tramites ||--o{ planillas_ente : "PDF del ente"
    planillas_ente ||--o{ planillas_ente_filas : "una por pieza"
    tramites ||--o{ reenvios_tramite : reiterativo
    tramites ||--o| constancias_ingeniero : "piezas con asterisco"
    tramites ||--o{ pedidos_urgentes_tramite : "pedido del vendedor"
    compras_obleas ||--o{ obleas : "stock IPV"
    tramites ||--o{ obleas : "emitidas / asignadas"
    obleas ||--o{ obleas_historial : historia
    tramite_piezas |o--o| piezas : "se vuelve stock"
    obleas |o--o| piezas : "una vigente por pieza, inmutable"
    obleas |o--o| obleas : "provisoria reemplazada por definitiva"

    tramites {
        bigint id PK
        bigint caso_id UK
        varchar circuito "fisica_04d digital_ipv"
        varchar estado
        varchar semaforo "generada: rojo blanco azul"
        date fecha_fin_tramite
        datetime vence_tramite_at "instantánea"
    }
    obleas {
        bigint id PK
        varchar numero "forma con ceros, para mostrar"
        varchar numero_sin_ceros UK "identidad de la oblea (D-186)"
        varchar numero_leido "número extraído, como vino"
        varchar codigo_escaneado "contenido crudo del QR"
        varchar formato
        varchar tipo "historica provisoria definitiva"
        varchar estado
        bigint pieza_id FK "inmutable"
        bigint reemplazada_por_id FK "self, misma pieza"
        bigint pieza_vigente_id UK "generada"
    }
```

### 3.3 Predio (E1; pedidos de movimiento E2) — §6.2

```mermaid
erDiagram
    ubicaciones ||--o{ ubicaciones_funciones : "vende, desarma, guarda..."
    ubicaciones ||--o{ zonas : "predio"
    zonas ||--o{ sectores : "con tope"
    casos ||--o{ recepciones : "llegada"
    recepciones ||--o{ recepciones_diferencias : "falta / roto"
    casos ||--o{ ubicaciones_vehiculo : "historial de dónde está"
    estructuras_vehiculo ||--o{ ubicaciones_vehiculo : "chasis / cabina ubicados"
    sectores ||--o{ ubicaciones_vehiculo : "ocupa"
    estanterias ||--o{ ubicaciones_vehiculo : "chasis en depósito"
    casos ||--o{ pedidos_movimiento : "a las grúas (E2)"

    ubicaciones_vehiculo {
        bigint id PK
        bigint caso_id FK
        bigint estructura_id FK "NULL = vehículo entero"
        bigint ubicacion_id FK
        bigint sector_id FK
        bigint estanteria_id FK
        datetime desde_at "desde cuándo está parado"
        datetime retirado_at "NULL = vigente"
    }
    sectores {
        bigint id PK
        bigint zona_id FK
        smallint numero
        smallint tope
        tinyint es_provisorio
    }
```

### 3.4 Stock (E1; remitos, faltantes, compactación y equivalencias E2) — §6.4

```mermaid
erDiagram
    ubicaciones ||--o{ estanterias : "depósito de autopartes (ubicaciones es de Predio)"
    casos ||--o{ estructuras_vehiculo : "partido: chasis y cabina"
    vehiculos ||--o{ estructuras_vehiculo : "FK compuesta (caso_id, tipo_vehiculo)"
    casos ||--o{ piezas : origen
    piezas_catalogo ||--o{ piezas : es
    estructuras_vehiculo ||--o{ piezas : "FK compuesta (estructura_id, caso_id)"
    estanterias ||--o{ piezas : guarda
    piezas ||--o{ fotos_pieza : "hasta 3"
    piezas ||--o{ piezas_historial : historia
    piezas ||--|| mostrador_piezas : "proyección"
    remitos_internos ||--o{ remitos_internos_lineas : "E2"
    piezas ||--o{ remitos_internos_lineas : viaja
    piezas ||--o{ faltantes : "E2"
    casos ||--o{ compactaciones : "E2"
    codigos_equivalencia ||--o{ codigos_equivalencia_items : "E2"

    piezas {
        bigint id PK
        bigint caso_id FK "NULL solo migrada legada"
        int rp "copia inmutable"
        bigint pieza_catalogo_id FK
        tinyint con_documentacion
        varchar confirmacion "sugerida confirmada descartada"
        varchar habilitacion
        varchar situacion "puesta desarmada en_estanteria ..."
        varchar estado_comercial
        bigint estructura_id FK
        bigint estanteria_id FK
    }
    estructuras_vehiculo {
        bigint id PK
        bigint caso_id FK
        varchar tipo_vehiculo
        varchar tipo "chasis cabina"
    }
```

### 3.5 Ordenes (E2) — §6.5

```mermaid
erDiagram
    piezas ||--o{ consultas_buscador : "¿está? ¿cómo está?"
    consultas_buscador ||--o{ consultas_buscador_mensajes : "ida y vuelta con foto"
    piezas ||--o{ ordenes_desarme : "se pide"
    casos ||--o{ ordenes_desarme : "sobre el vehículo"
    ordenes_desarme ||--o{ ordenes_desarme_estados_historial : "cuánto tarda"
    ordenes_desarme ||--o{ rechazos_orden : "motivo obligatorio"
    ordenes_desarme |o--o| pedidos_movimiento : "esperando el auto"
    users ||--o{ personal_desarme : "dónde y en qué área desarma"
    ubicaciones ||--o{ personal_desarme : en
```

### 3.6 Ventas (E3) — §6.6

```mermaid
erDiagram
    clientes ||--o{ ventas : compra
    users ||--o{ ventas : "vendedor"
    ventas ||--o{ renglones_venta : "con y sin documentación"
    piezas ||--o{ renglones_venta : "la pieza"
    renglones_venta ||--o| senias : "seña"
    piezas ||--o{ reservas : "reservada a nombre de"
    senias ||--|| reservas : "la seña reserva"
    clientes ||--o{ consultas_cliente : "consulta registrada"
    consultas_cliente |o--o| ventas : "terminó en venta"
    piezas_catalogo ||--o{ precios : "lista de precios"
    piezas_catalogo ||--o{ variantes_pieza : "con lupa / LED..."
    variantes_pieza ||--o{ precios : precio
```

### 3.7 Facturacion (E3) — §6.7

```mermaid
erDiagram
    razones_sociales ||--o{ puntos_venta : tiene
    puntos_venta ||--o{ comprobantes : emite
    ventas ||--o{ comprobantes : "registrada con"
    comprobantes ||--o{ comprobantes_renglones : tiene
    piezas ||--o{ comprobantes_renglones : "RP + oblea"
    obleas ||--o{ comprobantes_renglones : "FK compuesta (oblea_id, pieza_id)"
    comprobantes ||--o| comprobantes : "NC asociada"
    ventas ||--o{ cobros : "uno o varios medios"
    medios_pago ||--o{ cobros : medio
    piezas ||--o| piezas_pendientes_facturar : "vendida sin factura"
    comprobantes_renglones ||--o| piezas_pendientes_facturar : "facturada en"
    ventas ||--o{ remitos_entrega : entrega
    remitos_entrega ||--o{ remitos_entrega_lineas : tiene
    clientes ||--o| cuentas_corrientes : "si tiene cuenta"
    cuentas_corrientes ||--o{ movimientos_cuenta_corriente : saldo
    recibos ||--o{ movimientos_cuenta_corriente : pago
    users ||--o{ cierres_caja : "cajero x sucursal x día"
    cierres_caja ||--o{ cierres_caja_medios : "por medio"
    extractos_bancarios ||--o{ acreditaciones : "lo que entró"
    acreditaciones }o--o| cobros : "asignada a"
    conceptos_gasto ||--o{ gastos_generales : concepto
```

### 3.8 Posventa (E3) — §6.8

```mermaid
erDiagram
    comprobantes_renglones ||--o| garantias : "desde la entrega"
    garantias ||--o{ reclamos : "reclamo"
    comprobantes_renglones ||--o{ reclamos : "o devolución sin reclamo"
    reclamos ||--o{ reclamos_estados_historial : recorrido
    reclamos }o--o| comprobantes : "NC por la que vuelve"
    reclamos }o--o| comprobantes : "factura por la nueva"
    remitos_entrega ||--o{ conformidades_entrega : "firma o papel"
```

### 3.9 Libros (E3) — §6.9

No son tablas: son **consultas** que el módulo Libros pide por interfaz (`ComprobantesParaLibro`, `RemitosParaLibro`, `ComprasParaLibro`, ADR-002) y una tabla propia que registra **qué se imprimió**.

```mermaid
erDiagram
    libros_emisiones {
        bigint id PK
        varchar libro "ventas remitos compras"
        bigint razon_social_id FK
        date periodo_desde
        date periodo_hasta
        int folio_desde
        int folio_hasta
        bigint archivo_id FK "PDF/XLSX congelado"
    }
```

### 3.10 Panel (E3) — §6.10

```mermaid
erDiagram
    panel_conversion_diaria {
        date fecha PK
        bigint vendedor_id PK
        int consultas_registradas
        int consultas_con_venta
    }
```
Los tiempos de desarme salen de `ordenes_desarme` (columnas `pedida_at`, `en_desarme_at`, `lista_at`) y su historial; el resto, por interfaces de consulta con cache (arquitectura §2 Panel).

### 3.11 Casos08 (E1 seguimiento; E3 facturación) — §6.11

```mermaid
erDiagram
    casos ||--o| casos_08 : "cabecera del 08"
    casos_08 ||--o{ transferencias_08 : "a Aval / al cliente / directa"
    casos_08 ||--o{ comprobantes_compra_08 : "factura o autofactura"
    casos_08 ||--o{ tramites_impositivos : "entrada y salida"
    casos_08 ||--o{ exenciones_patentes : "90 días provincia"
    exenciones_patentes ||--o{ exenciones_pasos : "con correo adjunto"
    exenciones_patentes ||--o{ exenciones_cuotas : "control de la suma"
    casos_08 ||--o{ tenencias_08 : "estadía / flota"
    tenencias_08 ||--o{ seguros_flota : seguro
    casos_08 ||--o{ cuotas_patente : mantenimiento
    casos_08 ||--o{ multas : mantenimiento
    casos_08 ||--o| denuncias_venta : "fecha + comprobante"
```

### 3.12 Identidad (E1) — §5

```mermaid
erDiagram
    users ||--o{ rol_user : tiene
    roles ||--o{ rol_user : asignado
    roles ||--o{ rol_permiso : tilda
    permisos ||--o{ rol_permiso : en
    users ||--o{ user_permiso_ajuste : "concede / quita"
    permisos ||--o{ user_permiso_ajuste : sobre
    areas ||--o{ permisos : agrupa
    areas ||--o{ roles : "del área"
    areas ||--o{ user_area_admin : "admin delegado"
    users ||--o{ user_area_admin : administra
    users ||--o{ user_ubicacion : "sucursal / predio"
    ubicaciones ||--o{ user_ubicacion : en
    users ||--o{ registro_actividad : "quién, qué, desde dónde"
    users ||--o{ autorizaciones : "pide / resuelve"
```

### 3.13 Avisos (E1) — §4 y transversal

```mermaid
erDiagram
    avisos ||--o{ avisos_destinatarios : "a quién, por dónde"
    users ||--o{ avisos_destinatarios : "bandeja"
    tramitadores ||--o{ avisos_destinatarios : "correo"
    avisos_suscripciones }o--o| roles : "por rol"
    avisos_suscripciones }o--o| users : "o persona"
    avisos_suscripciones }o--o| permisos : "o permiso"
    users ||--o| avisos_preferencias : "correo opcional"
    companias ||--o{ avisos_tramitadores : "qué aviso a quién"
    tramitadores ||--o{ avisos_tramitadores : recibe
    plantillas_aviso ||--o{ avisos : "texto armado"
```

### 3.14 Importacion (E1) — §10

```mermaid
erDiagram
    importaciones ||--o{ importaciones_filas : "una por fila"
    importaciones ||--o{ mapeo_legado : "id viejo → id nuevo"
    archivos ||--o{ importaciones : "archivo subido"
```

---

## 4. Diccionario — Entrega 1 (detalle completo)

Notación: **`[E]`** = columnas estándar (`id`, `uuid`, `created_at`, `updated_at`, `created_by`, `updated_by`); **`[H]`** = historial append-only (`id`, `created_at`, `created_by`). Toda FK es `RESTRICT/RESTRICT` salvo que se diga otra cosa. "Dueño" = módulo que posee la tabla (ADR-002).

### 4.1 Shared kernel (dueño: `app/Shared`)

#### `secuencias` — numeradores correlativos sin huecos (§6.1 RP; órdenes de traslado, bateas, órdenes de pago, remitos)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `nombre` | VARCHAR(40) | NO | **PK**. `rp`, `orden_traslado`, `batea`, `orden_pago`, `remito_interno` (E2), `comprobante_interno`, `remito_entrega`, `recibo` (E3) |
| `ultimo_valor` | BIGINT UNSIGNED | NO | Último número entregado |
| `valor_inicial` | BIGINT UNSIGNED | NO | El "desde qué número sigue" del día de corte (§10), para auditoría |
| `updated_at` | DATETIME | NO | |

Uso: siempre dentro de la transacción del alta, `SELECT ultimo_valor FROM secuencias WHERE nombre = ? FOR UPDATE` → `UPDATE … SET ultimo_valor = ultimo_valor + 1`. Detalle en §7.1. La numeración fiscal **no** va acá: la devuelve ARCA vía Cuonti (ADR-005).

#### `parametros` — valores de negocio editables (§8, arquitectura §7)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` sin `uuid` | | | |
| `clave` | VARCHAR(80) | NO | **UK**. `modulo.tema.valor` (`ventas.senia.umbral_pago_completo`) |
| `modulo` | VARCHAR(20) | NO | Dueño del parámetro |
| `tipo` | VARCHAR(16) | NO | `dinero`, `dias`, `dias_habiles`, `entero`, `porcentaje`, `booleano`, `lista`, `hora` |
| `valor` | JSON | SÍ | Tipado por `tipo` (dinero en centavos, porcentaje en puntos básicos). `NULL` = "a definir" con el cliente: leerlo lanza `parametro_sin_valor`, nunca se inventa un número |
| `vigente_desde` | DATETIME | NO | Desde cuándo rige el valor actual |
| `descripcion` | VARCHAR(255) | NO | En palabras del cliente |

#### `parametros_historial` `[H]` — cada cambio de valor, con su vigencia
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `parametro_id` | BIGINT UNSIGNED | NO | FK `parametros` |
| `valor_anterior` / `valor_nuevo` | JSON | SÍ / NO | |
| `vigente_desde` | DATETIME | NO | |
| `vigente_hasta` | DATETIME | SÍ | NULL = es el vigente |
| `motivo` | VARCHAR(255) | SÍ | |

Índice `(parametro_id, vigente_desde)`. Responde "qué umbral de seña regía el 3 de marzo" (§12).

#### `feriados` — calendario para los días hábiles (§6.3 reiterativo, §5.2 franjas)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `fecha` | DATE | NO | **PK** |
| `descripcion` | VARCHAR(80) | NO | |
| `created_by`, `created_at` | | | |

#### `etiquetas_estado` — las palabras que ve el cliente (§8 "las palabras exactas de cada estado")
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | PK |
| `maquina` | VARCHAR(48) | NO | `tramite.semaforo`, `pieza.habilitacion`, `orden_desarme.estado`… (arquitectura §7 la llama `enum`; `case` es palabra reservada en MySQL, por eso `maquina`/`valor`) |
| `valor` | VARCHAR(32) | NO | El *case* estable |
| `etiqueta` | VARCHAR(60) | NO | Lo que lee el cliente ("Esperando al ente") |
| `color` | VARCHAR(16) | SÍ | `rojo`/`blanco`/`azul` del semáforo, si se quieren conservar (§6.3) |
| `orden` | SMALLINT | NO | |
| `updated_by`, `updated_at` | | | |

UK `(maquina, valor)`.

#### `archivos` — todo archivo subido o generado (ADR-007)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `disco` | VARCHAR(20) | NO | Siempre privado |
| `ruta` | VARCHAR(255) | NO | Generada por el sistema |
| `nombre_original` | VARCHAR(255) | SÍ | |
| `mime` | VARCHAR(80) | NO | Validado por contenido |
| `bytes` | BIGINT UNSIGNED | NO | |
| `sha256` | CHAR(64) | NO | Índice. Base de la idempotencia de las importaciones |
| `ancho`, `alto` | SMALLINT UNSIGNED | SÍ | Imágenes |
| `tipo` | VARCHAR(24) | NO | `foto_vehiculo`, `foto_pieza`, `foto_recepcion`, `documento_caso`, `planilla_ente`, `constancia`, `firma`, `extracto`, `comprobante_adjunto`… (ADR-007 §1) |
| `propietario_modulo`, `propietario_tipo`, `propietario_uuid` | VARCHAR(20), VARCHAR(40), CHAR(36) | NO | El módulo dueño autoriza el acceso; índice `(propietario_tipo, propietario_uuid)`. UK `(propietario_tipo, propietario_uuid, sha256)`: la misma foto dos veces devuelve la existente |
| `subido_por` | BIGINT UNSIGNED | SÍ | FK `users` |
| `thumbnail_ruta` | VARCHAR(255) | SÍ | 400 px, generado en cola |
| `derivado_de_id` | BIGINT UNSIGNED | SÍ | FK `archivos`: la versión 3×2 apunta a la original. La original se guarda para volver a encuadrar y se purga a los `fotos.original_dias` días (DM-19) |

#### `idempotency_keys` — middleware `Idempotency-Key` (ADR-003 §5)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | PK |
| `user_id` | BIGINT UNSIGNED | NO | FK `users` |
| `key` | CHAR(36) | NO | UUID del cliente |
| `metodo`, `ruta` | VARCHAR(8), VARCHAR(160) | NO | |
| `request_hash` | CHAR(64) | NO | Mismo key con otro cuerpo → 422 |
| `status_code` | SMALLINT | SÍ | NULL mientras se procesa (bloquea el reenvío concurrente) |
| `respuesta` | JSON | SÍ | Se devuelve tal cual en el reenvío |
| `created_at`, `expires_at` | DATETIME | NO | 30 días; purga diaria |

UK `(user_id, key)`. Índice `(expires_at)`.

#### `eventos_procesados` — idempotencia de los listeners async (arquitectura §3)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `listener` | VARCHAR(120) | NO | PK compuesta |
| `evento_id` | CHAR(36) | NO | PK compuesta (UUIDv7 del evento) |
| `procesado_at` | DATETIME | NO | |

#### `borradores` — "las cargas largas se van guardando solas" (§4, ADR-006)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `user_id` | BIGINT UNSIGNED | NO | FK `users` |
| `tipo` | VARCHAR(40) | NO | `alta_caso`, `recepcion`, `venta`, `consulta_cliente` |
| `clave` | VARCHAR(64) | NO | Qué formulario (p. ej. el `uuid` del caso por identificar que se completa); UK `(user_id, tipo, clave)` |
| `payload` | JSON | NO | Lo cargado hasta ahora (nombres de ADR-006 §5) |
| `version` | INT UNSIGNED | NO | Concurrencia optimista entre pestañas |

Índice `(user_id, tipo, updated_at)`. Solo para lo que todavía no es entidad (alta del caso, recepción en curso); la venta y la consulta del cliente se guardan como lo que son, en estado borrador (ADR-006 §5). Un borrador **no consume RP** (§7.1, DM-04): el `payload` del alta guarda `rp_propuesto` **solo para mostrar**, y `secuencias` se consume recién en la transacción que confirma el alta (D-033: correlativo, no se repite nunca). Se borran físicamente al confirmarse (no son historia).

### 4.2 Identidad (dueño: Identidad) — §5, ADR-004

> ADR-004 existe (propuesto). Este modelo usa sus nombres y su fórmula. Nota de nombres: ADR-001 dice que **lo que provee el framework** queda en inglés; como la matriz es **propia** (no un paquete), las tablas de dominio de ADR-004 están en español (`permisos`, `rol_permiso`), y `users`/`roles` quedan como están.

#### `users` — las personas (§5.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `name` | VARCHAR(120) | NO | |
| `email` | VARCHAR(190) | NO | **UK**. Recuperación de contraseña por correo (§4) |
| `usuario` | VARCHAR(60) | SÍ | **UK**. El "Usuario" de la pantalla de entrar (C.0); también se entra con el correo |
| `password` | VARCHAR(255) | NO | Hash |
| `remember_token` | VARCHAR(100) | SÍ | |
| `area_id` | BIGINT UNSIGNED | SÍ | FK `areas`: a qué área pertenece (qué admin delegado la gestiona) |
| `activo` | TINYINT(1) | NO | Desactivar ≠ borrar: la persona sigue en la historia |
| `ultimo_acceso_at` | DATETIME | SÍ | |
| `email_verified_at` | DATETIME | SÍ | |

Los usuarios **no se migran** del Cero4D: se dan de alta con el cliente (§10). Tablas de framework que acompañan y no se cuentan: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

#### `areas` — Administración, Compras, Predio, Depósito y logística, Ventas, Facturación, Dirección… (§5.2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `nombre` | VARCHAR(60) | NO | **UK** |
| `activo` | TINYINT(1) | NO | |

#### `permisos` — catálogo `modulo.accion` (ADR-004 §2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | PK |
| `clave` | VARCHAR(80) | NO | **UK**. `casos.crear`, `precios.ver`, `casos.marcar_complicado`, `ventas.ver.sucursal` |
| `area_id` | BIGINT UNSIGNED | NO | FK `areas` (qué admin de área lo puede tildar) |
| `tipo` | VARCHAR(10) | NO | `lectura` / `escritura` (el rol de solo lectura solo admite `lectura`) |
| `protegido` | TINYINT(1) | NO | Caso Complicado (§5.2): solo el admin general |
| `obsoleto` | TINYINT(1) | NO | El seeder nunca borra uno asignado: lo marca |
| `descripcion` | VARCHAR(255) | NO | En palabras del cliente |
| `created_at`, `updated_at` | | | |

#### `roles` — creados por el cliente; 8 de arranque (§5.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `nombre` | VARCHAR(60) | NO | **UK** |
| `area_id` | BIGINT UNSIGNED | SÍ | FK `areas`. NULL = rol general (solo admin general) |
| `fijo` | TINYINT(1) | NO | No se borra ni se renombra |
| `solo_lectura` | TINYINT(1) | NO | |
| `externo` | TINYINT(1) | NO | Colaborador externo (§5.1); le quita protegidos aunque otro rol los dé |
| `activo` | TINYINT(1) | NO | Default 1. Un rol inactivo no da permisos (el colaborador externo arranca inactivo: "existe, no se activa", §5.1) |
| `franja_acceso` | JSON | SÍ | NULL = cualquier horario; si no, `[{"dias":[1,2,3,4,5],"desde":"08:00","hasta":"18:00"}]` (ADR-004 §7) |

#### `rol_permiso` — qué tilda cada rol
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `rol_id` | BIGINT UNSIGNED | NO | PK compuesta; FK `roles` **ON DELETE CASCADE** (configuración, no historia; solo se borra un rol no fijo y sin personas) |
| `permiso_id` | BIGINT UNSIGNED | NO | PK compuesta; FK `permisos` RESTRICT |
| `created_by`, `created_at` | | | |

#### `rol_user` — varios roles por persona
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `rol_id`, `user_id` | BIGINT UNSIGNED | NO | PK compuesta; FKs RESTRICT |
| `created_by`, `created_at` | | | Quién lo asignó (el cambio queda además en `registro_actividad`) |

Índice `(user_id)`.

#### `user_permiso_ajuste` — ajuste por persona: concede o quita (§5.2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `user_id`, `permiso_id` | BIGINT UNSIGNED | NO | PK compuesta |
| `efecto` | VARCHAR(8) | NO | `concede` / `quita`. **CHECK** `efecto IN ('concede','quita')` |
| `motivo` | VARCHAR(255) | NO | |
| `otorgado_por` | BIGINT UNSIGNED | NO | FK `users` |
| `created_at` | DATETIME | NO | |

Fórmula (ADR-004 §3): `efectivos = (⋃ roles ∪ concede) − quita`.

#### `user_area_admin` — administradores por área (§5.2)
`user_id`, `area_id` (PK compuesta, FKs RESTRICT), `created_by`, `created_at`. El admin general es el permiso `identidad.administrar_todo`.

#### `user_ubicacion` — sucursal(es) / predio(s) de la persona (alcance de caja y de órdenes)
`user_id`, `ubicacion_id` (PK compuesta; FK a `ubicaciones`, dueño Predio), `principal` TINYINT(1), `created_at`.

#### `registro_actividad` `[append-only]` — quién, qué, cuándo, desde dónde (§5.2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | PK |
| `user_id` | BIGINT UNSIGNED | SÍ | FK `users`; NULL en login fallido de un correo inexistente |
| `accion` | VARCHAR(80) | NO | Nombre de ruta o evento (`auth.login`, `auth.fuera_de_horario`, `casos.anular`) |
| `resultado` | VARCHAR(10) | NO | `ok`, `denegado`, `error` |
| `detalle` | JSON | SÍ | Antes/después de los cambios de permisos (qué se agregó y qué se quitó). Nunca contraseñas ni datos sensibles |
| `entidad` | VARCHAR(40) | SÍ | |
| `entidad_uuid` | CHAR(36) | SÍ | |
| `ip` | VARBINARY(16) | NO | `INET6_ATON` (IPv4 e IPv6) |
| `user_agent` | VARCHAR(255) | SÍ | |
| `ubicacion_id` | BIGINT UNSIGNED | SÍ | Sucursal elegida en la sesión |
| `created_at` | DATETIME(3) | NO | |

Índices `(user_id, created_at)`, `(entidad, entidad_uuid)`, `(accion, created_at)`, `(created_at)`. **Nunca el cuerpo del request** (ADR-004 §10). Volumen estimado: 5–20 mil filas/día; si pasa de ~50 M filas, particionar por `RANGE` de mes sin cambiar el esquema.

#### `autorizaciones` — "las excepciones siempre dejan huella" (§6.5)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `tipo` | VARCHAR(48) | NO | `anular_caso`, `senia_fuera_politica`, `senia_tramite_sin_finalizar`, `desarme_tramite_sin_finalizar`, `compactar_con_pendientes`, `compactar_tramite_sin_finalizar`, `ajuste_stock_rechazo`, `prioridad_sobre_limite`, `devolucion_sobre_importe`… |
| `estado` | VARCHAR(12) | NO | `pendiente`, `aprobada`, `rechazada`, `consumida`, `vencida` |
| `sujeto_tipo` | VARCHAR(40) | NO | Polimórfica a propósito (transversal); quien la consume guarda la FK hacia acá |
| `sujeto_id` | BIGINT UNSIGNED | NO | |
| `sujeto_uuid` | CHAR(36) | NO | Para el enlace desde el aviso y la bandeja |
| `resumen` | VARCHAR(255) | NO | Lo que lee quien autoriza ("Anular el caso RP 1234") |
| `solicitada_por` | BIGINT UNSIGNED | NO | FK `users` |
| `motivo_solicitud` | VARCHAR(500) | NO | |
| `datos` | JSON | NO | Instantánea de lo que se autoriza (cuántas piezas señadas, importe…) |
| `resuelta_por` | BIGINT UNSIGNED | SÍ | FK `users` |
| `resuelta_at`, `consumida_at` | DATETIME | SÍ | |
| `motivo_resolucion` | VARCHAR(500) | SÍ | |

Índices `(estado, tipo, created_at)`, `(sujeto_tipo, sujeto_id)`. **CHECK** `estado = 'pendiente' OR resuelta_por IS NOT NULL`. Una autorización se **consume una vez** (`consumida_at`): no sirve para dos operaciones. **CHECK** `resuelta_por <> solicitada_por`: nadie autoriza su propio pedido. **UNIQUE** `pendiente_clave` (columna generada `tipo:sujeto_tipo:sujeto_id`, NULL si ya no está pendiente): un solo pedido pendiente por tipo y sujeto. Sin `created_by`/`updated_by`: son `solicitada_por` y `resuelta_por`. `vencida` está reservada: el documento no fija vencimiento.

#### `autorizaciones_config` — qué acciones piden autorización (§6.4)
`tipo` VARCHAR(48) PK, `requiere` BOOL, `updated_at`, `updated_by` FK `users`. Sin fila, la acción pide autorización. El cambio queda en `registro_actividad`.

### 4.3 Avisos (dueño: Avisos) — §4, §6.1

#### `avisos` — un aviso, una vez
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `tipo` | VARCHAR(48) | NO | `tramite_por_vencer`, `orden_sin_senia`, `factura_proveedor_faltante`… |
| `titulo` | VARCHAR(160) | NO | |
| `cuerpo` | TEXT | NO | Ya renderizado desde `plantillas_aviso` |
| `sujeto_tipo`, `sujeto_uuid` | VARCHAR(40), CHAR(36) | SÍ | Para el link al objeto |
| `evento_id` | CHAR(36) | SÍ | El evento que lo originó |
| `idempotency_key` | VARCHAR(120) | NO | **UK**. Ej. `tramite_por_vencer:tramite:<uuid>:2026-12-18`: el scheduler puede correr dos veces sin duplicar |

#### `avisos_destinatarios` — a quién y por qué canal; "qué se avisó, a quién y cuándo" (§6.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | PK |
| `aviso_id` | BIGINT UNSIGNED | NO | FK `avisos` |
| `user_id` | BIGINT UNSIGNED | SÍ | FK `users` (bandeja interna) |
| `tramitador_id` | BIGINT UNSIGNED | SÍ | FK `tramitadores` (correo externo) |
| `compania_id` | BIGINT UNSIGNED | SÍ | Compañía del tramitador al momento del envío: el registro de envíos se consulta por compañía (y por caso, con `avisos.sujeto_uuid`) |
| `email` | VARCHAR(190) | SÍ | Copia del destino al momento del envío |
| `canal` | VARCHAR(8) | NO | `sistema` / `email` |
| `estado` | VARCHAR(10) | NO | `pendiente`, `enviado`, `fallido`, `leido` |
| `enviado_at`, `leido_at` | DATETIME | SÍ | |
| `error` | VARCHAR(255) | SÍ | |

**CHECK** `(user_id IS NOT NULL) + (tramitador_id IS NOT NULL) = 1`. UK `(aviso_id, user_id, canal)` y UK `(aviso_id, tramitador_id, canal)`. Índice `(user_id, estado, aviso_id)` — el polling de la bandeja (ADR-006). Índice `(compania_id, created_at)`. Una persona con correo activado tiene dos filas por aviso: `sistema` (su bandeja: `pendiente` = sin leer → `leido`) y `email` (`pendiente` → `enviado` / `fallido`).

#### `avisos_suscripciones` — a quién le llega cada tipo de aviso interno
`[E]`, `tipo_aviso` VARCHAR(48), `rol_id` / `user_id` / `permiso_id` (uno solo; **CHECK** que sumen 1), UK por combinación. Cubre "a quién se avisa un intento fuera de horario" (§5.2) y "al mando medio" (D-283).

#### `avisos_preferencias` — correo opcional por persona (§4: arranca activado para quienes indique el cliente)
`user_id` PK/FK, `recibir_email` TINYINT(1) (sin fila = no), `updated_at`, `updated_by`. Lo cambia la persona en Mi cuenta o quien tenga `avisos.configurar` (DH-18). No se siembra a nadie: las dos personas que nombra §4 se activan en la configuración inicial.

#### `avisos_tramitadores` — "a quién le llega cada aviso, por compañía, con el detalle de un permiso" (§6.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `compania_id` | BIGINT UNSIGNED | NO | PK compuesta |
| `tramitador_id` | BIGINT UNSIGNED | NO | PK compuesta. **FK compuesta** `(tramitador_id, compania_id) → tramitadores(id, compania_id)`: no se le puede configurar el tramitador de otra compañía |
| `tipo_aviso` | VARCHAR(48) | NO | PK compuesta |
| `created_by`, `created_at` | | | |

#### `plantillas_aviso` — los textos "ya armados" (§6.1)
`[E]`, `tipo_aviso` VARCHAR(48), `canal` VARCHAR(8), `destinatario` VARCHAR(12) (`tramitador`, `ente`), `nombre` VARCHAR(160) (el movimiento como lo ve el cliente), `asunto` VARCHAR(160), `cuerpo` TEXT (con variables `{rp}`, `{dominio}`…), `activo`. UK `(tipo_aviso, canal)`. Los textos al tramitador **no se piden a mano**: arrancan con la grilla de mensajes predeterminados del "tracking" del Cero4D (un texto por tipo de movimiento, p. ej. "vehículo retirado"), migrada con el resto (§10). Los edita el administrador desde el sistema, con permiso, igual que las palabras de los estados (DN-05).

### 4.4 Casos (dueño: Casos) — §6.1

#### Maestros

| Tabla | Columnas | Claves | Para qué |
|---|---|---|---|
| `companias` | `[E]`, `razon_social` VARCHAR(160), `cuit` CHAR(11) NULL, `email`, `telefono`, `direccion` VARCHAR(255) NULL, `costo_04c` VARCHAR(12) NULL (`sin_costo`/`con_costo`, §6.1), `activo` | UK `cuit` | Aseguradoras (~24 en Cero4D) |
| `tramitadores` | `[E]`, `compania_id` FK, `nombre` VARCHAR(120), `email` VARCHAR(190), `telefono` NULL, `activo` | UK `(id, compania_id)` (para la FK compuesta de Avisos); índice `compania_id` | Contactos de cada compañía |
| `transportes` | `[E]`, `razon_social`, `cuit` NULL, `propio` TINYINT(1), `email`, `telefono`, `activo` | UK `cuit` | Grúas propias y de terceros (~111) |
| `marcas` | `[E]` sin uuid, `nombre` VARCHAR(60), `activo` | UK `nombre` | 156 en Cero4D |
| `modelos` | `[E]` sin uuid, `marca_id` FK, `nombre` VARCHAR(80), `activo` | UK `(marca_id, nombre)` | |
| `combustibles` | `id`, `nombre` VARCHAR(20) | UK `nombre` | Nafta, Diesel (GNC es un flag aparte) |
| `colores` | `id`, `nombre` VARCHAR(30) | UK | 21 |
| `provincias` | `id`, `nombre` VARCHAR(60), `codigo` CHAR(1) | UK | 24 |
| `cotizaciones_dolar` | `id`, `fecha` DATE, `fuente` VARCHAR(40), `compra` / `venta` DECIMAL(12,4), `promedio` DECIMAL(12,4) **generada** `(compra+venta)/2` STORED, `obtenida_at` | UK `(fecha, fuente)` | §6.1: la del día del pago, promedio compra/venta, la toma sola. `fuente` = `banco_nacion` (directa o por un servicio que devuelva el mismo valor), `manual` o `migracion`. Nunca se inventa un valor (DN-02) |

#### `casos` — el expediente del vehículo; lleva el RP (§6.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `rp` | INT UNSIGNED | SÍ | **UK** `uk_casos_rp`. NULL **solo** en `por_identificar` (CHECK): el RP se asigna cuando administración completa el alta, nunca al llegar el vehículo (D-033, §6.2; DM-03/DM-20). **Inmutable** una vez asignado (trigger, §7.1) |
| `tipo_caso` | VARCHAR(16) | SÍ | `baja_04d`, `ipv`, `baja_04c`, `baja_04cam`, `formulario_08`. NULL solo en `por_identificar` |
| `variante_08` | VARCHAR(32) | SÍ | `recupero_robo`, `pago_diferencia`. "Pago por diferencia **facturado**" no es variante: se deriva de `casos_08.lleva_factura = 1` (§6.11, DM-10) |
| `estado` | VARCHAR(20) | NO | `por_identificar`, `activo`, `historico`, `anulado` (máquina en `CasoEstado`) |
| `estado_desde_at` | DATETIME | NO | Para "cuánto lleva así" sin leer el historial |
| `fecha_alta` | DATE | SÍ | Fecha de la asignación |
| `compania_id` | BIGINT UNSIGNED | SÍ | FK `companias` |
| `tramitador_id` | BIGINT UNSIGNED | SÍ | FK `tramitadores` |
| `numero_siniestro` | VARCHAR(40) | SÍ | Índice |
| `clasificacion_normativa` | VARCHAR(16) | NO | `art_20_bis` (la única que usan, D-138) |
| `costo` | BIGINT | SÍ | Centavos ARS |
| `costo_usd` | BIGINT | SÍ | Centavos USD (08 y costos en dólares) |
| `cotizacion_id` | BIGINT UNSIGNED | SÍ | FK `cotizaciones_dolar`. NULL con `costo_usd` cargado = "cotización pendiente" (la fuente no respondió) |
| `cotizacion_origen` | VARCHAR(20) | SÍ | `automatica` (la del día del pago), `dia_habil_anterior` (ese día no hubo cotización publicada: se toma la del último hábil anterior, marcada), `manual` (cargada a mano, marcada). **CHECK** `cotizacion_id IS NULL OR cotizacion_origen IS NOT NULL` (DN-02) |
| `fecha_pago_unidad` | DATE | SÍ | |
| `estado_pago` | VARCHAR(12) | NO | `se_adeuda`, `para_pagar`, `pagado` (§6.1) |
| `complicado` | TINYINT(1) | NO | Caso Complicado: bloquea el desarme (§6.1) |
| `complicado_at`, `complicado_por` | DATETIME, BIGINT | SÍ | FK `users` |
| `complicado_motivo` | VARCHAR(255) | SÍ | |
| `anulado_at`, `anulado_por` | DATETIME, BIGINT | SÍ | |
| `anulado_motivo` | VARCHAR(500) | SÍ | |
| `vuelto_a_baja_at` | DATETIME | SÍ | El 08 antieconómico que vuelve al circuito de baja (§6.11): desde ahí se puede desarmar y compactar |
| `anulado_autorizacion_id` | BIGINT UNSIGNED | SÍ | FK `autorizaciones` |
| `historico_at` | DATETIME | SÍ | Pasó al histórico (constancia de compactación y nada abierto) |
| `ultimo_hito` | VARCHAR(32) | SÍ | Desnormalizado de `hitos_caso` para la bandeja diaria (§6.1 "filtra por estado todos los días") |
| `ultimo_hito_at` | DATETIME | SÍ | |
| `retiro_provincia_id` | BIGINT UNSIGNED | SÍ | FK `provincias` |
| `retiro_localidad` | VARCHAR(80) | SÍ | |
| `datos_retiro`, `datos_envio`, `comentario` | TEXT | SÍ | Del Cero4D |
| `ubicacion_inicial_uuid` | CHAR(36) FK `ubicaciones.uuid` | SÍ | Dónde está el vehículo el día del alta, si se sabe (§6.1: "ubicación y estado desde el primer día, incluso antes de llegar"). Vale hasta que sale el primer tramo; no lleva fecha porque el sistema no sabe desde cuándo está ahí |

**CHECK**
- `chk_casos_rp`: `rp IS NOT NULL OR estado = 'por_identificar'`
- `chk_casos_tipo`: `tipo_caso IS NOT NULL OR estado = 'por_identificar'`
- `chk_casos_variante`: `variante_08 IS NULL OR tipo_caso = 'formulario_08'`
- `chk_casos_anulado`: `estado <> 'anulado' OR (anulado_at IS NOT NULL AND anulado_motivo IS NOT NULL)`

**Índices:** `(estado, tipo_caso)`, `(estado, ultimo_hito, ultimo_hito_at)` (bandeja), `(estado_pago, estado)` (§12.7 "impagos"), `(compania_id)`, `(complicado, estado)`, `(numero_siniestro)`.
**Sin `deleted_at`.** Trigger `trg_casos_bd` impide `DELETE` (§7.1).

#### `vehiculos` — la ficha física, 1:1 con el caso (§6.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `caso_id` | BIGINT UNSIGNED | NO | **UK**; FK `casos` |
| `dominio` | VARCHAR(10) | SÍ | Normalizado (mayúsculas, sin espacios ni guiones). Índice. Ej. `ZZ999ZZ` |
| `marca_id` / `modelo_id` | BIGINT UNSIGNED | SÍ | FKs |
| `submodelo` | VARCHAR(80) | SÍ | Es la **versión** de la búsqueda del mostrador |
| `anio` | SMALLINT UNSIGNED | SÍ | NULL en lo migrado (el Cero4D no tiene año, §16) |
| `tipo_vehiculo` | VARCHAR(10) | SÍ | `auto`, `camioneta`, `camion` (APC/C del catálogo). **CHECK** `tipo_vehiculo IN ('auto','camioneta','camion')` |
| `combustible_id` | BIGINT UNSIGNED | SÍ | FK |
| `tiene_gnc` | TINYINT(1) | NO | |
| `color_id` | BIGINT UNSIGNED | SÍ | FK |
| `marca_motor`, `numero_motor` | VARCHAR(40) | SÍ | Número grabado (§6.3) |
| `marca_chasis`, `numero_chasis` | VARCHAR(40) | SÍ | Índice `numero_chasis` (el receptor busca por chasis, §6.2) |

UK `(caso_id, tipo_vehiculo)` — destino de la FK compuesta de `estructuras_vehiculo` (§7.4). Índice `(marca_id, modelo_id, anio)`.

#### `casos_estados_historial` `[H]`
`caso_id` FK, `estado_desde` NULL, `estado_hacia`, `motivo` VARCHAR(500) NULL, `autorizacion_id` FK NULL. Índice `(caso_id, created_at)`.

#### `hitos_caso` — "cada movimiento queda registrado con su estado" (§6.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `caso_id` | BIGINT UNSIGNED | NO | FK |
| `tipo` | VARCHAR(32) | NO | `documentacion_recibida`, `retiro`, `traslado`, `llegada`, `pago`, `envio_ente`, `aprobacion_ente`, `recupero`, `compactacion`, `legado` (Listado Desarmador migrado) |
| `ocurrido_at` | DATETIME | NO | |
| `comentario` | VARCHAR(500) | SÍ | |
| `archivo_id` | BIGINT UNSIGNED | SÍ | FK `archivos` |

Índices `(caso_id, ocurrido_at)`, `(tipo, ocurrido_at)`. Cada inserción actualiza `casos.ultimo_hito*` en la misma transacción. Las etiquetas de cada `tipo` van en `etiquetas_estado` (son "los semáforos con las palabras que ustedes elijan").

#### `formularios_baja` — todos los números del trámite; dos 04 en el 04CAM (§6.1, D-052)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `caso_id` | BIGINT UNSIGNED | NO | FK |
| `tipo` | VARCHAR(8) | NO | `04d`, `ipv`, `04` |
| `parte` | VARCHAR(10) | NO | `vehiculo`, `chasis`, `motor` (04CAM: "saber cuál es cuál") |
| `numero_formulario` | VARCHAR(30) | SÍ | |
| `numero_control` | VARCHAR(30) | SÍ | 04D |
| `numero_certificado_baja` | VARCHAR(30) | SÍ | Índice (libro de compras, factura) |
| `numero_tramite` | VARCHAR(30) | SÍ | IPV |
| `fecha` | DATE | SÍ | |
| `documento_caso_id` | BIGINT UNSIGNED | SÍ | FK `documentos_caso` (el formulario escaneado) |

UK `(caso_id, parte)`; UK `(tipo, numero_formulario)` (NULLs no chocan).

#### `tipos_documento`
`[E]` sin uuid, `codigo` VARCHAR(40) UK (`titulo`, `formulario_baja_firmado`, `certificado_baja`, `planilla_ente`, `copia_aprobada`, `factura_proveedor`, `informe_ingeniero`, `constancia_ingeniero`, `anexo_ingeniero`, `constancia_compactacion`), `nombre`, `requerido_para` JSON (lista de `tipo_caso`: "el sistema muestra cuáles faltan", §6.1), `activo`.

#### `casos_piezas_pedidas` — qué piezas se esperan, elegidas en el alta (§6.2)

| Columna | Tipo | NULL | Notas |
|---|---|---|---|
| `caso_id` | BIGINT UNSIGNED | NO | FK `casos`. PK con `pieza_catalogo_uuid` |
| `pieza_catalogo_uuid` | CHAR(36) | NO | FK `piezas_catalogo.uuid`. Se guarda el uuid y no el id: el catálogo es de Tramites, que depende de Casos, así que Casos no puede leerlo (ADR-002) |
| `recuperable` | BOOLEAN | NO | Las recuperables que se piden y las no recuperables que igual conviene stockear |
| `created_at` / `created_by` | | | |

#### `documentos_caso` (§6.1, §6.3)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | `created_by` = quién lo subió |
| `caso_id` | BIGINT UNSIGNED | NO | FK |
| `tipo_documento_id` | BIGINT UNSIGNED | NO | FK |
| `archivo_id` | BIGINT UNSIGNED | NO | FK `archivos` |
| `reemplaza_id` | BIGINT UNSIGNED | SÍ | FK self: la planilla reemplazada antes del reiterativo (§6.3) conserva la anterior |
| `observacion` | VARCHAR(255) | SÍ | |

Índice `(caso_id, tipo_documento_id)`.

#### `fotos_caso` — las fotos del vehículo en formato 3×2 (§6.1, §6.2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `caso_id` | BIGINT UNSIGNED | NO | FK |
| `archivo_id` | BIGINT UNSIGNED | NO | Versión 3×2 liviana |
| `archivo_original_id` | BIGINT UNSIGNED | SÍ | Para volver a encuadrar. Se purga a los `fotos.original_dias` días (parámetro, inicial 30, DM-19); después queda NULL |
| `origen` | VARCHAR(12) | NO | `alta`, `recepcion`, `posterior` |
| `recepcion_id` | BIGINT UNSIGNED | SÍ | FK `recepciones` (Predio) |
| `orden` | SMALLINT UNSIGNED | NO | Sin tope (§6.1) |

Índice `(caso_id, orden)`.

#### `traslados` — el viaje del vehículo con su orden impresa (§6.1)
`[E]`, `caso_id` FK, `numero_orden` INT UNSIGNED **UK** (secuencia `orden_traslado`), `estado` VARCHAR(12) (`pedido`, `en_curso`, `completado`, `cancelado`), `origen_ubicacion_uuid` / `destino_ubicacion_uuid` FK `ubicaciones.uuid` (un depósito de terceros es una ubicación; por uuid porque Predio depende de Casos y Casos no puede pedirle el id), `emitida_at`, `comentario`. Índices `(caso_id)`, `(estado)`.

#### `tramos_traslado` — tramo por tramo (§6.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `traslado_id` | BIGINT UNSIGNED | NO | FK |
| `orden` | TINYINT UNSIGNED | NO | UK `(traslado_id, orden)` |
| `batea_id` | BIGINT UNSIGNED | SÍ | FK `bateas` |
| `origen_ubicacion_uuid`, `destino_ubicacion_uuid` | CHAR(36) | NO | FK `ubicaciones.uuid` |
| `transporte_id` | BIGINT UNSIGNED | SÍ | FK |
| `grua_propia` | TINYINT(1) | NO | |
| `chofer` | VARCHAR(80) | SÍ | |
| `costo` | BIGINT | SÍ | Centavos. En batea = prorrateo de `bateas.costo_total` |
| `comentario` | VARCHAR(255) | SÍ | |
| `salida_at`, `llegada_at`, `cancelado_at` | DATETIME | SÍ | Solo se cancela lo que no salió |

Índice `(batea_id)`.

#### `bateas` — varios vehículos movidos juntos, costo en partes iguales (§6.1)
`[E]`, `numero` INT UNSIGNED UK (secuencia `batea`), `transporte_id` FK, `chofer`, `costo_total` BIGINT, `unidades` SMALLINT UNSIGNED, `origen_ubicacion_uuid`, `destino_ubicacion_uuid`, `salida_at`, `llegada_at`, `cancelado_at`, `comentario`, `remito_talonario` VARCHAR(30) NULL (el número del talonario legal que usan hoy), `cot` VARCHAR(40) NULL. Regla de prorrateo: `floor(costo_total / unidades)` a cada tramo y el resto de centavos al primero — la suma siempre cierra (regla pura `ProrrateoBatea`).

#### `facturas_proveedor` — puede cubrir varios vehículos (§6.1)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `compania_id` | BIGINT UNSIGNED | SÍ | FK |
| `emisor_razon_social` | VARCHAR(160) | SÍ | Si no es una compañía del maestro |
| `tipo_comprobante` | VARCHAR(8) | NO | |
| `numero` | VARCHAR(20) | NO | |
| `fecha` | DATE | NO | |
| `importe_total` | BIGINT | NO | |
| `sin_detalle` | TINYINT(1) | NO | "vehículos varios" (§6.1) |
| `archivo_id` | BIGINT UNSIGNED | SÍ | FK |

UK `(compania_id, tipo_comprobante, numero)`.

#### `facturas_proveedor_casos` — qué vehículos cubre cada factura
`factura_proveedor_id` + `caso_id` (PK compuesta, FKs), `importe_asignado` BIGINT NULL, `created_by`, `created_at`. Índice `(caso_id)` → "vehículos sin factura cargada" = `casos` sin fila acá (§12.7, §6.9 reclamo automático).

#### `ordenes_pago` / `ordenes_pago_facturas` — un pago que cubre varias facturas (§6.1)
- `ordenes_pago`: `[E]`, `numero` INT UNSIGNED UK (secuencia), `compania_id` FK, `fecha` DATE, `importe_total` BIGINT, `medio` VARCHAR(20), `archivo_id` NULL (el comprobante).
- `ordenes_pago_facturas`: `orden_pago_id` + `factura_proveedor_id` (PK), `importe_imputado` BIGINT. El pago factura por factura es una orden con una sola fila.

#### `gastos_caso` — trámite, traslado, reparación (§6.1)
`[E]`, `caso_id` FK, `tipo` VARCHAR(16), `concepto` VARCHAR(160), `importe` BIGINT, `moneda` CHAR(3), `fecha` DATE, `tramo_traslado_id` FK NULL, `archivo_id` FK NULL. Índice `(caso_id)`. (Patentes, multas y seguro de los 08 viven en Casos08.)

### 4.5 Tramites (dueño: Tramites) — §6.3

#### `piezas_catalogo` — el listado oficial + las piezas propias sin oblea (§6.3, §6.2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `codigo_oficial` | CHAR(4) | SÍ | **UK**. Normalizado a 4 dígitos (`020` del F04D = `0020` del IPV, D-054). NULL en las piezas propias |
| `descripcion` | VARCHAR(160) | NO | Collation ai_ci (búsqueda sin tildes) |
| `clase` | VARCHAR(3) | SÍ | `APC` / `C` oficial |
| `aplica_auto`, `aplica_camioneta`, `aplica_camion` | TINYINT(1) | NO | Derivado de la clase; editable en las propias. Filtra la propuesta por vehículo |
| `requiere_ingeniero` | TINYINT(1) | NO | El asterisco (45 en el Anexo) |
| `tiene_numero_grabado` | TINYINT(1) | NO | Motor, chasis (§6.3) |
| `condicion_entrega` | VARCHAR(160) | SÍ | "sin la traba", "sin punta ni sistema de freno" (§6.5) |
| `origen` | VARCHAR(8) | NO | `oficial` / `propia` (cubiertas, llantas, cremalleras…) |
| `stockeable_no_recuperable` | TINYINT(1) | NO | La "lista corta" de §6.2 |
| `estructura_sugerida` | VARCHAR(8) | SÍ | `cabina` / `chasis`: propuesta al partir el vehículo (frente, techo, parantes, zócalos — D-288) |
| `activo` | TINYINT(1) | NO | Si se pide hoy (las 111) — espejo de la vigencia abierta |
| `rubro` | VARCHAR(40) | SÍ | La pestaña de la lista de precios (motores, cajas, carrocería…). **Solo agrupa e importa**: no es clave del precio (DM-15) |

Índice `(origen, activo)`. **Nunca se borra** una pieza del catálogo con stock: la FK de `piezas` lo impide.

#### `piezas_catalogo_vigencias` — "activando y desactivando con fecha" (§6.3)
`[H]` + `pieza_catalogo_id` FK, `pedida` TINYINT(1), `desde` DATE, `hasta` DATE NULL. Columna generada `abierta_clave = IF(hasta IS NULL, pieza_catalogo_id, NULL)` con **UK** → una sola vigencia abierta por pieza. Desactivar rige "de ahí en adelante": no toca `piezas`.

#### `pieza_catalogo_alias` — cómo escribe el ente cada pieza en sus planillas (ADR-009 §4)
`[E]` sin uuid, `pieza_catalogo_id` FK, `alias` VARCHAR(160) (normalizado: mayúsculas, sin tildes ni espacios dobles), **UK** `(alias)`. Administración lo amplía desde la previsualización de la planilla; sin coincidencia difusa automática.

#### `tramites` — la baja ante el ente (§6.3)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `caso_id` | BIGINT UNSIGNED | NO | **UK**; FK `casos`. Solo 04D e IPV |
| `circuito` | VARCHAR(12) | NO | `fisica_04d` / `digital_ipv` (Strategy `CircuitoBaja`). Cambiable mientras `estado = armando` |
| `estado` | VARCHAR(20) | NO | `armando`, `lista_congelada`, `enviado`, `finalizado`, `rechazado` |
| `semaforo` | VARCHAR(8) | NO | **Generada STORED**: `CASE estado WHEN 'enviado' THEN 'blanco' WHEN 'finalizado' THEN 'azul' ELSE 'rojo' END`. No puede desincronizarse |
| `estado_desde_at` | DATETIME | NO | "cuánto tiempo lleva cada una en ese estado" |
| `documentacion_en_bahia_at` | DATETIME | SÍ | No se envía antes (§6.3) |
| `lista_congelada_at` / `lista_congelada_por` | DATETIME / BIGINT | SÍ | Declaración jurada: quién y cuándo (§6.3) |
| `enviado_at` | DATETIME | SÍ | Primer envío |
| `reenvios` | TINYINT UNSIGNED | NO | Cantidad de reiterativos |
| `correo_registro` | VARCHAR(190) | SÍ | Casilla del registro a la que va el reiterativo (04D). **Importación (§10): sale de `MailRegistro` del sistema actual**, que lo tiene por caso |
| `finalizado_at` / `finalizado_por` | DATETIME / BIGINT | SÍ | Administración registra la aprobación (azul) |
| `fecha_fin_tramite` | DATE | SÍ | La que publica el ente; arranca los 365 días |
| `vence_tramite_at` | DATETIME | SÍ | **Instantánea** = `fecha_fin_tramite + plazo` vigente al cargarla (arquitectura §7) |
| `plazo_dias_aplicado` | SMALLINT UNSIGNED | SÍ | El valor del parámetro que se usó |
| `rechazo_motivo` | VARCHAR(500) | SÍ | Rechazo formal (§6.3) |

Índices `(estado, estado_desde_at)` (bandejas "esperando al ente" / "por enviar"), `(vence_tramite_at)` (alarma), `(semaforo)`.

#### `tramites_estados_historial` `[H]`
`tramite_id` FK, `estado_desde`, `estado_hacia`, `motivo`. Índice `(tramite_id, created_at)`.

#### `tramite_piezas` — la lista de recuperables: declarada, congelada, cruzada con la planilla (§6.3)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `tramite_id` | BIGINT UNSIGNED | NO | FK |
| `pieza_catalogo_id` | BIGINT UNSIGNED | NO | FK |
| `recuperable` | TINYINT(1) | NO | SÍ/NO del formulario |
| `exige_numero_grabado` | TINYINT(1) | NO | Instantánea del catálogo |
| `numero_grabado` | VARCHAR(40) | SÍ | Se toma de la ficha si está (§6.3) |
| `requiere_ingeniero` | TINYINT(1) | NO | Instantánea |
| `numero_etiqueta` | VARCHAR(16) | SÍ | Normalizado, de la planilla del ente |
| `figura_en_planilla` | TINYINT(1) | NO | |
| `destildada_at` | DATETIME | SÍ | IPV: estaba marcada y no vino en el archivo final (§6.3) |
| `pieza_id` | BIGINT UNSIGNED | SÍ | **UK**; FK `piezas` (Stock): la pieza de stock que le corresponde |

UK `(tramite_id, pieza_catalogo_id)`. **CHECK** `exige_numero_grabado = 0 OR recuperable = 0 OR numero_grabado IS NOT NULL` — "no deja avanzar sin ese número" (§6.3), en la base.

#### `planillas_ente` — el PDF que se importa (§6.3, ADR-009)
`[E]`, `tramite_id` FK, `tipo` VARCHAR(20) (`planilla_final`, `individualizacion`, `listado_previo_ipv`), `archivo_id` FK, `archivo_sha256` CHAR(64), `estado` VARCHAR(12) (`subida`, `leida`, `validada`, `aplicada`, `con_errores`), `filas_leidas` SMALLINT, `aplicada_at`, `reemplaza_id` FK self NULL. **UK** `(tramite_id, archivo_sha256)`: subir dos veces el mismo PDF no duplica nada.

#### `planillas_ente_filas` — staging y resultado, fila por fila
`id`, `planilla_ente_id` FK, `numero_fila` SMALLINT, `codigo_pieza` VARCHAR(6), `descripcion` VARCHAR(160), `numero_etiqueta_original` VARCHAR(40), `numero_etiqueta` VARCHAR(16), `pieza_catalogo_id` FK NULL, `tramite_pieza_id` FK NULL, `resultado` VARCHAR(20) (`ok`, `no_declarada`, `codigo_desconocido`, `oblea_duplicada`, `numero_invalido`), `detalle` VARCHAR(255), `created_at`. UK `(planilla_ente_id, numero_fila)`.

#### `reenvios_tramite` — el reiterativo, con confirmación (§6.3)
`[E]`, `tramite_id` FK, `numero` TINYINT, `motivo` VARCHAR(12) (`sin_avanzar`, `manual`), `detectado_at`, `confirmado_por` FK NULL, `confirmado_at`, `medio` VARCHAR(10) (`correo`, `por_fuera`; NULL = propuesto), `correo_registro` VARCHAR(190) NULL (copia de la casilla usada), `envio_estado` VARCHAR(10) NULL (`pendiente`, `enviado`, `fallido`), `envio_error` VARCHAR(255) NULL, `enviado_at` (cuando salió de verdad), `documento_caso_id` FK NULL (planilla reemplazada). UK `(tramite_id, numero)`. La "pantalla propia" de reenviados es un listado sobre esta tabla. **CHECK**: por correo exige quién confirmó, casilla, planilla y resultado.

#### `constancias_ingeniero` (§6.3)
> **No se creó** (E1): la emisión del anexo son dos columnas de `tramites` (`anexo_ingeniero_emitido_at/por`) y los firmados son `documentos_caso`.

`[E]`, `tramite_id` **UK** FK, `anexo_emitido_at`, `anexo_documento_id`, `informe_documento_id`, `constancia_documento_id` (FKs `documentos_caso`, NULL), `recibida_at`. **CHECK** `recibida_at IS NULL OR (informe_documento_id IS NOT NULL AND constancia_documento_id IS NOT NULL)` — vuelven **dos archivos**.

#### `pedidos_urgentes_tramite` (§6.3)
`[E]`, `tramite_id` FK, `pedido_por` FK users, `motivo` VARCHAR(255), `resuelto_at`, `resuelto_por`. Índice `(resuelto_at, tramite_id)`.

#### `bajas_por_definir` — el 08 que vuelve a la baja (§6.11)
`[E]` sin uuid, `caso_id` **UK** FK, `tramite_id` FK NULL (null = administración todavía no eligió 04D o IPV; al elegir nace el trámite).

#### `compras_obleas` — "cuántas se compran y cuántas llegan" (§6.3)
`[E]`, `tipo` VARCHAR(12) (`historica`, `provisoria`, `definitiva`), `cantidad_comprada` INT UNSIGNED, `comprada_el` DATE, `cantidad_llegada` INT UNSIGNED NULL, `llegada_el` DATE NULL, `archivo_id` NULL, `observacion`.

#### `obleas` — una fila por número (§6.3, D-304) — detalle en §9
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `numero` | VARCHAR(16) | NO | Forma normalizada **con** sus ceros (ADR-009: sin separadores ni prefijos), para mostrar e imprimir. **No única**; índice `idx_obleas_numero` (§9) |
| `numero_sin_ceros` | VARCHAR(16) | NO | **Generada STORED** (`TRIM(LEADING '0' FROM numero)`). **UK** `uk_obleas_identidad`: es la **identidad** de la oblea. La histórica de 8 dígitos, la etiqueta de 10 y el "RUDAC" de ~7 de la factura son el mismo número con distinta cantidad de ceros, y el ente consulta la oblea sin ceros (D-186, DM-01). En `nueva` (`AB00000001`) es igual al número; tiene letras, así que no choca con las numéricas (§9.2) |
| `numero_leido` | VARCHAR(40) | NO | El número tal como se leyó (escáner, planilla, migración). En el QR, el número `AA`+8 **extraído** del contenido escaneado — nombre de ADR-009 |
| `codigo_escaneado` | VARCHAR(512) | SÍ | Contenido **crudo** del QR o del código de barras, para auditoría: el QR de las nuevas trae datos del vehículo (de qué vehículo salió, color, patente), no solo el número (D-195, DM-21) |
| `formato` | VARCHAR(20) | NO | `historica` (8 díg.), `etiqueta_04d` (10 díg.), `nueva` (2 letras + 8). Extensible por Strategy `FormatoOblea` (ADR-009), sin `ALTER` |
| `tipo` | VARCHAR(12) | NO | `historica`, `provisoria`, `definitiva` |
| `origen` | VARCHAR(20) | NO | `emitida_por_baja` (04D), `stock_propio` (IPV), `migracion` |
| `estado` | VARCHAR(12) | NO | `comprada`, `llegada`, `disponible`, `emitida`, `asignada`, `reemplazada`, `dada_de_baja`, `denunciada` |
| `compra_obleas_id` | BIGINT UNSIGNED | SÍ | FK |
| `tramite_id` | BIGINT UNSIGNED | SÍ | FK: la baja en la que se usó |
| `pieza_id` | BIGINT UNSIGNED | SÍ | FK `piezas`, índice. **Inmutable** una vez asignada (trigger): la oblea nunca pasa a otra pieza (D-304) |
| `reemplazada_por_id` | BIGINT UNSIGNED | SÍ | FK self: la provisoria apunta a la definitiva que se sumó **a la misma pieza** (DM-02). **FK compuesta** `(reemplazada_por_id, pieza_id) → obleas(id, pieza_id)`: la que reemplaza es de la misma pieza. Solo pasa de NULL a un valor (trigger) |
| `pieza_vigente_id` | BIGINT UNSIGNED | SÍ | **Generada STORED** `IF(reemplazada_por_id IS NULL, pieza_id, NULL)`, **UK** `uk_obleas_pieza_vigente`: una sola oblea vigente por pieza |
| `asignada_at`, `asignada_por` | DATETIME, BIGINT | SÍ | |
| `pegada_at`, `pegada_por` | DATETIME, BIGINT | SÍ | El depósito la pega (§6.4) |
| `perdida_at` | DATETIME | SÍ | Perdida después de asignada (§6.3): la pieza queda en el vehículo, solo para venta directa; valor inicial §8: no va a estantería y, si no se vende, se destruye al compactar (D-108, parámetro `stock.oblea_perdida.permite_estanteria`, DM-17) |
| `baja_motivo` | VARCHAR(255) | SÍ | |
| `denuncia_archivo_id` | BIGINT UNSIGNED | SÍ | FK `archivos` |

**UK** `(id, pieza_id)` (destino de FKs compuestas, §7.2). **CHECK** `chk_obleas_asignada`: `(estado IN ('asignada','reemplazada')) = (pieza_id IS NOT NULL)`; `chk_obleas_reemplazada`: `(estado = 'reemplazada') = (reemplazada_por_id IS NOT NULL)`; `chk_obleas_pegada`: `pegada_at IS NULL OR pieza_id IS NOT NULL`. Índices `(estado, tipo)` (stock disponible por tipo), `(tramite_id)`. Trigger `trg_obleas_bu` (inmutabilidad de `pieza_id` y de `reemplazada_por_id`) y `trg_obleas_bd` (sin borrado). El manejo de provisorias y definitivas dentro del stock lo termina de definir Aval (§8); el valor inicial es una oblea vigente por pieza, como hoy en el Cero4D, y la definitiva se suma a la misma pieza dejando la provisoria ligada a ella, marcada `reemplazada` (DM-02).

#### `obleas_historial` `[H]`
`oblea_id` FK, `estado_desde`, `estado_hacia`, `pieza_id` NULL, `motivo`, `archivo_id` NULL, `codigo_escaneado` VARCHAR(512) NULL (el contenido crudo de cada escaneo, p. ej. al pegarla), `uuid` CHAR(36) **UK** (idempotencia del pegado desde el celular). Índice `(oblea_id, created_at)`.

### 4.6 Predio (dueño: Predio) — §6.2, §6.4

> `ubicaciones` y `ubicaciones_funciones` son de **Predio** (DM-16): el dueño es el módulo más bajo que las usa, y Stock ya depende de Predio, así que no se arma ciclo. `estanterias` sigue en Stock.

#### `ubicaciones` — Centro, Ruta, Parque Industrial, Garrafas, La Loma y los depósitos de terceros (§6.4)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `nombre` | VARCHAR(60) | NO | **UK** |
| `tipo` | VARCHAR(16) | NO | `propia` / `deposito_tercero` |
| `provincia_id` | BIGINT UNSIGNED | SÍ | FK (Casos) |
| `direccion` | VARCHAR(255) | SÍ | |
| `activo` | TINYINT(1) | NO | |
| `orden` | SMALLINT | NO | |

#### `ubicaciones_funciones` — funciones editables (§6.4, glosario `FuncionUbicacion`)
`ubicacion_id` FK + `funcion` VARCHAR(20) (`vende`, `desarma_exterior`, `desarma_interior`, `guarda_autos`, `guarda_autopartes`) — PK compuesta —, `created_by`, `created_at`. Cambiar las funciones es insertar/borrar filas de **configuración**; el cambio queda en `registro_actividad`. "Predio", "depósito" y "sucursal" no son tablas: son ubicaciones con esa función.

#### `zonas` — letra dentro de un predio, con tope (§6.2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `ubicacion_id` | BIGINT UNSIGNED | NO | FK `ubicaciones` (Predio) |
| `letra` | VARCHAR(4) | NO | UK `(ubicacion_id, letra)` |
| `nombre` | VARCHAR(40) | SÍ | |
| `tope` | SMALLINT UNSIGNED | NO | Tope **propio** de la zona: "por cada zona y por cada sector cuánto tope" (D-246). Se verifica **además** del de cada sector. Valor inicial al crearla: `predio.zona.tope_inicial` o la suma de los topes de sus sectores; lo edita Aval (D-277, DM-09) |
| `activo` | TINYINT(1) | NO | Sectorización editable: se desactiva, no se borra |
| `orden` | SMALLINT | NO | |

#### `sectores` — número dentro de la zona, con tope (§6.2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `zona_id` | BIGINT UNSIGNED | NO | FK |
| `numero` | SMALLINT UNSIGNED | SÍ | NULL en el provisorio. UK `(zona_id, numero)` |
| `nombre` | VARCHAR(40) | SÍ | "Descarga" |
| `es_provisorio` | TINYINT(1) | NO | La **ubicación provisoria** (§6.2) |
| `tope` | SMALLINT UNSIGNED | SÍ | Valor inicial del parámetro `predio.sector.tope_inicial`; editable |
| `activo` | TINYINT(1) | NO | |

**CHECK** `es_provisorio = 1 OR tope IS NOT NULL`. Bajar el tope por debajo de lo ocupado está permitido: solo impide ubicar más.

#### `recepciones` — el registro del receptor desde el celular (§6.2)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | `uuid` generado en el celular = idempotencia |
| `caso_id` | BIGINT UNSIGNED | NO | FK. El "por identificar" crea antes su caso sin RP (§7.1) |
| `recibida_por` | BIGINT UNSIGNED | NO | FK users |
| `recibida_at` | DATETIME | NO | |
| `apto` | TINYINT(1) | NO | Veredicto al recibir |
| `motivo_no_apto` | VARCHAR(255) | SÍ | **CHECK** `apto = 1 OR motivo_no_apto IS NOT NULL` |
| `por_identificar`, `identificada_at` | TINYINT(1), DATETIME | NO, SÍ | Llegó sin caso; cuándo administración completó sus datos |
| `caso_sin_fotos` | TINYINT(1) | NO | "si el caso no tiene fotos, marca todo lo roto" |
| `comentario` | TEXT | SÍ | |
| `estado` | VARCHAR(10) | NO | `borrador`, `cerrada` |
| `cerrada_at` | DATETIME | SÍ | "Darlo por recibido" → `VehiculoRecibido` |
| `ubicacion_vehiculo_id` | BIGINT UNSIGNED | SÍ | FK: la primera posición |

Índices `(caso_id)`, `(recibida_at)` (recibidos en el día, panel de ocupación).

#### `recepciones_diferencias` — solo lo que falta o está roto (§6.2)
`id`, `recepcion_id` FK, `pieza_catalogo_id` FK, `pieza_id` FK NULL (Stock), `tipo` VARCHAR(6) (`falta`/`rota`), `cantidad` TINYINT (las cubiertas: "dos y no cinco"), `quedan` TINYINT (cuántas llegaron bien; 0 = se descarta la pieza), `comentario` NULL, `archivo_id` NULL, `created_at`. UK `(recepcion_id, pieza_catalogo_id, tipo)`.

#### `ubicaciones_vehiculo` — dónde está cada vehículo o estructura, y desde cuándo (§6.1, §6.2, §6.4) — detalle en §8
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | `uuid` del celular |
| `caso_id` | BIGINT UNSIGNED | NO | FK `casos` |
| `estructura_id` | BIGINT UNSIGNED | SÍ | NULL = vehículo entero. **FK compuesta** `(estructura_id, caso_id) → estructuras_vehiculo(id, caso_id)` (`fk_uv_estructura`, la agrega Stock en la Entrega 2) |
| `parte` | VARCHAR(8) | SÍ | `chasis` / `cabina`: copia de qué parte es, para que Predio no lea tablas de Stock. `chk_uv_parte`: va si y solo si hay `estructura_id`; `chk_uv_parte_valor` |
| `situacion` | VARCHAR(20) | NO | `en_transito`, `en_deposito_tercero`, `en_predio`, `en_deposito_autopartes` |
| `ubicacion_id` | BIGINT UNSIGNED | SÍ | FK `ubicaciones` |
| `sector_id` | BIGINT UNSIGNED | SÍ | FK `sectores` |
| `estanteria_id` | BIGINT UNSIGNED | SÍ | FK `estanterias` (chasis guardado en el depósito, D-288) |
| `tramo_traslado_id` | BIGINT UNSIGNED | SÍ | FK (Casos) cuando viaja |
| `motivo` | VARCHAR(16) | NO | `alta`, `recepcion`, `cambio`, `traslado`, `a_desarme`, `particion`, `retiro` |
| `desde_at` | DATETIME | NO | "desde cuándo está parado" |
| `retirado_at` | DATETIME | SÍ | **NULL = vigente** (nombre de arquitectura §5 y ADR-008: "salió de esta posición"). Cerrar la vigente es lo único que libera el lugar |
| `retirado_por` | BIGINT UNSIGNED | SÍ | |
| `motivo_retiro` | VARCHAR(16) | SÍ | `cambio`, `traslado`, `a_desarme`, `particion`, `retiro` (este último = salió del predio: compactación o venta del vehículo) |
| `vigente_clave` | VARCHAR(41) | SÍ | **Generada STORED**: `IF(retirado_at IS NULL, CONCAT(caso_id,'-',IFNULL(estructura_id,0)), NULL)` con **UK** → una sola posición vigente por vehículo / estructura |

**CHECK** `NOT (sector_id IS NOT NULL AND estanteria_id IS NOT NULL)`; `situacion = 'en_transito' OR ubicacion_id IS NOT NULL`; `situacion <> 'en_predio' OR sector_id IS NOT NULL`.
**Índices:** `(sector_id, retirado_at)` (ocupación y tope), `(estanteria_id, retirado_at)`, `(caso_id, retirado_at)` (ubicación actual), `(ubicacion_id, retirado_at, situacion)` (qué vehículos están parados en cada lugar).

### 4.7 Stock — lo que entra en la Entrega 1 (dueño: Stock) — §6.4

#### `estanterias` — estanterías o "sectores con nombre" del depósito, capacidad opcional (§6.4)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `ubicacion_id` | BIGINT UNSIGNED | NO | FK `ubicaciones` (Predio) |
| `nombre` | VARCHAR(40) | NO | UK `(ubicacion_id, nombre)`. Llegan los nombres de hoy con la migración (§10) |
| `tipo` | VARCHAR(16) | NO | `estanteria` / `sector_deposito` (lugar para un chasis) |
| `capacidad` | SMALLINT UNSIGNED | SÍ | NULL = no limita nada |
| `activo` | TINYINT(1) | NO | |

#### `estructuras_vehiculo` — chasis y cabina del vehículo partido (D-281, D-288, D-307)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `caso_id` | BIGINT UNSIGNED | NO | Mismo RP, **no** hay caso nuevo |
| `tipo_vehiculo` | VARCHAR(10) | SÍ | Copia; **FK compuesta** `(caso_id, tipo_vehiculo) → vehiculos(caso_id, tipo_vehiculo)` ON UPDATE RESTRICT. NULL = el vehículo no tiene tipo cargado: solo admite chasis (DN-108) |
| `tipo` | VARCHAR(8) | NO | `chasis` / `cabina` |
| `estado` | VARCHAR(20) | NO | `guardada`, `compactada`, `vendida_como_corte` |
| `partido_at`, `partido_por` | DATETIME, BIGINT | NO | |

**UK** `(caso_id, tipo)` (una de cada). **UK** `(id, caso_id)` (destino de FKs compuestas). **CHECK** `chk_estructura_cabina`: `tipo = 'chasis' OR (tipo_vehiculo IS NOT NULL AND tipo_vehiculo IN ('camioneta','camion'))`; `chk_estructura_tipo`; `chk_estructura_estado`. Construida en la Entrega 2 (E2-STK-06, migración `2026_12_31_700100`), junto con `fk_piezas_estructura`, `fk_uv_estructura` y `fk_uv_estanteria`.

#### `piezas` — una pieza concreta de un vehículo concreto (§6.2, §6.4)
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | `uuid` del celular |
| `caso_id` | BIGINT UNSIGNED | SÍ | FK `casos`. **Inmutable** (trigger). NULL **solo** en piezas migradas que se compraron a otros desarmaderos y se identifican por su código interno (`chk_piezas_caso_legado`, DM-06): no se inventa un caso ni un RP |
| `rp` | INT UNSIGNED | SÍ | Copia del RP del caso (arquitectura §5 fila 3). Inmutable. NULL exactamente cuando `caso_id` es NULL |
| `pieza_catalogo_id` | BIGINT UNSIGNED | NO | FK (Tramites) |
| `con_documentacion` | TINYINT(1) | NO | Con oblea del ente o documento propio / sin documentación. En la migración se **deriva** de tener oblea (DM-11) |
| `documento_caso_id` | BIGINT UNSIGNED | SÍ | FK: el 04 del motor del 04CAM, que es su documentación (§6.1) |
| `confirmacion` | VARCHAR(12) | NO | `sugerida`, `confirmada`, `descartada` |
| `habilitacion` | VARCHAR(12) | NO | `no_aplica` (sin doc.), `pendiente`, `autorizada` (figura en el certificado), `habilitada` |
| `situacion` | VARCHAR(16) | NO | `puesta`, `desarmada`, `en_estanteria`, `en_transito`, `entregada`, `compactada`, `dada_de_baja` |
| `estado_comercial` | VARCHAR(12) | NO | `disponible`, `comprometida`, `reservada`, `vendida` (lo mueven E2/E3) |
| `estructura_id` | BIGINT UNSIGNED | SÍ | **FK compuesta** `(estructura_id, caso_id) → estructuras_vehiculo(id, caso_id)` |
| `estanteria_id` | BIGINT UNSIGNED | SÍ | FK |
| `ubicacion_id` | BIGINT UNSIGNED | SÍ | Dónde está cuando no está puesta ni en estante (desarmada, en sucursal) |
| `estado_conservacion` | VARCHAR(12) | SÍ | Escala editable (§8): `muy_bueno`, `bueno`, `regular`, `malo` |
| `observacion` | VARCHAR(255) | SÍ | "en los motores, incluye girarlos" |
| `numero_grabado` | VARCHAR(40) | SÍ | |
| `solo_venta_directa` | TINYINT(1) | NO | Oblea perdida después de asignada (§6.3) |
| `origen` | VARCHAR(20) | NO | `recepcion`, `planilla_ente`, `alta_manual`, `motor_04cam`, `migracion` |
| `codigo_interno_legado` | VARCHAR(20) | SÍ | Índice. Se puede buscar por él (§10). En la pieza legada sin caso es su identificación operativa y va en el renglón de la factura en lugar del RP |
| `codigo_interno_auto_legado` | VARCHAR(20) | SÍ | `Codigo Interno Auto` del Cero4D: legado, se guarda y se puede buscar (DM-05) |
| `confirmada_at` / `confirmada_por` | DATETIME / BIGINT | SÍ | Quién siguió adelante (§6.6) |
| `stockeada_at` / `stockeada_por` | DATETIME / BIGINT | SÍ | |

**CHECK**
- `chk_piezas_estante`: `(situacion = 'en_estanteria') = (estanteria_id IS NOT NULL)`
- `chk_piezas_estructura`: `estructura_id IS NULL OR situacion = 'puesta'`
- `chk_piezas_doc_propio`: `documento_caso_id IS NULL OR con_documentacion = 1`
- `chk_piezas_habilitacion`: `(con_documentacion = 0) = (habilitacion = 'no_aplica')`
- `chk_piezas_caso_legado`: `caso_id IS NOT NULL OR (origen = 'migracion' AND codigo_interno_legado IS NOT NULL)` (DM-06; si la carga cuenta 0 piezas así, el CHECK queda sin uso)
- `chk_piezas_rp`: `(caso_id IS NULL) = (rp IS NULL)`

**Índices:** `(caso_id, situacion)` (piezas del vehículo, los tres grupos), `(caso_id, estructura_id)`, `(pieza_catalogo_id, situacion)`, `(estanteria_id)`, `(rp)`, `(estado_comercial, situacion)`, `(codigo_interno_legado)`.
No hay UK por `(caso_id, pieza_catalogo_id)`: un vehículo trae varias cubiertas o parlantes.

#### `piezas_historial` `[H]` — todo lo que le pasó a la pieza (§6.4 ficha "todo lo que le pasó")
`pieza_id` FK, `maquina` VARCHAR(20) (`situacion`, `estado_comercial`, `habilitacion`, `confirmacion`), `desde`, `hacia` VARCHAR(16), `estanteria_desde_id` / `estanteria_hacia_id` NULL, `ubicacion_desde_id` / `ubicacion_hacia_id` NULL, `motivo` VARCHAR(255) NULL, `referencia_tipo` VARCHAR(32) NULL + `referencia_id` (remito, orden, venta), `autorizacion_id` FK NULL, `uuid` **UK**. Índices `(pieza_id, created_at)`, `(maquina, hacia, created_at)`.

#### `fotos_pieza` — hasta tres (§6.4)
`[E]`, `pieza_id` FK, `archivo_id` FK, `orden` TINYINT. **UK** `(pieza_id, orden)` + **CHECK** `orden BETWEEN 1 AND 3` → el tope de tres lo pone la base.

#### `mostrador_piezas` — read model de la consulta del mostrador (§6.4, ADR-008) — detalle en §15
Columnas **según ADR-008 §1** (este documento no las renombra): una fila por pieza visible en el mostrador (en estantería, puesta en el vehículo o en una estructura, reservada o pendiente de habilitación; salen las vendidas y entregadas, compactadas, descartadas o dadas de baja).

| Grupo | Columnas y tipos |
|---|---|
| identidad | `pieza_id` BIGINT **PK** (única FK, a `piezas`), `pieza_uuid` CHAR(36), `caso_id` BIGINT, `rp` INT UNSIGNED NULL (NULL solo en la pieza legada sin caso), `oblea_numero` VARCHAR(16) NULL (forma con ceros, para mostrar), `oblea_sin_ceros` VARCHAR(16) NULL **UK** (la identidad de la oblea, §9.2), `codigo_historico` VARCHAR(20) NULL |
| qué es | `pieza_catalogo_id` BIGINT, `nombre_pieza` VARCHAR(160), `codigo_equivalencia_id` BIGINT NULL, `grupo` VARCHAR(8) (`suelta`/`chasis`/`cabina`), `es_corte` TINYINT |
| vehículo | `marca_id`, `modelo_id` BIGINT, `version` VARCHAR(80) (= `vehiculos.submodelo`), `anio` SMALLINT NULL, `combustible` VARCHAR(20), `tipo_vehiculo` VARCHAR(10) |
| estado | `confirmacion` VARCHAR(12), `con_documentacion` TINYINT, `estado_pieza` VARCHAR(16) (= `piezas.situacion`), `conservacion` VARCHAR(12), `habilitada` TINYINT, `paso_tramite` VARCHAR(16) |
| dónde | `donde` VARCHAR(10) (`estanteria`/`vehiculo`/`estructura`), `ubicacion_id`, `estanteria_id`, `estructura_id`, `zona_id`, `sector_id` BIGINT NULL, `etiqueta_ubicacion` VARCHAR(120) ("Ruta · estante B4" / "En el vehículo · cabina · La Loma C-3") |
| reserva | `reservada` TINYINT, `reserva_cliente_nombre` VARCHAR(120) NULL, `reserva_desde`, `reserva_hasta` DATETIME NULL |
| foto | `foto_archivo_uuid` CHAR(36) NULL (la propia o, si no tiene, la del caso) |
| control | `proyectado_at` DATETIME, `version_fuente` BIGINT UNSIGNED |

**Sin precio** (ADR-008 §4). Es una proyección: se reconstruye con `mostrador:reconstruir` y se verifica con `mostrador:verificar`. Índices en §15.

### 4.8 Importacion (dueño: Importacion) — §10

#### `importaciones` — pipeline subir → leer → previsualizar → validar → aplicar
| Columna | Tipo | Null | Nota |
|---|---|---|---|
| `[E]` | | | |
| `tipo` | VARCHAR(40) | NO | `cero4d_maestros`, `cero4d_casos`, `cero4d_stock`, `posiciones_sector`, `planilla_buscador`, `lista_precios`, `ventas_sistema_viejo`, `bajas_concluidas`, `saldos_cuenta_corriente`, `ventas_garantia_vigente` |
| `archivo_id` | BIGINT UNSIGNED | NO | FK |
| `archivo_sha256` | CHAR(64) | NO | **UK** `(tipo, archivo_sha256)`: el mismo archivo no se aplica dos veces |
| `ubicacion_id` | BIGINT UNSIGNED | SÍ | "predio por predio" (§10) |
| `estado` | VARCHAR(16) | NO | `subida`, `leida`, `previsualizada`, `validada`, `aplicando`, `aplicada`, `con_errores`, `cancelada` |
| `filas_total`, `filas_ok`, `filas_error` | INT UNSIGNED | NO | |
| `aplicada_at` | DATETIME | SÍ | |

#### `importaciones_filas`
`id`, `importacion_id` FK, `numero_fila` INT UNSIGNED, `datos` JSON (la fila cruda, incluidos los campos que no se migran, p. ej. `precioCosto`), `estado` VARCHAR(10) (`pendiente`, `valida`, `aplicada`, `error`, `omitida`), `errores` JSON NULL, `entidad` VARCHAR(40) NULL, `entidad_id` BIGINT NULL, `created_at`, `updated_at`. **UK** `(importacion_id, numero_fila)` — idempotente por archivo + fila (arquitectura §2). Índice `(importacion_id, estado)`.

#### `mapeo_legado` — id del Cero4D → id nuevo (re-ejecución segura de la migración)
`id`, `sistema` VARCHAR(16) (`cero4d`), `entidad_origen` VARCHAR(40), `id_origen` VARCHAR(40), `entidad_destino` VARCHAR(40), `id_destino` BIGINT UNSIGNED, `importacion_id` FK, `created_at`. **UK** `(sistema, entidad_origen, id_origen)`; índice `(entidad_destino, id_destino)`.

**Implementado (E1-IMP-06, Línea E)** — ajustes técnicos respecto de lo de arriba, sin cambio para el cliente:
- `tipo`: `cero4d_maestros` se separa por planilla (`cero4d_marcas_modelos`, `cero4d_companias`, `cero4d_tramitadores`, `cero4d_transportes`, `cero4d_mensajes_tracking`), porque cada una tiene su forma y su destino.
- `importaciones`: lleva `uuid` (la usará el panel), `archivo_nombre` y `hoja`. `archivo_id` queda **NULL y sin FK** hasta que exista `archivos` (ADR-007); `ubicacion_id` con FK a `ubicaciones` (Predio).
- `importaciones_filas`: suma `normalizados` JSON NULL (lo validado que se aplica; `datos` sigue siendo la fila cruda).
- `estado` de `importaciones`: la corrida por comando pasa `leida` → `validada` / `con_errores` (validada con filas rechazadas, igual aplicable) → `aplicando` → `aplicada` (con `filas_ok` = cargadas y `filas_error` = rechazadas).

### 4.9 Casos08 — seguimiento (E1), facturación (E3) (dueño: Casos08) — §6.11

Nivel: tablas + columnas clave (el §11 lo arranca en la E1; su detalle fino de pantalla se define en la entrega).

| Tabla | Columnas clave | Relaciones / reglas | § |
|---|---|---|---|
| `casos_08` | `caso_id` **PK**/FK, `radicacion_origen` VARCHAR(80) (registro), `radicacion_provincia_id` FK, `radicacion_actual` / `radicacion_actual_provincia_id` (desde la última transferencia), `patente_ente` (`provincia`, `municipio`), `espera_desde`, `a_autofacturar`, `venta_cliente` / `venta_fecha` / `venta_archivo_id`, `denuncia_requerida` NULL, `tipo_gestion` VARCHAR(20), `lleva_factura` TINYINT NULL, `factura_determinada` TINYINT (dos datos distintos), `deuda_patentes` / `deuda_multas` BIGINT, `camino` VARCHAR(8) (`espera`, `corto`, `largo`), `espera_vence_at` (instantánea de `casos08.espera.dias`), `decidido_desarmar_at` / `_por` / `_motivo` (vuelve al circuito de baja), `cerrado_at` | 1:1 con `casos` (`tipo_caso = formulario_08`) | 6.11 |
| `transferencias_08` | `[E]`, `caso_id` FK, `tipo` (`a_aval`, `a_cliente`, `directa_comprador`), `fecha`, `cliente_nombre`, `cliente_id` FK NULL (E3), `archivo_id` | apaga la demora correspondiente | 6.11 |
| `comprobantes_compra_08` | `[E]`, `caso_id` FK, `tipo` (`factura_compania`, `factura_vendedor`, `autofactura`), `numero`, `fecha`, `archivo_id` | la autofactura se **registra** (papel con CAI, D-229) | 6.11 |
| `tramites_impositivos` | `[E]`, `caso_id` FK, `momento` (`entrada`/`salida`), `tipo` (`baja`, `alta`, `cambio`), `ente` VARCHAR(80), `radicacion_anterior`, `radicacion_nueva`, `fecha` NULL, `archivo_id` NULL | NULL `fecha` = pendiente a la vista | 6.11 |
| `exenciones_patentes` | `[E]`, `caso_id` FK, `numero_tramite`, `estado` (`por_solicitar`, `presentada`, `derivada_expediente`, `resuelta`), `fecha_estimada_respuesta`, `expediente` NULL, `avisa_hasta_centesimas` SMALLINT NULL (propio del vehículo; NULL = el general), `suma_centesimas` SMALLINT, `cierra` TINYINT NULL | dos colas: presentada sin resolver / no solicitada | 6.11 |
| `exenciones_pasos` | `[H]`, `exencion_id` FK, `paso`, `fecha`, `archivo_id` (el correo del ente) | | 6.11 |
| `exenciones_cuotas` | `id`, `exencion_id` FK, `cuota`, `tipo` (`completa`, `media`, `parcial`), `centesimas` SMALLINT | control de que "la suma cierre": se cuentan cuotas, en centésimas | 6.11 |
| `tenencias_08` | `[E]`, `caso_id` FK, `tipo` (`estadia`/`flota`), `desde` DATE, `hasta` DATE NULL | flota: entra y sale | 6.11 |
| `seguros_flota` | `[E]`, `tenencia_08_id` FK, `poliza`, `vence_el`, `importe_cuota` BIGINT | datos a definir (§8) | 6.11 |
| `cuotas_patente` | `[E]`, `caso_id` FK, `ente` (`provincia`/`municipio`), `periodo`, `importe` BIGINT, `vence_el`, `pagada_at` NULL, `archivo_pago_id` NULL, `a_cargo_de` (`cliente`/`aval`), `movimiento_cc_id` FK NULL (E3) | "lo que la da por pagada es el comprobante": **CHECK** `pagada_at IS NULL OR archivo_pago_id IS NOT NULL` | 6.11 |
| `multas` | `[E]`, `caso_id` FK, `fecha`, `importe`, `archivo_id`, `a_cargo_de`, `movimiento_cc_id` NULL | igual que la cuota | 6.11 |
| `denuncias_venta` | `[E]`, `caso_id` **UK** FK, `fecha`, `archivo_id` | **CHECK** comprobante obligatorio | 6.11 |

Regla transversal del 08 (§6.11): "cada fecha que se registra lleva su comprobante adjunto" → en cada tabla, **CHECK** `fecha IS NULL OR archivo_id IS NOT NULL` donde aplica.

---

## 5. Diccionario — Entrega 2 (nivel tablas + columnas clave + relaciones)

| Tabla | Dueño | Columnas clave | Relaciones y reglas en la base | § |
|---|---|---|---|---|
| `consultas_buscador` | Ordenes | `[E]`, `pieza_id` FK NULL, `caso_id` FK, `pieza_catalogo_id` FK, `vendedor_id`, `buscador_id` NULL, `estado` (`abierta`, `respondida`, `cerrada`), `respondida_at` | índice `(buscador_id, estado)`, `(vendedor_id, estado)` | 6.5 |
| `consultas_buscador_mensajes` | Ordenes | `[H]`, `consulta_id` FK, `texto`, `archivo_id` NULL (foto), `uuid` UK | el hilo con su tiempo de respuesta | 6.5 |
| `ordenes_desarme` | Ordenes | `[E]`, `pieza_id` FK, `caso_id` FK, `vendedor_id`, `area` (`exterior`/`interior`), `ubicacion_id` (dónde está el auto), `dirigida_a` FK users NULL, `asignada_a` NULL, `estado` (`pedida`, `esperando_auto`, `en_desarme`, `lista`, `rechazada`, `cancelada`), `prioridad` (`normal`/`cliente_esperando`), `autorizacion_prioridad_id` NULL, `seniada` TINYINT, `nota` VARCHAR(500), `aviso_stock_omitido` TINYINT, `pedida_at`, `en_desarme_at`, `lista_at` | **UK** generada `abierta_clave = IF(estado IN ('pedida','esperando_auto','en_desarme'), pieza_id, NULL)` → una sola orden abierta por pieza (doble clic, dos vendedores). Índices `(estado, ubicacion_id, area)` (trabajo del día), `(vendedor_id, estado)`, `(caso_id, estado)` (compactación) | 6.5, 6.10 |
| `ordenes_desarme_estados_historial` | Ordenes | `[H]`, `orden_id` FK, `estado_desde`, `estado_hacia`, `motivo` | índice `(orden_id, created_at)`; "cuánto tarda cada orden" | 6.10 |
| `rechazos_orden` | Ordenes | `[E]`, `orden_id` FK, `motivo` VARCHAR(500) **NOT NULL**, `archivo_id` NULL, `ajuste_stock_id` FK NULL | **CHECK** `CHAR_LENGTH(TRIM(motivo)) > 0` — motivo obligatorio en la base | 6.5 |
| `personal_desarme` | Ordenes | `user_id`, `ubicacion_id`, `area`, `especialidades` JSON (diferenciales, cremalleras) | PK `(user_id, ubicacion_id, area)`; reparto por ubicación y área | 6.5 |
| `pedidos_movimiento` | Órdenes (dudas.md DN-110: lo genera la orden, uno abierto por vehículo y área; estados `pendiente`, `tomado`, `cumplido`, `cancelado`; sin `orden_desarme_id`; desde el vehículo partido lleva `estructura_id` y es uno abierto por vehículo, área **y parte**, DN-120; también lo sostiene un `envios_a_desarme` pendiente, DN-133) — fila original: Predio | `[E]`, `caso_id` FK, `estructura_id` NULL, `orden_desarme_id` FK NULL, `destino_ubicacion_id`, `responsable_id`, `estado` (`pedido`, `en_curso`, `hecho`, `cancelado`), `hecho_at` | al completarse abre la nueva `ubicaciones_vehiculo` | 6.1, 6.5 |
| `remitos_internos` | Stock | `[E]`, `numero` INT UNSIGNED **UK** (secuencia `remito_interno`), `origen_ubicacion_id`, `destino_ubicacion_id`, `estado` (`armado`, `despachado`, `recibido`, `con_diferencias`), `despachado_at`, `recibido_at` | se genera solo al mover piezas | 6.4, 6.9 |
| `remitos_internos_lineas` | Stock | `id`, `remito_interno_id` FK, `pieza_id` FK, `rp`, `oblea_numero` NULL, `estado_conservacion`, `origen_texto` (estante o zona), `recibida` TINYINT NULL, `diferencia_motivo` NULL | UK `(remito_interno_id, pieza_id)`; "en destino se confirma pieza por pieza" | 6.4 |
| `faltantes` | Stock | `[E]`, `pieza_id` FK, `registrado_por`, `motivo`, `archivo_id` NULL, `resolucion` (`ubicacion_corregida`, `baja`, `apareció`), `ajuste_stock_id` NULL | | 6.4 |
| `ajustes_stock` | Stock | `[E]`, `pieza_id` FK, `tipo`, `motivo`, `origen` (`rechazo_orden`, `faltante`, `otro`), `autorizacion_id` FK NULL, `aplicado_at` NULL | **CHECK** `origen <> 'rechazo_orden' OR aplicado_at IS NULL OR autorizacion_id IS NOT NULL` — el ajuste por rechazo no se aplica sin autorización | 6.4, 6.5 |
| `compactaciones` | Stock | `[E]`, `caso_id` FK, `estructura_id` FK NULL (la parte del partido), `estado` (`esperando_autorizacion`, `marcada`, `retirada`, `no_autorizada`), `via` (`lista`, `patio`, `logistica`), `motivo` VARCHAR(500) NULL, `confirmada` TINYINT, instantánea: `dado_de_baja`, `tramite_finalizado`, `piezas_puestas`, `piezas_comprometidas`, `ordenes_abiertas`; `autorizacion_id` FK NULL, `autorizacion_uuid`, `motivo_no_autorizada`, `marcada_at`/`marcada_por`, `retirado_at`/`retirado_por`. La constancia es un documento del caso (`constancia_compactacion`); la venta de chatarra (E3) le suma su columna | ver §7.5 y §7.6: **CHECK** de la baja, de los pendientes sin autorización, del motivo (directa o con piezas puestas) y del retiro; **UK** `vigente_clave` = una vigente por vehículo y parte (dudas.md DN-124 a DN-126) | 6.4 |
| `envios_a_desarme` | Órdenes | `[E]`, `caso_id` FK, `estructura_id` FK NULL, `estado` (`pendiente`, `cumplido`, `cancelado`), `origen_ubicacion_id`, `destino_ubicacion_id` NULL, `nota` NULL, `cerrado_at`/`cerrado_por`, `created_by` | la decisión de logística de mandar un vehículo al desarme de interior (dudas.md DN-133); **UK** `abierto_clave` = uno pendiente por vehículo y parte; mientras espera sostiene el `pedidos_movimiento` al interior | 6.1 |
| `codigos_equivalencia` | Stock | `[E]`, `codigo` VARCHAR(20) **UK**, `pieza_catalogo_id` FK, `descripcion` | "la misma pieza en varios modelos lleva el mismo código" | 6.5 |
| `codigos_equivalencia_items` | Stock | `id`, `codigo_equivalencia_id` FK, `marca_id`, `modelo_id`, `anio_desde`, `anio_hasta`, `nota` (por adaptación) | índice `(marca_id, modelo_id, anio_desde, anio_hasta)`; **CHECK** `anio_desde <= anio_hasta` | 6.5 |

---

## 6. Diccionario — Entrega 3 (nivel tablas + columnas clave + relaciones)

| Tabla | Dueño | Columnas clave | Relaciones y reglas en la base | § |
|---|---|---|---|---|
| `clientes` | Ventas | `[E]`, `nombre`, `apellido`, `razon_social` NULL, `cuit_dni` VARCHAR(11) NULL, `condicion_fiscal` (`responsable_inscripto`, `monotributista`, `consumidor_final`, `otros`), `telefono` NULL, `email` NULL, `domicilio`, `localidad`, `activo` | índices `(cuit_dni)`, `(telefono)`, FULLTEXT `(nombre, apellido, razon_social)` — "avisa si ya existe" | 6.6 |
| `ventas` | Ventas | `[E]`, `numero` UK, `cliente_id` NULL (borrador), `vendedor_id`, `ubicacion_id` (sucursal), `retira_en_ubicacion_id`, `estado` (`borrador`, `enviada_a_facturar`, `seniada`, `cerrada`, `entregada`, `anulada`), `consulta_cliente_id` NULL, `concepto_fuera_comprobante_id` NULL, `importe_fuera_comprobante` BIGINT NULL | índice `(vendedor_id, estado)`, `(cliente_id, estado)` | 6.6 |
| `renglones_venta` | Ventas | `[E]`, `venta_id` FK, `tipo` (`pieza_con_documentacion`, `pieza_sin_documentacion`, `vehiculo`, `chatarra`), `pieza_id` NULL, `caso_id` NULL (vehículo entero / chatarra), `descripcion`, `cantidad`, `precio_unitario` BIGINT, `bonificacion_pb` INT, `sujeto_a_consulta` TINYINT, `consulta_buscador_id` NULL, `estado` (`confirmado`, `a_consulta`, `dado_de_baja`) | **UK** generada `pieza_activa = IF(estado <> 'dado_de_baja', pieza_id, NULL)` → una pieza no se vende dos veces; **CHECK** `tipo` ↔ `pieza_id`/`caso_id` | 6.6, 6.1 |
| `senias` | Ventas | `[E]`, `venta_id`, `modo` (`monto`/`porcentaje`), `importe` BIGINT, `estado` (`pedida` → `tomada` → `aplicada` / `vencida`; `devuelta`), `tomada_at` / `tomada_por` NULL (la caja que la cobra), `acreditacion_pendiente` TINYINT (transferencia: tomada pero sin acreditar hasta que administración la confirma; nunca se acredita sola), `autorizacion_id` NULL (fuera de política), `comprobante_id` NULL | La seña queda **tomada cuando la caja la cobra**, no cuando el vendedor la pide: recién ahí se reserva la pieza, corren los 15 días y la orden se marca "señada" (DN-16). **CHECK** `estado = 'pedida' OR tomada_por IS NOT NULL` | 6.6 |
| `reservas` | Ventas | `[E]`, `pieza_id`, `senia_id`, `cliente_id`, `reserva_hasta` (instantánea de `ventas.reserva.dias`), `pausada_por_tramite` TINYINT, `estado` (`vigente`, `vencida`, `liberada`, `consumida`) | **UK** generada `vigente_clave = IF(estado='vigente', pieza_id, NULL)` → nunca dos reservas vigentes sobre una pieza | 6.6 |
| `consultas_cliente` | Ventas | `[E]`, `vendedor_id`, `pieza_catalogo_id`, `pieza_id` NULL, `cliente_id` NULL, `nombre`, `telefono` NULL, `estado`, `venta_id` NULL | alimenta `panel_conversion_diaria` | 6.6, 6.10 |
| `precios` | Ventas | `[E]`, `pieza_catalogo_id` (tipo de pieza × marca × modelo con versión y combustible × año o rango; sin familia: la pestaña del Excel es `piezas_catalogo.rubro`, DM-15), `marca_id`, `modelo_id`, `submodelo` NULL, `combustible_id` NULL, `anio_desde`, `anio_hasta`, `variante_id` NULL, `importe` BIGINT, `cargado_at`, `vigente_hasta` NULL | **UK** generada sobre la clave + vigente; **CHECK** `anio_desde <= anio_hasta`; índice `(pieza_catalogo_id, marca_id, modelo_id, anio_desde)` | 6.6 |
| `variantes_pieza` | Ventas | `[E]`, `pieza_catalogo_id`, `nombre` (con lupa, LED…) | UK `(pieza_catalogo_id, nombre)` | 6.6 |
| `razones_sociales` | Facturacion | `[E]`, `nombre`, `cuit`, `condicion_iva`, `cuonti_cuenta_id` VARCHAR(40) (`cta_…`, ADR-005 §2), `activo` | UK `cuit`; UK `cuonti_cuenta_id`. El certificado vive en Cuonti, no en Aval | 6.7 |
| `puntos_venta` | Facturacion | `[E]`, `razon_social_id`, `numero` SMALLINT, `ubicacion_id`, `activo` | UK `(razon_social_id, numero)` | 6.7 |
| `comprobantes` | Facturacion | `[E]`, `external_ref` VARCHAR(60) **UK** (`comprobante-<uuid>` / `nc-<uuid>`, ADR-005 §6), `cuonti_comprobante_id` VARCHAR(40) NULL, `error_code` VARCHAR(60) NULL, `request_id` VARCHAR(60) NULL, `pdf_archivo_id` NULL, `venta_id` NULL, `tipo` (`factura_a`, `factura_b`, `nota_credito_a`, `nota_credito_b`, `interno_respaldo`), `punto_venta_id` NULL, `numero` NULL, `estado` (`pendiente`, `procesando`, `autorizado`, `rechazado`, `emitido_interno`), `cae`, `cae_vence_el`, `total` BIGINT, `importe_documentado_minimo` BIGINT (instantánea, §7.7), `cobertura_confirmada_por` FK users NULL, `cobertura_confirmada_at` NULL (quién confirmó emitir por menos de lo documentado y cuándo), `comprobante_asociado_id` NULL (NC), `razon_social_id` | **UK** `(punto_venta_id, tipo, numero)`; invariante 7 **sin CHECK ni trigger**: avisa, no bloquea (§7.7); **CHECK** `(cobertura_confirmada_por IS NULL) = (cobertura_confirmada_at IS NULL)`; **CHECK** `tipo = 'interno_respaldo' OR punto_venta_id IS NOT NULL` | 6.7 |
| `comprobantes_renglones` | Facturacion | `id`, `comprobante_id`, `renglon_venta_id` NULL, `pieza_id` NULL, `oblea_id` NULL, `codigo` (= RP, D-306; en la pieza legada sin caso, su código interno, DM-06), `descripcion` (nombre + oblea + RP, + certificado), `cantidad`, `precio_unitario`, `bonificacion_pb`, `subtotal`, `garantia_dias` (instantánea) | **FK compuesta** `(oblea_id, pieza_id) → obleas(id, pieza_id)` (§7.2); UK `(id, pieza_id)` | 6.7 |
| `medios_pago` | Facturacion | `id`, `codigo` (`contado`, `transferencia`, `tarjeta_credito`, `tarjeta_debito`, `cheque`, `echeq`, `cuenta_corriente`, `mercado_pago`, `pagare`), `activo` | qué medios "documentan" = parámetro `facturacion.medios_documentados` | 6.7 |
| `cobros` | Facturacion | `[E]`, `venta_id`, `medio_pago_id`, `importe` BIGINT, `recargo` BIGINT, `plazo_dias`, `vence_el`, `estado` (`registrado`, `pendiente_acreditar`, `acreditado`), `acreditado_por` NULL | "nunca se da por acreditado solo": **CHECK** `estado <> 'acreditado' OR acreditado_por IS NOT NULL` | 6.6, 6.7 |
| `piezas_pendientes_facturar` | Facturacion | `id`, `pieza_id` **UK**, `oblea_id`, `venta_id`, `comprobante_interno_id`, `comprobante_renglon_id` NULL, `facturada_at` NULL | **FK compuesta** `(comprobante_renglon_id, pieza_id) → comprobantes_renglones(id, pieza_id)` → "cada oblea en el renglón de su propia pieza" (D-309) | 6.7 |
| `remitos_entrega` / `remitos_entrega_lineas` | Facturacion | `numero` UK, `venta_id`, `entregado_at`; líneas: `pieza_id`, `rp`, `oblea_numero`, `facturado` | base de la facturación parcial; `EntregaRegistrada` | 6.7 |
| `cuentas_corrientes` | Facturacion | `[E]`, `cliente_id` **UK**, `limite` BIGINT NULL (§8), `activa` | | 6.7 |
| `movimientos_cuenta_corriente` | Facturacion | `[H]`, `cuenta_corriente_id`, `tipo` (`debe`/`haber`), `importe`, `comprobante_id` NULL, `recibo_id` NULL, `origen` (`venta`, `recibo`, `migracion_saldo`, `recupero_08`) | saldo = suma; índice `(cuenta_corriente_id, created_at)` | 6.7, 10 |
| `recibos` | Facturacion | `[E]`, `numero` UK, `cliente_id`, `importe` | | 6.7 |
| `cierres_caja` / `cierres_caja_medios` | Facturacion | `cajero_id`, `ubicacion_id`, `fecha`, `diferencia` BIGINT, `comentario`; por medio: `esperado`, `contado` | UK `(cajero_id, ubicacion_id, fecha)` | 6.7 |
| `extractos_bancarios` / `acreditaciones` | Facturacion | extracto: `cuenta`, `archivo_id`, `sha256` UK; acreditación: `fecha`, `importe`, `nombre`, `cuit_dni`, `cobro_id` NULL, `estado` (`pendiente_asignar`, `sugerida`, `confirmada`), `confirmada_por` | **CHECK** confirmada ⇒ `confirmada_por` (la confirma administración) | 6.7 |
| `gastos_generales` / `conceptos_gasto` | Facturacion | `fecha`, `concepto_gasto_id`, `importe`, `medio_pago_id`, `archivo_id` | | 6.7 |
| `conceptos_fuera_comprobante` | Facturacion | `id`, `nombre` UK, `activo` | lista corta ampliable | 6.7 |
| `cuonti_webhooks_recibidos` | Facturacion | `id`, `entrega_id` VARCHAR(60) **UK**, `evento` VARCHAR(40), `payload` JSON, `recibido_at`, `procesado_at` NULL | dedupe de webhooks por `entrega_id` (ADR-005 §7); el comprobante se actualiza en cola | 6.7 |
| `garantias` | Posventa | `id`, `comprobante_renglon_id` **UK**, `entregada_at`, `garantia_hasta` (instantánea 30/15) | | 6.8 |
| `reclamos` | Posventa | `[E]`, `tipo` (`garantia`, `devolucion_sin_reclamo`, `cambio_sin_reclamo`), `comprobante_renglon_id`, `motivo` NOT NULL, `resuelto_en_mostrador` TINYINT, `estado`, `nc_id` NULL, `factura_reemplazo_id` NULL, `pieza_reemplazo_id` NULL, `autorizacion_id` NULL | **CHECK** motivo no vacío (D-268) | 6.8 |
| `reclamos_estados_historial` | Posventa | `[H]` | cuánto llevó | 6.8 |
| `conformidades_entrega` | Posventa | `[E]`, `remito_entrega_id`, `tipo` (`firma_pantalla`/`papel`), `archivo_id`, `tomada_por` | | 6.8 |
| `libros_emisiones` | Libros | ver §3.9 | lo impreso queda congelado ("no se corrige en el medio", §6.3) | 6.9 |
| `panel_conversion_diaria` | Panel | `fecha` + `vendedor_id` PK, `consultas_registradas`, `consultas_con_venta` | D-286 | 6.10 |

Libros: **sin tablas de datos**. Las tres salidas son consultas sobre `comprobantes`/`comprobantes_renglones` (ventas), `remitos_internos`/`_lineas` (remitos) y `casos`/`vehiculos`/`formularios_baja` (compras: dominio · certificado de baja · detalle), pedidas por interfaz al dueño.

---

## 7. Cómo el modelo hace cumplir los 8 invariantes

Cada invariante tiene **guardia en el dominio** (arquitectura §5) **y respaldo en la base**. Lo que sigue es el respaldo en la base y por qué alcanza.

### 7.1 RP correlativo, único de por vida, nunca reutilizado (§6.1, D-033)

```sql
-- dentro de la transacción de AsignarRp (alta del caso o completar un "por identificar")
SELECT ultimo_valor FROM secuencias WHERE nombre = 'rp' FOR UPDATE;   -- serializa altas concurrentes
UPDATE secuencias SET ultimo_valor = ultimo_valor + 1, updated_at = UTC_TIMESTAMP() WHERE nombre = 'rp';
UPDATE casos SET rp = :siguiente, estado = 'activo' WHERE id = :caso AND rp IS NULL;
-- COMMIT
```

1. **Correlativo y sin huecos**: el contador y el caso se escriben en la misma transacción; si el alta falla, el `ROLLBACK` devuelve el número. No hay `AUTO_INCREMENT` (que deja huecos con cada rollback).
2. **Único**: `UNIQUE (casos.rp)`.
3. **Nunca reutilizado**: (a) anular es un **estado**, el RP queda; (b) no hay `deleted_at`; (c) trigger `trg_casos_bd` `BEFORE DELETE ON casos` → `SIGNAL SQLSTATE '45000'`; (d) trigger `trg_casos_bu` `BEFORE UPDATE`: si `OLD.rp IS NOT NULL AND NEW.rp <=> OLD.rp` es falso → error (el RP no se cambia nunca; solo pasa de NULL a un valor); (e) FKs hacia `casos` con `RESTRICT`.
4. **Arranque (§10)**: la migración inserta los casos históricos **con su RP original** (sin tocar la secuencia) y después fija `secuencias.rp.ultimo_valor = <número acordado> - 1` y `valor_inicial`. Un chequeo de la migración falla si `MAX(casos.rp) >= número acordado` (evita colisión con un RP viejo).
5. **Borradores**: el autoguardado del alta (§4) vive en `borradores` y **no consume RP**; el RP se asigna al confirmar (§6.1: "en ese momento se asigna el RP"). Así un alta abandonada no deja un "caso fantasma" ni un hueco. La pantalla muestra "RP propuesto: 99001" leyendo `ultimo_valor + 1` sin bloquear, lo guarda como `rp_propuesto` en el borrador solo para mostrar, y lo fija al confirmar (Anexo C.1; DM-04).
6. **Por identificar (§6.2)**: el receptor crea el caso **sin RP** (`estado = por_identificar`), con aviso a administración; `chk_casos_rp` lo permite solo en ese estado. El RP se asigna cuando **administración completa el alta** (`AsignarRp`), nunca al registrarlo en el predio (D-033; DM-03/DM-20).

**Por qué triggers y no solo dominio**: el RP es la identidad legal-operativa del vehículo y se imprime en la factura. Un `DB::table('casos')->delete()` en un comando de mantenimiento, un `tinker` o un importador mal escrito pasan por encima de Eloquent; el trigger no. Costo: dos triggers triviales y que los tests corran sobre MySQL (no SQLite).

### 7.2 Oblea de una sola pieza para siempre (D-304, D-309)

| Capa | Mecanismo |
|---|---|
| Una oblea → una pieza | `obleas.pieza_id` es **una** columna: no hay forma de que una oblea apunte a dos piezas |
| Una oblea física → una fila | `UNIQUE (obleas.numero_sin_ceros)`: el mismo número escrito con 8, con 10 o sin ceros es la misma oblea (D-186) y no puede entrar dos veces |
| Una pieza → una oblea vigente | `UNIQUE (obleas.pieza_vigente_id)` (generada). Si se suma una definitiva, la provisoria queda ligada a la **misma** pieza, marcada `reemplazada` (FK compuesta `(reemplazada_por_id, pieza_id) → obleas(id, pieza_id)`); nunca pasa a otra (DM-02) |
| Sin reasignación | Trigger `trg_obleas_bu` `BEFORE UPDATE ON obleas`: `IF OLD.pieza_id IS NOT NULL AND NOT (NEW.pieza_id <=> OLD.pieza_id) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'oblea_inmutable'` (lo mismo para `reemplazada_por_id`: solo de NULL a un valor). Más `trg_obleas_bd` que impide `DELETE` de una oblea asignada |
| Sin doble asignación concurrente | La asignación es `UPDATE obleas SET pieza_id = ?, estado = 'asignada' … WHERE id = ? AND pieza_id IS NULL` y se verifica `affected_rows = 1` (arquitectura §5); si dos operarios escanean a la vez, uno gana y el otro recibe "ya asignada" |
| La factura no puede llevar la oblea de otra pieza | `comprobantes_renglones` tiene **FK compuesta** `(oblea_id, pieza_id) → obleas(id, pieza_id)`. Si el renglón es de la pieza A, solo puede referir la oblea cuyo `pieza_id` es A. Lo mismo en `piezas_pendientes_facturar → comprobantes_renglones(id, pieza_id)`: la oblea pendiente se factura **en el renglón de su propia pieza** (D-309). Esto es D-304 hecho cumplir por la base |
| Estado coherente | `chk_obleas_asignada`: asignada o reemplazada ⇔ tiene pieza; `chk_obleas_reemplazada` |

**Decisión: trigger + dominio** (no solo dominio). Justificación: (1) es la regla con más peso normativo del sistema (la oblea es un documento del ente, el comprobante fiscal la cita); (2) el error que evita —reusar la oblea de una pieza vendida sin factura para otra pieza— es exactamente la práctica que D-160/D-309 decidieron **no** permitir, y no puede depender de que ningún desarrollador futuro escriba un caso de uso "corregir oblea"; (3) cuesta 10 líneas y no afecta rendimiento (solo `UPDATE` de `obleas`, ~6.000 por mes). La "oblea pegada en la pieza equivocada" (§6.3) se corrige **físicamente en la pieza**: en el sistema la oblea sigue en la pieza que el ente le asignó, que es la correcta.

### 7.3 Pieza sin documentación identificada por el RP de su vehículo (§6.4, D-107)

- `piezas.caso_id` + `piezas.rp` obligatorios salvo una excepción acotada por la base (copia inmutable: trigger `trg_piezas_bu` impide cambiar `caso_id` y `rp`; NULL → NULL no es un cambio). Una pieza **siempre** sabe de qué auto salió.
- Excepción de migración (DM-06): las piezas compradas en su momento a otros desarmaderos se migran **conservando su código interno** y se buscan por él (§10); no tienen caso y no se les inventa uno ni un RP (falsearía el correlativo). `chk_piezas_caso_legado` solo admite `caso_id` NULL con `origen = 'migracion'` y `codigo_interno_legado` cargado; `chk_piezas_rp` ata `rp` a `caso_id`. En su renglón de factura el código interno va en lugar del RP.
- `mostrador_piezas.rp` indexado: la búsqueda por RP devuelve las piezas con y sin documentación del vehículo.
- En el comprobante: `comprobantes_renglones.codigo = rp` y la descripción "nombre + RP" en las sin oblea (D-306).
- Excepción explícita: el motor del 04CAM (`documento_caso_id` = su 04), con `chk_piezas_doc_propio`.

### 7.4 Vehículo partido: un RP, estructuras ubicables, pieza → estructura (D-281, D-288, D-307)

- `estructuras_vehiculo.caso_id` → **el mismo caso, el mismo RP**. No se crea caso ni secuencia.
- **Una de cada**: `UNIQUE (caso_id, tipo)`.
- **La orden y el pedido a las grúas van a la parte** (DN-120): `ordenes_desarme.estructura_id` y `pedidos_movimiento.estructura_id` (FK a `estructuras_vehiculo`, NULL = vehículo entero). Se mantienen al día cuando la parte se mueve, se parte el vehículo o la pieza cambia de grupo. `pedidos_movimiento.abierto_clave` = `caso:área:parte`.
- **El tipo de un vehículo partido no se cambia** (DN-121): Casos lo rechaza con una regla de negocio antes de llegar a la FK compuesta.
- **Cabina solo en camioneta y camión, en la base**: `estructuras_vehiculo` copia `tipo_vehiculo` y lo ata con **FK compuesta** `(caso_id, tipo_vehiculo) → vehiculos(caso_id, tipo_vehiculo)` (no puede mentir sobre el tipo) + `CHECK (tipo = 'chasis' OR tipo_vehiculo IN ('camioneta','camion'))`. Un auto no puede tener cabina aunque el código se equivoque. (Verificar en la primera migración que MySQL acepta el `CHECK` sobre una columna de FK con `RESTRICT`; si no, pasa a trigger `BEFORE INSERT`.)
- **La pieza apunta a una estructura de su propio vehículo**: FK compuesta `piezas(estructura_id, caso_id) → estructuras_vehiculo(id, caso_id)`. Imposible poner una pieza en el chasis de otro RP.
- **Ubicación propia por estructura**: `ubicaciones_vehiculo.estructura_id` con una posición vigente por estructura (`vigente_clave` UK). La cabina puede estar en un sector del predio y el chasis en un `sector_deposito` (estantería tipo lugar).
- **Tres grupos**: `grupo` no se guarda en `piezas` (se deriva: `estructura_id IS NULL` → `suelta`; si no, `estructuras_vehiculo.tipo`) y se proyecta en `mostrador_piezas.grupo`. Derivado = no se puede desincronizar.
- **Construido en la Entrega 2 (E2-STK-06)**: el `CHECK` sobre la columna de la FK compuesta funciona en MySQL 8.4 sin trigger. `tipo_vehiculo` admite NULL (vehículo sin tipo: solo chasis). `ubicaciones_vehiculo.parte` copia qué parte es. Mientras el vehículo está partido la base no deja cambiarle el tipo (DN-109). Quien pide la ubicación del vehículo entero recibe la de la cabina o, si no hay, la del chasis.
- **"Lo que queda puesto en el chasis se mueve con él"**: como la ubicación de una pieza puesta **es** la de su estructura (no tiene ubicación propia: `chk_piezas_estructura`), mover el chasis mueve sus piezas sin tocar una sola fila de `piezas`.

### 7.5 Marcar para compactar no libera el lugar (§6.4)

- La ocupación es **función de la ubicación, no del estado**: `ocupados(sector) = COUNT(*) FROM ubicaciones_vehiculo WHERE sector_id = ? AND retirado_at IS NULL`.
- `MarcarParaCompactarAction` (Stock) escribe en `compactaciones`; **no toca `ubicaciones_vehiculo`** ni el estado del caso. Es estructuralmente imposible que marcar libere el lugar.
- El lugar se libera **solo** cuando `RegistrarRetiroParaCompactarAction` cierra la fila vigente por `Predio\Contracts\RetiroDeVehiculos` (`retirado_at`, `motivo_retiro = retiro`) y `compactaciones.retirado_at` se completa en la misma transacción. Ahí mismo las piezas que seguían puestas pasan a `compactada` y, si era una parte del partido, la estructura también (DN-129).
- El caso pasa al histórico por otro camino: al cargarse la constancia de compactación, si no le queda nada abierto (`PaseAlHistorico`, DN-130).

### 7.6 Solo se compacta un vehículo dado de baja; autorización si hay señado o comprometido (§6.4, §6.5)

La regla vive en el dominio (`CompactacionPermitida`), porque mira tablas de cuatro módulos. La base guarda **la evidencia** y la hace obligatoria:

```sql
-- compactaciones: instantánea tomada dentro de la transacción, con el caso bloqueado
CHECK (dado_de_baja = 1),
CHECK ( (tramite_finalizado = 1 AND piezas_puestas_comprometidas = 0 AND ordenes_abiertas = 0)
        OR autorizacion_id IS NOT NULL ),
CHECK ( (via = 'lista' AND piezas_puestas = 0)
        OR (confirmada = 1 AND CHAR_LENGTH(TRIM(motivo)) > 0) )   -- D-308: directa o con piezas puestas, confirmación y motivo (DN-125)
```

- **"Dado de baja"** = el vehículo ya no está a nombre del titular registral porque la baja registral está hecha (D-150). En datos: existe `formularios_baja` con la baja registrada para el caso (certificado de baja del 04D, baja del IPV, o el formulario de baja del 04C/04CAM; en el 04CAM, la `parte = chasis`) **y** `tipo_caso <> 'formulario_08'`, salvo un 08 vuelto al circuito de baja (`casos_08.decidido_desarmar_at`). El trámite de **piezas** sin finalizar no lo impide: pide autorización de un superior (§6.4; DM-13).
- **Concurrencia**: la transacción hace `SELECT … FROM casos WHERE id = ? FOR UPDATE` y luego `SELECT … FROM piezas WHERE caso_id = ? AND situacion = 'puesta' FOR UPDATE`; `TomarSenia` bloquea la fila de la pieza. Así no puede entrar una seña entre el conteo y la marca.
- "Una pieza señada que ya se sacó no impide": el conteo es solo sobre `situacion = 'puesta'` (incluidas las del chasis, que se van con él, D-307).

### 7.7 Facturar por menos de lo documentado por la forma de pago: se avisa y la diferencia queda confirmada (D-282, §6.7)

El documento dice que el sistema "puede controlar esa regla… y **avisar antes de emitir**. Qué se factura y cómo sigue siendo decisión de Aval". Por eso el invariante **avisa, no bloquea**, y la base **no** tiene `CHECK` ni trigger sobre la cobertura (DM-14, DN-14).

- **Se mide por venta, acumulado**: lo facturado en todos los comprobantes fiscales de la venta contra lo cobrado con los medios de `facturacion.medios_documentados`. Medirlo por comprobante daría avisos falsos en cada facturación parcial (por porcentaje, monto o renglones, que es legítima, §6.7).
- `comprobantes.importe_documentado_minimo` = instantánea, tomada en la transacción de emisión con la venta bloqueada: `SUM(cobros.importe)` de los medios documentados menos lo ya facturado en comprobantes fiscales anteriores de la misma venta.
- Si `total < importe_documentado_minimo`, `CoberturaComprobante` (dominio) devuelve una **advertencia** con la diferencia; `EmitirComprobante` exige una confirmación explícita y graba `cobertura_confirmada_por` y `cobertura_confirmada_at` en la misma transacción (+ `registro_actividad`). Sin confirmación no se emite; con ella, sí. No pide autorización de un superior: no está en las excepciones de §6.5.
- Los cobros por medio quedan registrados tal cual: la diferencia queda a la vista, no se falsea nada.

### 7.8 Toda venta registrada con factura o comprobante interno (§6.7, D-304)

- `CerrarVenta` crea en la misma transacción el comprobante (fiscal en `pendiente` si ARCA no responde, o `interno_respaldo`).
- Base: `ventas.estado` solo llega a `cerrada` con al menos un `comprobantes.venta_id`; como es una regla entre tablas, el respaldo es la verificación nocturna `integridad:verificar` (arquitectura §5) más un **trigger** `trg_ventas_bu` que, al pasar a `cerrada`, verifica `EXISTS (SELECT 1 FROM comprobantes WHERE venta_id = NEW.id)` (el comprobante se inserta antes del `UPDATE` de estado dentro de la transacción). Se decide en la E3 si el trigger se activa; el modelo lo deja previsto.
- Las piezas con documentación sin factura fiscal quedan en `piezas_pendientes_facturar` (UK `pieza_id`), con el comprobante en que se facturaron (D-309).

---

## 8. Ubicaciones

| Concepto | Tabla | Cómo |
|---|---|---|
| Las cinco ubicaciones + depósitos de terceros | `ubicaciones` (`tipo = propia / deposito_tercero`) | Un depósito de terceros en otra provincia es una ubicación más, con sus vehículos adentro (§6.4) |
| Funciones editables | `ubicaciones_funciones` | `vende`, `desarma_exterior`, `desarma_interior`, `guarda_autos`, `guarda_autopartes`. "¿Este lugar desarma?" = existe la fila. Cuando La Loma abra ventas, se agrega `vende` (§6.4) |
| Zonas y sectores con tope | `zonas`, `sectores` | Letra + número. Cada zona y cada sector tiene su tope propio (D-246), editable, con valor inicial de parámetro (D-277). Desactivar en lugar de borrar (la sectorización se reorganiza) |
| Tope bajo concurrencia | — | `UbicarVehiculo` bloquea en orden `zonas` → `sectores` (`FOR UPDATE`, siempre en ese orden para no generar deadlocks), cuenta las vigentes del sector y de la zona y rechaza con `sector_lleno` o `zona_llena`. Sin contadores desnormalizados que se desincronicen |
| Estanterías con capacidad opcional | `estanterias` | `capacidad` NULL = no limita. Libres = `capacidad − piezas en estante − estructuras ubicadas ahí` |
| Ubicación provisoria | `sectores.es_provisorio = 1` | "Donde se descarga"; puede no tener tope |
| Ubicación actual del vehículo | `ubicaciones_vehiculo` con `retirado_at IS NULL` | Una sola vigente (UK generada). `desde_at` = "desde cuándo está parado" (§6.1). Antes de llegar: `en_transito` (con su tramo) o `en_deposito_tercero`. "Puede tener RP y todavía estar viajando" |
| Ubicación actual de cada estructura | Misma tabla, con `estructura_id` | Al partir: se cierra la vigente del vehículo entero (`motivo_retiro = particion`) y se abre una por estructura |
| Historial | Las filas cerradas | Traslados tramo a tramo, cambios de sector, idas al desarme de interior |
| Ubicación actual de la pieza | Derivada | `en_estanteria` → `piezas.estanteria_id`; `puesta` → la ubicación vigente de su estructura (`piezas.estructura_id`) o, si es NULL, la del vehículo; `desarmada`/sucursal → `piezas.ubicacion_id`; `en_transito` → remito interno abierto. Se proyecta resuelta en `mostrador_piezas.etiqueta_ubicacion` |

**Dueño**: `ubicaciones` y `ubicaciones_funciones` son de **Predio** (DM-16, `arquitectura.md` §2). `zonas` cuelga de ellas y Predio las necesita para la recepción y la ocupación; Stock ya depende de Predio (`STK → PRE`), así que no hay ciclo. `estanterias` sigue en Stock.

---

## 9. Obleas

### 9.1 Número, formato y grafía

| Columna | Qué guarda | Ejemplo inventado |
|---|---|---|
| `codigo_escaneado` | El contenido crudo del QR o del código de barras, si se escaneó (auditoría, DM-21) | (texto del ente con vehículo, color y patente) |
| `numero_leido` | El número tal como vino; en el QR, el `AA`+8 extraído del contenido | `(Rudac 0000012345)` |
| `formato` | Cuál de los formatos reconoció el VO `NumeroOblea` | `etiqueta_04d` |
| `numero` | La forma normalizada **con** sus ceros (ADR-009: sin separadores ni prefijos), para mostrar e imprimir. **No única** | `0000012345` |
| `numero_sin_ceros` | Columna generada: la **identidad** de la oblea, `UNIQUE` | `12345` |

Formatos que conviven (D-112, §6.3), extensibles por Strategy `FormatoOblea` (ADR-009) sin `ALTER`:

| `formato` | Forma | Se lee con |
|---|---|---|
| `historica` | 8 dígitos | código de barras |
| `etiqueta_04d` | 10 dígitos (con ceros adelante) | la planilla del 04D |
| `nueva` | 2 letras + 8 dígitos | QR (provisorias y definitivas); el QR trae datos del vehículo y el número se **extrae** del contenido (D-195). Si no se encuentra, se tipea: está impreso en la oblea |

### 9.2 La identidad de la oblea es el número sin ceros

El **mismo número** llega escrito con distinta cantidad de ceros: la oblea histórica impresa tiene 8 dígitos y empieza con cero, la planilla del 04D lista la misma serie con 10 dígitos, y la factura escribe el "RUDAC" con las cifras significativas (~7) (`analisis-fotos-obleas.md` §1; `analisis-entregables-2026-08-25.md` §3 y §4.2). El propio ente consulta la oblea "sin los ceros a la izquierda" (D-186). Además llega con mayúsculas o minúsculas, espacios, guiones, puntos, la palabra "RUDAC" o "N°" y paréntesis. (Las "cinco maneras" de §5.3 de `analisis-entregables-2026-08-25.md` son del **nombre** de la pieza, no del número.)

**Regla de normalización** — la de ADR-009 §3 (VO `NumeroOblea::parse`, una sola implementación en el Shared):
1. Mayúsculas; sin espacios, guiones, puntos, barras, guiones bajos ni caracteres invisibles; fuera los prefijos conocidos (`RUDAC`, `N°`, `NRO`) y los paréntesis.
2. **Identidad = sin ceros a la izquierda** (`01234567` = `0001234567` = `1234567`). Los ceros se conservan en `numero` para mostrar e imprimir, pero la igualdad y la unicidad se evalúan sobre `numero_sin_ceros` (D-186, DM-01/DM-22). El formato `AA`+8 tiene letras, así que no puede chocar con los numéricos.
3. La estrategia `FormatoOblea` que coincide fija el `formato`; si ninguna coincide → `FormatoObleaDesconocido` (la fila va a revisión, no se fuerza). Una lectura sin ceros (la de la factura) sirve para **buscar**; una oblea nueva nace de una lectura con formato reconocido.

Cómo queda cada grafía, con el modelo:

| Grafía leída | Resuelve por |
|---|---|
| `0000012345`, `-0000012345-`, `0000 012 345`, `(Rudac 0000012345)` | se normaliza → `numero_sin_ceros` (UK) → `const` |
| `00012345` (8 dígitos) o `12345` (la factura, sin ceros) | lo mismo: es la **misma** oblea, misma fila |
| `AB00000001`, `ab-00000001` | `numero_sin_ceros` = `AB00000001` (UK) → `const` |

`numero_sin_ceros` = `TRIM(LEADING '0' FROM numero)` como **columna generada STORED** con **UK** `uk_obleas_identidad` (y `mostrador_piezas.oblea_sin_ceros` con UK `uk_mp_oblea`). Así la base hace cumplir D-304 aunque la misma oblea física llegue por dos caminos (la migración con 8 dígitos y la planilla con 10): la segunda choca contra el UK, la fila va a revisión y **nunca se fusiona sola** (DN-07). La búsqueda es una lectura indexada, sin `LIKE '%…%'`. El chequeo de la migración que agrupa por `numero_sin_ceros` queda como **verificación**, no como decisión.

### 9.3 Tipo y estados

- `tipo`: `historica`, `provisoria`, `definitiva` (§6.3). El manejo de provisorias y definitivas en el stock es §8; valor inicial: la definitiva se suma a la misma pieza y la provisoria queda `reemplazada`, ligada a esa pieza para siempre (DM-02).
- `estado` (máquina `ObleaEstado`):

```
stock propio (IPV):   comprada → llegada → disponible → asignada
emitidas por baja (04D):                     emitida  → asignada
antes de asignar:     disponible → dada_de_baja → denunciada
después de asignar:   asignada (+ perdida_at; la pieza queda solo_venta_directa)
provisoria → definitiva:  asignada → reemplazada (sigue en la misma pieza, reemplazada_por_id)
```

- "Cuántas compraron, cuántas asignaron y **el número de cada disponible**" = `obleas WHERE estado = 'disponible' AND tipo = ?` (índice `(estado, tipo)`) + `compras_obleas`.
- Nivel de reposición: `promedio(vehículos IPV + 04D ingresados por mes, últimos N meses) × promedio de piezas pedidas por vehículo`, con N = parámetro `tramites.obleas.meses_promedio_reposicion` — consulta sobre `casos` y `tramite_piezas`, no tabla.

---

## 10. Estados, historial y etiquetas

| Entidad | Columna(s) de estado | Historial | Para qué sirve el historial |
|---|---|---|---|
| Caso | `casos.estado` + `hitos_caso` | `casos_estados_historial`, `hitos_caso` | Bandeja diaria; anulación con motivo |
| Trámite | `tramites.estado` (+ `semaforo` generada) | `tramites_estados_historial` | "Cuánto tiempo lleva cada baja sin avanzar" (§12.5) |
| Pieza | `confirmacion`, `habilitacion`, `situacion`, `estado_comercial` | `piezas_historial` (con `maquina`) | La ficha "todo lo que le pasó"; los tres momentos de §6.3 |
| Orden de desarme (E2) | `ordenes_desarme.estado` + `pedida_at`/`en_desarme_at`/`lista_at` | `ordenes_desarme_estados_historial` | "Cuánto tarda cada orden" con promedio por sector (§6.10) |
| Oblea | `obleas.estado` | `obleas_historial` | Cruce con el ente |
| Reclamo (E3) | `reclamos.estado` | `reclamos_estados_historial` | "Cuándo se generó, quién lo atendió, cuánto llevó" |

- **La máquina vive en el dominio** (`Domain/States`, arquitectura §4): las transiciones válidas en un solo lugar. La base solo guarda el valor (`VARCHAR(32)`), salvo los `CHECK` que sostienen un invariante.
- Cada transición escribe **en la misma transacción** el nuevo valor, `estado_desde_at` (donde existe) y la fila de historial con `created_by` y `created_at`.
- Patrón común de historial: `<entidad>_id`, `estado_desde` (NULL en el alta), `estado_hacia`, `motivo`, `autorizacion_id`, `created_by`, `created_at`; índices `(<entidad>_id, created_at)` y `(estado_hacia, created_at)`.
- **Etiquetas**: `etiquetas_estado (maquina, valor) → etiqueta, color`. El enum es estable (`en_desarme`); lo que lee el cliente se edita ("Señada", "Pendiente de desarmar" — §6.6 "la palabra la eligen ustedes"). Las API Resources devuelven `{ valor, etiqueta }`.

---

## 11. Permisos (Identidad)

ADR-004 **existe** (propuesto, 18-dic) y este modelo se alinea con él. Resumen de cómo cada pedido de §5.2 queda en tablas:

| Pedido | Dónde |
|---|---|
| Permisos `modulo.accion` | `permisos.clave` (sembrados desde código, enum por módulo) |
| Roles creados por el cliente | `roles` + `rol_permiso` |
| Varios roles por persona; se suman | `rol_user`; unión en `PermisoResolver` |
| Ajustes por persona: otorgar / denegar | `user_permiso_ajuste.efecto` (`concede` / `quita`; **quita gana** sobre el rol: §5.2 "sumar o quitar un acceso concreto… sin tener que crear un rol nuevo", DN-11) |
| Roles fijos | `roles.fijo` |
| Admin delegado por área | `user_area_admin` + `permisos.area_id` + `roles.area_id` + `users.area_id` (qué puede tocar y a quién) |
| Caso Complicado protegido | `permisos.protegido`: dos casilleros, `casos.marcar_complicado` y `casos.levantar_complicado` (ADR-004 §6) |
| Solo lectura / externo | `roles.solo_lectura`, `roles.externo`, `permisos.tipo` |
| Franjas de acceso por perfil | `roles.franja_acceso` (JSON); `feriados`. Franja efectiva = **unión** de las franjas de sus roles (§5.2 "los permisos se suman… los roles no se pisan entre sí", D-136) |
| A quién se avisa el intento fuera de franja | `avisos_suscripciones (tipo_aviso = 'fuera_de_horario')` |
| Registro de actividad con IP | `registro_actividad` (IP en `VARBINARY(16)`, user-agent, sucursal de la sesión) |
| Alcance (propias / sucursal / todas) | Permisos tildables + `user_ubicacion` |

Integridad que agrega el DBA sobre ADR-004: **CHECK** en `user_permiso_ajuste.efecto`; FKs `RESTRICT` desde `rol_user` y `user_permiso_ajuste` (no se pierde quién tenía qué); `CASCADE` solo en `rol_permiso` al borrar un rol (configuración). "Siempre al menos un admin general activo" es regla de la Action (cruza tablas).

---

## 12. Parámetros de negocio

Ninguno hardcodeado. Tabla `parametros` (valor vigente) + `parametros_historial` (vigencias). La vigencia sirve para **auditar** qué regía en una fecha; lo pactado con el cliente no se recalcula: **se copia a la entidad al crearla** (instantánea).

| Clave | Tipo | Valor inicial | Instantánea en | § |
|---|---|---|---|---|
| `ventas.senia.umbral_pago_completo` | dinero | $100.000 | `senias` (la regla aplicada) | 6.6 |
| `ventas.reserva.dias` | dias | 15 | `reservas.reserva_hasta` | 6.6 |
| `ventas.reserva.pausa_si_espera_habilitacion` | booleano | sí | `reservas.pausada_por_tramite` | 6.6 |
| `ventas.precio.dias_desactualizado` | dias | a definir (§8) | — | 6.6 |
| `posventa.garantia.dias_motor_caja` | dias | 30 | `garantias.garantia_hasta` | 6.8 |
| `posventa.garantia.dias_general` | dias | 15 | `garantias.garantia_hasta` | 6.8 |
| `posventa.devolucion.importe_requiere_superior` | dinero | a definir | — | 6.8 |
| `posventa.reclamo.importe_revision_mando_medio` | dinero | a definir | — | 6.8 |
| `tramites.plazo_fin_tramite.dias` | dias | 365 | `tramites.vence_tramite_at`, `plazo_dias_aplicado` | 6.3 |
| `tramites.alarma_365.dias_aviso` | lista | [90, 30]: desde los 90 días antes el trámite cae en "por vencer" y sale el primer aviso; segundo aviso a los 30 (el original puede tardar ~3 meses en volver, D-187). Qué ve administración en esa bandeja es §8 (DN-04) | — | 6.3 |
| `tramites.reiterativo.dias_habiles` | dias_habiles | 5 | `reenvios_tramite.detectado_at` | 6.3 |
| `tramites.bandeja.en_camino.max` | entero | 3 ("con tres alcanza") | — | 6.3 |
| `tramites.obleas.meses_promedio_reposicion` | entero | 3 | — | 6.3 |
| `ordenes.cliente_esperando.limite_por_vendedor` | entero | a definir | — | 6.5 |
| `ordenes.demora.minutos_aviso` | entero | 120 (minutos de trabajo; DH-40, DN-98) | — | 6.5 |
| `ordenes.demora.horario_desde` | hora | 08:30 (desde cuándo cuenta la espera de una orden, en días hábiles; DN-98) | — | 6.5 |
| `ordenes.demora.horario_hasta` | hora | 17:30 | — | 6.5 |
| `predio.sector.tope_inicial` | entero | a definir (§8) | `sectores.tope` al crear | 6.2 |
| `predio.zona.tope_inicial` | entero | a definir (si no se carga, la suma de los topes de sus sectores) | `zonas.tope` al crear | 6.2 |
| `stock.fotos_pieza.max` | entero | 3 | (el `CHECK` de `fotos_pieza` lo fija en 3; si cambia, migración) | 6.4 |
| `stock.oblea_perdida.permite_estanteria` | booleano | no (D-108) | — | 6.3, §8 |
| `casos.reclamo_factura.dias` | dias | a definir (sin valor no se reclama) | — | 6.9 |
| `fotos.original_dias` | dias | 30 (luego se purga la original; queda la 3×2) | — | 6.1 |
| `facturacion.medios_documentados` | lista | transferencia, tarjetas, cheques, Mercado Pago | `comprobantes.importe_documentado_minimo` | 6.7 |
| `casos08.espera.dias` | dias | a definir (30/60/90) | `casos_08.espera_vence_at` | 6.11 |
| `casos08.demora_aval_venta.dias` / `casos08.demora_venta_transferencia.dias` | dias | a definir | — | 6.11 |
| `casos08.exencion.dias` | dias | 90 | — | 6.11 |
| `casos08.exencion.avisa_hasta_cuotas` | entero | 2 (avisa con dos cuotas o menos) | `exenciones_patentes.avisa_hasta_centesimas` si el vehículo lleva uno propio | 6.11 |
| `casos08.cuota_patente.aviso_dias_antes` | dias | a definir | — | 6.11 |
| `casos08.denuncia_venta.obligatoria` | booleano | a definir | — | 6.11 |
| `arca.pendiente.minutos_aviso` | entero | 15 | — | ADR-005 |

Días hábiles = calendario `feriados` + sábados y domingos, en hora argentina.

---

## 13. Idempotencia

Dos capas (ADR-003 §5): el header protege la red, el dato protege el dominio.

| Dónde | Mecanismo en la base |
|---|---|
| Cualquier endpoint que crea algo no duplicable | `idempotency_keys` UK `(user_id, key)`; reenvío idéntico → misma respuesta |
| Acciones encoladas offline desde el celular (recepción, pieza, foto, faltante, pegado de oblea, mensaje al buscador) | El celular genera el `uuid` (UUIDv7) del recurso → `UNIQUE (uuid)` en `recepciones`, `piezas`, `fotos_caso`, `fotos_pieza`, `ubicaciones_vehiculo`, `obleas_historial`, `piezas_historial`, `consultas_buscador_mensajes`, `faltantes`. Un reenvío después de perder la respuesta choca contra el UK y se devuelve el existente |
| Asignación de oblea | `UPDATE … WHERE pieza_id IS NULL` + `UNIQUE (obleas.pieza_vigente_id)` + `UNIQUE (obleas.numero_sin_ceros)` + trigger: repetir la misma asignación es un no-op; asignar otra falla |
| Emisión de comprobantes | `comprobantes.external_ref` UK (ADR-005: `comprobante-<uuid>`, más `Idempotency-Key` derivada del pedido) + UK `(punto_venta_id, tipo, numero)`: nunca dos CAE para la misma operación |
| Avisos | `avisos.idempotency_key` UK (`tipo:sujeto:fecha`): el scheduler puede correr dos veces |
| Listeners async | `eventos_procesados` PK `(listener, evento_id)` |
| Importaciones | UK `(tipo, archivo_sha256)` + UK `(importacion_id, numero_fila)` + `mapeo_legado` UK por id de origen |
| Planilla del ente | UK `(tramite_id, archivo_sha256)` |
| Una orden abierta / una reserva vigente / una venta activa por pieza | UKs sobre columnas generadas (`abierta_clave`, `vigente_clave`, `pieza_activa`) |

---

## 14. Auditoría

- **`created_by` / `updated_by`** en toda tabla transaccional (FK `users`, NULL = proceso del sistema, p. ej. el scheduler o un listener).
- **Historiales append-only** (`*_historial`, `hitos_caso`, `registro_actividad`, `movimientos_cuenta_corriente`): solo `INSERT`. Propuesta (con Seguridad): el usuario MySQL de la app tiene `INSERT, SELECT` sobre esas tablas, sin `UPDATE`/`DELETE`.
- **Soft deletes: ninguno.** Las anulaciones son estados con motivo y autorización (`casos.estado = anulado`, `ventas.estado = anulada`, `ordenes_desarme.estado = cancelada`, comprobante → nota de crédito). Los maestros se desactivan (`activo`). Así "anulado" nunca se confunde con "borrado", y los libros siempre ven lo anulado.
- **Excepciones**: toda excepción autorizada deja `autorizacion_id` en la fila que la usó; las que no piden autorización (omitir el aviso de stock) quedan como columna (`aviso_stock_omitido`) + `registro_actividad`.
- **Instantáneas**: los datos que se imprimen o se pactan (RP y oblea en el renglón, plazo de garantía, vencimiento de reserva, vencimiento del trámite) se **copian** al momento, no se recalculan.

---

## 15. Consultas pesadas

### 15.1 La consulta del mostrador (§6.4, §12.1)

**Volumen**: ~3.500 vehículos × ~50 piezas (30 a 60 por vehículo, `como-funciona-aval.md` §7) ≈ **175.000 filas** sugeridas al arranque, más el depósito. Con ~400 bytes por fila son ~70 MB: entra entero en el buffer pool.

**Por qué una proyección** (`mostrador_piezas`, ADR-008) y no `JOIN`s: la respuesta mezcla pieza (Stock), vehículo (Casos), oblea y habilitación (Tramites), ubicación vigente del vehículo o la estructura (Predio), foto propia o del caso, reserva y precio (Ventas). En vivo serían 7 tablas de 5 módulos con lógica `OR` según la situación de la pieza; ADR-002 además prohíbe esos `JOIN`. La proyección tiene todo resuelto en una fila. Se alimenta con eventos en la cola `proyecciones` (prioridad alta, `afterCommit`) + verificación nocturna + `stock:reproyectar-mostrador`. **Lo que no puede estar desactualizado ni un segundo** (vender dos veces) **no se decide con la proyección**: la seña y la venta bloquean la fila de `piezas` (`FOR UPDATE`) y usan los UK de `reservas` y `renglones_venta`.

**Índices de `mostrador_piezas`** (los de ADR-008 §3, confirmados por el DBA; el UK de oblea va sobre la identidad sin ceros, DM-01 — ADR-008 §3 lo pone sobre `oblea_numero` y hay que alinearlo):

| Índice | Columnas | Búsqueda |
|---|---|---|
| PK | `pieza_id` | |
| `uk_mp_oblea` | `oblea_sin_ceros` (UNIQUE) | por oblea: la entrada se normaliza a la identidad sin ceros, así que 8, 10 dígitos o el "RUDAC" de la factura caen en la misma fila (§9.2) |
| `idx_mp_pieza_modelo_anio` | `(pieza_catalogo_id, modelo_id, anio)` | **la consulta típica**: "motor de Gol 2012" (el modelo ya implica la marca) |
| `idx_mp_equivalencia` | `(codigo_equivalencia_id)` | piezas equivalentes (E2) |
| `idx_mp_vehiculo` | `(marca_id, modelo_id, anio, combustible)` | "todo lo que hay de Gol 2012 nafta" |
| `idx_mp_rp` | `(rp)` | por RP, con los tres grupos |
| `idx_mp_ubicacion` | `(ubicacion_id, estanteria_id)` | por sucursal / depósito / estante |
| `idx_mp_sector` | `(sector_id)` | por predio-zona-sector |
| `idx_mp_historico` | `(codigo_historico)` | código histórico (§10) |

**Consulta modelo** (la arma `ConsultaMostradorQuery`, agregando solo los filtros presentes):

```sql
SELECT mp.pieza_uuid, mp.rp, mp.oblea_numero, mp.nombre_pieza,
       mp.marca_id, mp.modelo_id, mp.version, mp.anio, mp.combustible,
       mp.grupo, mp.donde, mp.etiqueta_ubicacion,
       mp.confirmacion, mp.con_documentacion, mp.habilitada, mp.paso_tramite,
       mp.reservada, mp.reserva_hasta, mp.conservacion, mp.foto_archivo_uuid
FROM mostrador_piezas mp
WHERE mp.pieza_catalogo_id = ?                  -- elegido del autocompletado del catálogo + alias
  AND mp.modelo_id = ?
  AND mp.anio BETWEEN ? AND ?                   -- o = ? ; los de año sin cargar van en una 2.ª consulta (DM-07)
  AND mp.combustible = ?                        -- solo si se filtró
ORDER BY mp.donde, mp.ubicacion_id, mp.rp       -- orden por defecto de ADR-008
LIMIT 50;
```

**EXPLAIN esperado** (MySQL 8, ~175.000 filas; no se corrió):

| id | select_type | table | type | key | key_len | rows | filtered | Extra |
|---|---|---|---|---|---|---|---|---|
| 1 | SIMPLE | mp | range | idx_mp_pieza_modelo_anio | 19 | ~10–60 | 100.00 (≈ 50 con combustible) | Using index condition; Using where; Using filesort |

(`key_len` 19 = dos `BIGINT` de 8 bytes + `anio SMALLINT` nullable de 3.) El `filesort` es sobre decenas de filas: irrelevante. Las otras entradas: por RP → `ref` sobre `idx_mp_rp` (~50 filas); por oblea → `const` sobre `uk_mp_oblea` (1 fila, con la entrada ya sin ceros); por ubicación → `ref` sobre `idx_mp_ubicacion` o `idx_mp_sector`. Objetivo: < 50 ms en el servidor. El precio sugerido no está en la proyección: lo agrega Ventas por interfaz, en lote, para las filas devueltas y solo con `precios.ver` (ADR-008 §4).

**Equivalencias (E2)**: como ADR-008 §3 — se resuelven primero en `codigos_equivalencia_items` (tabla chica, cacheada) los `codigo_equivalencia_id` que aplican al modelo y año, y se busca `codigo_equivalencia_id IN (…) OR (pieza_catalogo_id = ? AND modelo_id = ? AND anio = ?)`; MySQL lo resuelve con `index_merge` (union) de `idx_mp_equivalencia` e `idx_mp_pieza_modelo_anio`. Si el EXPLAIN real no lo elige, se reescribe como `UNION ALL` de las dos ramas.

**Texto libre por pieza**: autocompletado sobre `piezas_catalogo.descripcion` (~350 filas, collation ai_ci) → `pieza_catalogo_id`. Nunca `LIKE '%…%'` sobre las 175.000.

### 15.2 Ocupación del predio (§6.2)

```sql
SELECT z.ubicacion_id, z.letra, s.numero, s.es_provisorio, s.tope,
       COUNT(uv.id) AS ocupados,
       GREATEST(s.tope - COUNT(uv.id), 0) AS libres
FROM sectores s
JOIN zonas z ON z.id = s.zona_id AND z.activo = 1
LEFT JOIN ubicaciones_vehiculo uv ON uv.sector_id = s.id AND uv.retirado_at IS NULL
WHERE s.activo = 1
GROUP BY s.id, z.ubicacion_id, z.letra, s.numero, s.es_provisorio, s.tope
ORDER BY z.ubicacion_id, z.letra, s.numero;
```

Todas tablas de Predio (sin `JOIN` ajeno; los nombres de las ubicaciones se piden por interfaz, cacheados). ~3.500 posiciones vigentes, índice `(sector_id, retirado_at)`: `ref` por sector, sin materializar (coincide con arquitectura §4). El resumen de todos los predios (porcentaje ocupado, libres) es un `GROUP BY z.ubicacion_id WITH ROLLUP` sobre lo mismo; "recibidos en el día" usa `recepciones (recibida_at)`; "sin identificar", `casos (estado)`.

### 15.3 Evitar N+1

- **Mostrador**: una consulta, una fila por pieza con todo resuelto (incluida `foto_archivo_uuid`): cero consultas por fila.
- **Ficha del caso / del vehículo con sus piezas en tres grupos**: `piezas WHERE caso_id = ?` por `idx (caso_id, situacion)` + `with()` explícitos dentro del módulo; `Model::preventLazyLoading()` en local y CI (un lazy load rompe el test).
- **Bandejas** (casos, trámite, órdenes): ordenan y filtran sobre columnas desnormalizadas del propio dueño (`ultimo_hito`, `estado_desde_at`, `vence_tramite_at`), sin leer el historial.
- **Datos de otro módulo en un listado** (p. ej. el RP en la bandeja de órdenes): la interfaz del dueño recibe **la lista de ids** y devuelve un mapa (`CasoLookup::resumenes([ids])`), nunca uno por fila.
- **Panel**: tiempos de desarme sobre `ordenes_desarme (estado, lista_at)` con `AVG(TIMESTAMPDIFF(MINUTE, pedida_at, lista_at))` agrupado por área; cache de 5 minutos.

---

## 16. Migración Cero4D → modelo nuevo

Fuente: `estructura-sistema.md` (esquema, sin datos). La migración sale de la base SQL Server del Cero4D (D-096) por el pipeline de `importaciones` (idempotente, con `mapeo_legado`). **Los usuarios no se migran** (§10).

### 16.1 El 04D (alta del caso)

| Origen Cero4D | Destino | Nota |
|---|---|---|
| `Alta 04d` (n.º de alta) | `casos.rp` + `mapeo_legado` | Es el RP del caso: el número del vehículo del Listado Desarmador, del mismo rango que el RP pintado (D-071, D-107; DM-05). Muestra de control de 10 casos en la migración: el RP del alta = la columna `RP` del stock de sus piezas |
| `Fecha` | `casos.fecha_alta` | |
| `chkF04D` / `chkIPV` / `chkBajaDefinitiva` / `chkAltaMotor` / `chkFormularioCeroOcho` | `casos.tipo_caso` = `baja_04d` / `ipv` / `baja_04c` / `baja_04cam` / `formulario_08` | Si vienen dos marcados → fila a revisión |
| `chkRecuperoRobo` / `chkPagoDiferencia` | `casos.variante_08` = `recupero_robo` / `pago_diferencia` | `chkPagoDiferencia` → `pago_diferencia` + `casos_08.factura_determinada = 0`: aparecen como "sin determinar" y administración los resuelve con el circuito normal (§6.11, DM-10) |
| `chkCasoComplicado` (y `listCero04dCasosComplicados`) | `casos.complicado = 1` | |
| `Fecha Histórico` (`listCero04dHistorico`) | `casos.estado = historico`, `historico_at` | |
| `Nro 04D` | `formularios_baja.numero_formulario` (`tipo = 04d`) | |
| `nroCertificadoBaja`, n.º de control | `formularios_baja.numero_certificado_baja`, `numero_control` | ⚠️ trae `ImportacionExcel` en vez de número en parte del histórico → NULL + marca |
| `Nro Siniestro` | `casos.numero_siniestro` | |
| `Patente(dominio)` | `vehiculos.dominio` normalizado | |
| `MarcaAuto` / `ModeloAuto` / `subModelo` | `vehiculos.marca_id` / `modelo_id` / `submodelo` | Vía `mapeo_legado` de marcas y modelos |
| (no existe) | `vehiculos.anio` = NULL, o el año de la planilla IPV adjunta, si existe (se lee con ADR-009) | El Cero4D no tiene año. Los 04D no lo recuperan (su planilla solo trae el dominio). El año se completa en la recepción y en las confirmaciones (§10; DM-07) |
| `Tipo` | `vehiculos.tipo_vehiculo` si mapea a auto/camioneta/camión | A confirmar con una muestra |
| `NumeroMotor` / `MarcaMotor` / `NumeroChasis` / `MarcaChasis` | `vehiculos.*` | También en "Facturas de compra de restos" |
| `Color`, `TipoCombustible`, `chkTieneGnc` | `color_id`, `combustible_id`, `tiene_gnc` | |
| `Articulo20` | `casos.clasificacion_normativa` = `art_20_bis` | D-138: el 20 ya no se usa; si aparece, se migra igual y se marca |
| `Empresa` | `casos.compania_id` | |
| `EmpresaAdministrador` / `Administrador` | `casos.tramitador_id` | A confirmar que es el tramitador |
| `Transporte`, `DatosRetiro`, `DatosEnvio`, `Provincia`, `Localidad` | `traslados`/`tramos_traslado.transporte_id`, `casos.datos_retiro`, `datos_envio`, `retiro_provincia_id`, `retiro_localidad` | |
| `Precio` / `PrecioDolar` / `ValorDolar` | `casos.costo` / `costo_usd` + `cotizaciones_dolar (fuente = 'migracion')` | |
| `Pago Unidades` (`listPagoUnidades`: fecha, factura, importe) | `ordenes_pago` + `ordenes_pago_facturas`; `casos.estado_pago` | `ddlRetiene` (retenciones) no se migra: fuera de alcance (§9) |
| `Factura` / `listFacturaCompraRestos` | `facturas_proveedor` + `facturas_proveedor_casos` | |
| `semaforo04d` (0,1,2,3,4,33,44) | completitud documental del caso (hito `documentacion_recibida` / `tramites.documentacion_en_bahia_at`), **no** `tramites.estado` | Es el color de la columna **Alta**: `4` = azul = la documentación física ya está en Bahía Blanca, condición para enviar (D-189). Los valores ≠ 4 son documentación incompleta del caso (DM-08) |
| `recupero` (0,1,2) + `Autorización` | `tramites.estado` (+ semáforo) y `piezas.habilitacion` | Es la columna del trámite: rojo (por defecto) → blanco (planilla enviada) → azul (finalizado y piezas cargadas) (D-098). `recupero = 1` → `finalizado` / `habilitada` ("apto" = alta azul + recupero azul, demo 27-ago). `recupero ∈ {0,2}` → `enviado` si el `Tracking` tiene el hito "se envió la planilla de individualización", si no `armando` (cuál de 0/2 es rojo y cuál blanco se lee de los datos con ese cruce). Dudosos → `armando` |
| `UbicacionVh` | `ubicaciones_vehiculo` (vigente) | Se cruza con la **planilla de posiciones por sector** (§10); lo que no parsea → sector provisorio + marca |
| `Tracking` | `hitos_caso` (`tipo = legado`) / `casos.ultimo_hito` | |
| `MailRegistro`, `Comentario` | `casos.comentario` | |
| Adjuntos (`uploadFile*`: formulario 04D, baja/desarme, título) | `archivos` + `documentos_caso` | |

### 16.2 El stock

| Origen | Destino | Nota |
|---|---|---|
| `idPieza` (~38 tipos) | `piezas.pieza_catalogo_id` | Tabla de equivalencia **manual** tipo Cero4D → código oficial (una vez, revisada con el cliente) |
| `oblea` | `obleas` (`numero` canónico ADR-009, `numero_leido` = tal cual, `formato` detectado, `origen = migracion`, `estado = asignada`, `pieza_id`) | La misma oblea puede venir con 8, 10 o sin ceros y con separadores: se compara por `numero_sin_ceros` (UK). Si una fila choca con otra ya cargada, va a revisión: **nunca se fusiona sola** (§9.2) |
| `RP` (columna de Lista Stock Filtros) | `piezas.caso_id` / `rp` vía `casos.rp` | Es el RP del vehículo de origen (DM-05). Sin caso → pieza legada identificada por su código interno: `caso_id`/`rp` NULL (`chk_piezas_caso_legado`, DM-06). Cuántas son se ve en la carga (D-085) |
| `codigoInterno` | `piezas.codigo_interno_legado` | Buscable (§10) |
| `codigoInternoAuto` | `piezas.codigo_interno_auto_legado` | Legado (compras a otros desarmaderos): se guarda y se puede buscar |
| `idMarca`, `idModelo`, `comentarioSubModelo`, `idTipoCombustible` | Solo validación contra el vehículo del caso | Si difieren → reporte |
| `ubicacion` (texto) | `estanterias` (se crean con el nombre de hoy) + `piezas.estanteria_id`, `situacion = en_estanteria` | §6.4: "los nombres que ya usan hoy llegan con la migración" |
| `Tipo Stock` | crudo en `importaciones_filas.datos` / `mapeo_legado` | `piezas.con_documentacion` se **deriva** de tener oblea (D-304: la pieza sin documentación se identifica por el RP). `Tipo Stock` solo se usa para reportar las filas que contradicen la regla (DM-11) |
| `nroMotor` / `nroChasis` | `piezas.numero_grabado` (motor) | |
| `nroFormulario04d` / `nroCertificadoBaja` | Validación contra `formularios_baja` | |
| `precioVenta` / `precioCosto` | No se migran a la pieza: quedan en `importaciones_filas.datos` | La lista de precios entra en la E3 desde el Excel |
| `Venta` / `Piezas Vendidas` | Lo vendido **no** entra al stock; solo las ventas con garantía vigente (E3, §10) | |
| `fotos de stock` | `archivos` + `fotos_pieza` (hasta 3) | |
| Vehículos del predio sin stock cargado | `piezas` **sugeridas** desde el catálogo según `tipo_vehiculo` (§10) | El volumen grande del arranque |

### 16.3 Maestros y resto

| Origen | Destino | Entrega |
|---|---|---|
| Empresas (~24) | `companias` (+ `tramitadores`) | E1 |
| Transportes (~111) | `transportes` | E1 |
| Marcas (156) / Modelos | `marcas` / `modelos` | E1 |
| Colores (21), Provincias (24), Combustibles (2) | maestros | E1 |
| Operadores | **no** (usuarios se dan de alta de cero); sus nombres quedan como texto en `hitos_caso` legados | — |
| Listado Desarmador (`Registro Depósito/Comentario/Fotos`) | `hitos_caso` (`tipo = legado`) con el operador como texto | E1 (opcional, historia) |
| Remitos (`Nro Remito · Nro Caso · Fecha`) | No se migran: el libro histórico queda consultable en el sistema viejo (§10) | — |
| Clientes (7.075; `condicionFiscal`, `ctacte`) | `clientes` (dedupe por CUIT/DNI) + `cuentas_corrientes` | E3 |
| Saldos de cuenta corriente | `movimientos_cuenta_corriente (origen = migracion_saldo)` | E3 |
| Pedidos con garantía vigente | `ventas` + `comprobantes` (lo mínimo, §10) | E3 |

### 16.4 Trampas de datos conocidas

- El mismo número de oblea con 8, 10 o sin ceros, y con separadores, "RUDAC" o paréntesis (§9.2).
- Sin año en todo el Cero4D (DM-07: el de la planilla IPV adjunta, si existe).
- `ImportacionExcel` en lugar de certificado de baja en parte del libro de compras.
- Los `.xls` del sistema viejo son **HTML** con otra extensión: leer como HTML.
- "Transferencia" aparece como **pieza** (`CAJA DE TRANSFERENCIA`), no como medio de pago.
- Comprobantes con series escritas de dos maneras (`B2-` y `FB2-`).
- `semaforo04d` es documentación del caso, no el trámite; el trámite sale de `recupero` cruzado con el hito de planilla enviada (§16.1, DM-08).
- Dominios con espacios y guiones: normalizar igual que la búsqueda.
- 🔴 La migración corre en el servidor; **ningún dato real** pasa por el repo, los tests ni los logs (fixtures inventados).

---

## 17. Dudas del modelo

Todas resueltas: ver `docs/dudas.md` (DM-01…DM-22 y DN-01…DN-17, con su fuente). Lo que cambia el modelo ya está aplicado en las secciones de arriba.

---

## 18. Conteo de tablas

| Entrega | Módulo | Tablas | Cantidad |
|---|---|---|---|
| **E1** | Shared | `secuencias`, `parametros`, `parametros_historial`, `feriados`, `etiquetas_estado`, `archivos`, `idempotency_keys`, `eventos_procesados`, `borradores` | 9 |
| **E1** | Identidad | `users`, `areas`, `permisos`, `roles`, `rol_permiso`, `rol_user`, `user_permiso_ajuste`, `user_area_admin`, `user_ubicacion`, `registro_actividad`, `autorizaciones`, `autorizaciones_config` | 12 |
| **E1** | Avisos | `avisos`, `avisos_destinatarios`, `avisos_suscripciones`, `avisos_preferencias`, `avisos_tramitadores`, `plantillas_aviso` | 6 |
| **E1** | Casos | `companias`, `tramitadores`, `transportes`, `marcas`, `modelos`, `combustibles`, `colores`, `provincias`, `cotizaciones_dolar`, `casos`, `vehiculos`, `casos_estados_historial`, `hitos_caso`, `formularios_baja`, `tipos_documento`, `documentos_caso`, `fotos_caso`, `traslados`, `tramos_traslado`, `bateas`, `facturas_proveedor`, `facturas_proveedor_casos`, `ordenes_pago`, `ordenes_pago_facturas`, `gastos_caso` | 25 |
| **E1** | Tramites | `piezas_catalogo`, `piezas_catalogo_vigencias`, `pieza_catalogo_alias`, `tramites`, `tramites_estados_historial`, `tramite_piezas`, `planillas_ente`, `planillas_ente_filas`, `reenvios_tramite`, `constancias_ingeniero`, `pedidos_urgentes_tramite`, `compras_obleas`, `obleas`, `obleas_historial` | 14 |
| **E1** | Predio | `ubicaciones`, `ubicaciones_funciones`, `zonas`, `sectores`, `recepciones`, `recepciones_diferencias`, `ubicaciones_vehiculo` | 7 |
| **E1** | Stock | `estanterias`, `estructuras_vehiculo`, `piezas`, `piezas_historial`, `fotos_pieza`, `mostrador_piezas` | 6 |
| **E1** | Importacion | `importaciones`, `importaciones_filas`, `mapeo_legado` | 3 |
| **E1** | Casos08 (seguimiento) | `casos_08`, `transferencias_08`, `comprobantes_compra_08`, `tramites_impositivos`, `exenciones_patentes`, `exenciones_pasos`, `exenciones_cuotas`, `tenencias_08`, `seguros_flota`, `cuotas_patente`, `multas`, `denuncias_venta` | 12 |
| | | **Subtotal Entrega 1** | **93** |
| **E2** | Ordenes | `consultas_buscador`, `consultas_buscador_mensajes`, `ordenes_desarme`, `ordenes_desarme_estados_historial`, `rechazos_orden`, `personal_desarme`, `envios_a_desarme` | 7 |
| **E2** | Predio | `pedidos_movimiento` | 1 |
| **E2** | Stock | `remitos_internos`, `remitos_internos_lineas`, `faltantes`, `ajustes_stock`, `compactaciones`, `codigos_equivalencia`, `codigos_equivalencia_items` | 7 |
| | | **Subtotal Entrega 2** | **15** |
| **E3** | Ventas | `clientes`, `ventas`, `renglones_venta`, `senias`, `reservas`, `consultas_cliente`, `precios`, `variantes_pieza` | 8 |
| **E3** | Facturacion | `razones_sociales`, `puntos_venta`, `comprobantes`, `comprobantes_renglones`, `medios_pago`, `cobros`, `piezas_pendientes_facturar`, `remitos_entrega`, `remitos_entrega_lineas`, `cuentas_corrientes`, `movimientos_cuenta_corriente`, `recibos`, `cierres_caja`, `cierres_caja_medios`, `extractos_bancarios`, `acreditaciones`, `gastos_generales`, `conceptos_gasto`, `conceptos_fuera_comprobante`, `cuonti_webhooks_recibidos` | 20 |
| **E3** | Posventa | `garantias`, `reclamos`, `reclamos_estados_historial`, `conformidades_entrega` | 4 |
| **E3** | Libros | `libros_emisiones` (+ 3 consultas, no tablas) | 1 |
| **E3** | Panel | `panel_conversion_diaria` | 1 |
| | | **Subtotal Entrega 3** | **34** |
| | | **Total** | **142** |

Sin contar las tablas del framework (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`).

**Triggers** (todos con `SIGNAL SQLSTATE '45000'` y mensaje con código estable): `trg_casos_bu` (RP inmutable), `trg_casos_bd` (sin borrado), `trg_obleas_bu` (pieza inmutable), `trg_obleas_bd` (sin borrado si está asignada), `trg_piezas_bu` (`caso_id` y `rp` inmutables); previsto para la E3: `trg_ventas_bu` (no cerrar sin comprobante). Se crean con `DB::unprepared` en la migración del módulo dueño y tienen su `down()`. **Los tests corren sobre MySQL**, no SQLite.
