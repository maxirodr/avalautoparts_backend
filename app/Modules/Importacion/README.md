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

Los Contracts de destino de Casos tienen un `TODO` para su línea: mientras no estén implementados, el ensayo funciona y la corrida real responde `destino_no_disponible` sin tocar nada. `RegistroMensajesPreseteados` ya lo implementa Avisos: cada mensaje queda como `PlantillaAviso` (correo al tramitador) y no pisa lo editado por el administrador. Los nombres de columna son los de los listados del sistema actual (`estructura-sistema.md` §2.6); se ajustan los alias cuando lleguen las exportaciones reales. El submodelo no es un maestro (es texto de cada vehículo) y entra con los casos (E1-IMP-03).

### Comandos (hasta que la Línea A habilite permisos y el panel)

```bash
php artisan importacion:inspeccionar <archivo> [--hoja=]          # formato, columnas y conteos, sin datos
php artisan importacion:ensayar <tipo> <archivo> [--informe=csv]   # dry-run: conteos y % por motivo
php artisan importacion:ejecutar <tipo> <archivo> [--solo-validar] # registra y aplica (idempotente)
php artisan importacion:aplicar <uuid>                             # confirma una corrida validada
php artisan importacion:informe <uuid> [--salida=csv]              # informe + CSV de rechazos
php artisan importacion:corridas                                   # registro de corridas
```
