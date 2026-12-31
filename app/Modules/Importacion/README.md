# Módulo `Importacion`

**De qué se ocupa:** La carga inicial desde el sistema actual del cliente y sus planillas.

**Sección del documento del sistema (v2.1):** §10

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `importacion/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `ImportacionServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Importacion/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

Fuente: §10 del documento, backlog E1-IMP-06 (herramienta), E1-IMP-01/02 (maestros), modelo-datos §4.8 y §16.

- **Una sola herramienta para todas las planillas** (E1-IMP-06 crit. 3). Cada fuente es un importador enchufable en `ImportacionServiceProvider::IMPORTADORES`: un **esquema** (`Domain/Esquemas`, puro: columnas aceptadas, validación y normalización por fila, claves que no se pueden repetir) y un **destino** (`Infrastructure/Destinos`: escribe en el módulo dueño **solo vía su Contract**, idempotente).
- **Pipeline:** subir → leer → validar (`PrepareImportacionAction`: la corrida queda en `importaciones` con cada fila en `importaciones_filas`, que es la vista previa y el informe) → confirmar (`ApplyImportacionAction`).
- **Modo ensayo** (`SimulateImportacionAction`, `importacion:ensayar`): el mismo procesamiento sin escribir nada en la base. Da conteos y % de filas rechazadas por motivo.
- **Ninguna fila se carga a medias** (crit. 2): cada fila se aplica en su transacción; la que el destino rechaza (`FilaRechazadaException`) queda en el informe con su motivo.
- **Idempotente en tres capas:** el mismo archivo para el mismo tipo es la misma corrida (UK `tipo, archivo_sha256`: una aplicada no se vuelve a aplicar; una cortada se retoma); cada fila se aplica una vez (UK `importacion_id, numero_fila` + estado); el id del sistema actual se recuerda en `mapeo_legado` (otro archivo con los mismos ids no duplica).
- **Duplicadas dentro del archivo** (mismo CUIT, misma razón social, mismo id, mismo movimiento): no se carga **ninguna** de las filas del grupo; se informan para que el cliente decida, nunca se fusionan solas (E1-IMP-02 crit. 2). La misma marca en muchas filas no es duplicado.
- **Formatos:** xlsx y csv por streaming (openspout; csv en UTF-8 o Windows-1252, separador `;` `,` o tab); los `.xls` del sistema actual son **HTML** y se leen como tabla (§16.4). El Excel 97-2003 binario se rechaza pidiendo guardarlo como xlsx. El formato se detecta por el contenido, no por la extensión.
- 🔴 **Datos:** los informes y comandos muestran solo conteos, códigos de motivo y números de fila; el detalle de un motivo nunca repite el valor de la celda. El CSV de rechazos (`--informe` / `--salida`) sí lleva las celdas: es el archivo para que el cliente corrija, se deja fuera del repo. `importacion:inspeccionar` no muestra un encabezado que no reconoce (si la hoja no tiene títulos, la primera fila es un dato). Las celdas del CSV se escapan contra CSV injection.

### Importadores disponibles

| Tipo | Historia | Columnas (aceptan variantes sin tildes ni mayúsculas) | Destino (Contract) |
|---|---|---|---|
| `cero4d_marcas_modelos` | E1-IMP-01 | **Marca**, Modelo, IdMarca, IdModelo | `Casos\Contracts\RegistroMarcasModelos` |
| `cero4d_companias` | E1-IMP-02 | **Razón Social**, Cuit, Mail (uno o varios), Teléfono, Dirección, Id | `Casos\Contracts\RegistroCompanias` |
| `cero4d_tramitadores` | E1-IMP-02 | **Compañía** (razón social o CUIT), **Nombre**, **Mail** (uno), Teléfono, Id | `Casos\Contracts\RegistroCompanias` |
| `cero4d_transportes` | E1-IMP-02 | **Razón Social**, Cuit, Mail, Teléfono, Dirección, Propio (Sí/No), Id | `Casos\Contracts\RegistroTransportes` |
| `cero4d_mensajes_tracking` | E1-IMP-02 crit. 3 | **Movimiento**, **Mensaje** | `Avisos\Contracts\RegistroMensajesPreseteados` |
| `cero4d_casos` | E1-IMP-03 | **Alta 04d** (RP), Fecha, Recupero, Tracking, Nº 04D, Siniestro, Marca, Modelo, Submodelo, Dominio, Empresa, Localidad, Datos retiro, Tipo, Motor/Chasis, Comentario, marcas F04D/IPV/Baja definitiva/Alta motor/08 (Sí/No), Recupero robo, Pago diferencia, Caso complicado. **Admite filtro por fecha** | `Casos\Contracts\RegistroCasosMigrados` + `Tramites\Contracts\RegistroTramitesMigrados` |
| `cero4d_stock` | E1-IMP-04 | **Pieza**, Marca, Modelo, Submodelo, Oblea, Ubicación (→ estantería), RP, Tipo Stock, Código interno. **Se elige el depósito** | `Stock\Contracts\RegistroPiezasMigradas` + `Tramites\Contracts\RegistroObleasMigradas` |
| `posiciones_sector` | E1-IMP-05 | **RP**, **Zona**, **Sector**, Dominio, Desde. **Se elige el predio** | `Predio\Contracts\CargaDeUbicaciones` + `Stock\Contracts\RegistroPiezasMigradas::cargarSugeridas` |
| `ventas_sistema_viejo` | E1-IMP-07 | **Pieza**, Marca, Modelo, Submodelo, Oblea, Ubicación, RP, Tipo Stock («Piezas Vendidas» tal como sale) | `Stock\Contracts\VentasDelSistemaViejo` |
| `planilla_buscador` | E2-IMP-01 | **RP**, **Pieza**, Está (Sí/No), Cantidad, Conservación, Observación, Dominio. **Columnas supuestas** (DN-104) | `Stock\Contracts\RevisionDelBuscador` |

