# Módulo `Casos08`

**De qué se ocupa:** El circuito completo del Formulario 08.

**Sección del documento del sistema (v2.1):** 6.11

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `casos08/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `Casos08ServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Casos08/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

- **El expediente se abre con el alta** (`CasoRegistrado`, sync) y es uno por caso. La llegada, la ubicación y las fotos son las de cualquier caso; no carga piezas ni se desarma.
- **Si lleva factura y si eso está determinado son dos datos.** El recupero de robo va siempre por el camino largo; el pago por diferencia, según si el vendedor factura. Sin factura, espera `casos08.espera.dias`; vencida, queda para transferir a nombre de Aval y autofacturar.
- **Cada fecha lleva su comprobante**: lo exigen el request y la base (NOT NULL o CHECK).
- **Trámites impositivos**: el sistema los propone comparando la provincia de la radicación anterior con la nueva. Entrada: cambio, o baja y alta. Salida: cambio o baja. Administración puede corregir el tipo al cargar la gestión.
- **Exención**: solo del ente provincial. Se cuentan cuotas (completa 1, media ½, parcial lo que registre administración) y avisa si suman `casos08.exencion.avisa_hasta_cuotas` o menos. Cada vehículo puede llevar un valor propio.
- **Mantenimiento**: corre mientras está a nombre de Aval y se corta con la transferencia al cliente. Lo cargado antes de vender es de la empresa; después, del cliente.
- **Se cierra** (y el caso pasa al histórico) cuando el título pasó al comprador y no queda trámite ni cuota sin hacer.
- **Vuelve a la baja** solo con `casos08.decidir_desarme`. El sistema no calcula si conviene: guarda la decisión, quién la tomó y cuándo.
- **Avisos** (`casos08:vigilar`, 8 de la mañana): cada situación avisa una vez, a quien tenga `casos08.gestionar`. Un plazo sin cargar no avisa.

Las colas de trabajo están en `Domain/Enums/Pendiente`; la lista muestra primero las que falta transferir a nombre de Aval. El caso se toca solo por `Casos\Contracts\CircuitoDel08`.

La factura de salida, la venta con su comprobante y el pase a la cuenta corriente del cliente son de la Entrega 3.