**Orden de la carga inicial:** marcas → compañías/tramitadores/transportes → casos → stock → posiciones (si las posiciones entran antes que el stock, el vehículo queda con la sugerida y la real a la vez). Los supuestos de formato están en `docs/dudas.md` DN-61 a DN-73.

### Ventas del sistema viejo (E1-IMP-07)

- Cada fila se identifica por `oblea:{sin ceros}` o `rp:{RP}|{pieza}`, más su orden dentro del listado (cuatro cubiertas del mismo RP son cuatro ventas). Tabla `ventas_sistema_viejo`, UK `(clave, orden)`.
- Cruza con **una sola** pieza disponible → se descuenta. No cruza, cruza con más de una, o la pieza ya no está disponible → queda **pendiente** y se resuelve a mano en la herramienta (eligiendo entre las que coinciden, o descartándola).
- Al cerrar la corrida (`Domain\Ports\CierreDeCorrida`), lo que estaba en el listado anterior y ya no está se toma como «Recuperar Venta»: la pieza vuelve y la venta queda `recuperada`.

### Planilla del buscador (E2-IMP-01, H-SIS-16)

- Cada renglón dice, de un vehículo (RP), si una pieza sigue puesta, cuántas y en qué estado. **Confirma o descarta las sugeridas** de ese vehículo, como una tanda (§10). No da de alta piezas, no toca obleas ni ubicaciones.
- Con cantidad quedan confirmadas esas y descartadas las demás. Lo que una persona ya revisó no se pisa (aviso `ya_revisada`); si la planilla dice más unidades de las cargadas, aviso `piezas_sin_cargar`.
- Rechazos: `caso_inexistente`, `pieza_sin_equivalencia`, `pieza_no_cargada`, `duplicada_rp_y_pieza`. Repetir el archivo o sus renglones no cambia nada.
- **Cuando llegue el archivo real de Aval** (todavía no llegó; el material no describe sus columnas): 1) `importacion:inspeccionar` sobre el archivo y sumar sus encabezados a `PlanillaBuscadorEsquema::columnas()`; 2) si «está / no está» o el estado se escriben de otra forma, sumarlos a `ESTA`, `NO_ESTA` y `CONSERVACION`; 3) si trae una fila por unidad en vez de una por pieza con cantidad, quitar `clavesDuplicado()` y contar renglones; 4) si trae posición (zona/sector) se sigue cargando con `posiciones_sector`; 5) cargar las equivalencias de nombres de pieza que rechace; 6) correr el ensayo y revisar los rechazos con el cliente. Fixtures: siempre inventados.

### API (`importacion.ejecutar`, H-SIS-15)

`GET tipos` · `GET|POST corridas` · `GET corridas/{uuid}` · `GET corridas/{uuid}/filas?estado=` · `POST corridas/{uuid}/aplicar` · `GET corridas/{uuid}/rechazos` (CSV) · `GET ventas-pendientes` · `POST ventas-pendientes/{uuid}/resolver` · `GET|PUT rp` (el día del cambio: desde qué número sigue el RP, `rp_ya_usado`, queda en la actividad). Bajo `/api/v1/importacion/`. El archivo subido se guarda en `archivos` (tipo `planilla`).


### Comandos (para el ensayo y la carga desde consola)

```bash
php artisan importacion:inspeccionar <archivo> [--hoja=]          # formato, columnas y conteos, sin datos
php artisan importacion:ensayar <tipo> <archivo> [--informe=csv]   # dry-run: conteos y % por motivo
php artisan importacion:ejecutar <tipo> <archivo> [--solo-validar] # registra y aplica (idempotente)
php artisan importacion:aplicar <uuid>                             # confirma una corrida validada
php artisan importacion:informe <uuid> [--salida=csv]              # informe + CSV de rechazos
php artisan importacion:corridas                                   # registro de corridas
```
