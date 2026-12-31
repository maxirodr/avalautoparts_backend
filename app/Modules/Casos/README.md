# Módulo `Casos`

**De qué se ocupa:** Alta del vehículo, RP, ficha, documentos, traslados, bateas, pagos y gastos del vehículo.

**Sección del documento del sistema (v2.1):** 6.1

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `casos/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `CasosServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Casos/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

- **El RP** (§6.1): correlativo, único de por vida, sin reinicio, y nunca se reutiliza ni si el caso se anula. Sale de la secuencia `rp` dentro de la transacción del alta. La base impide repetirlo, cambiarlo y borrar un caso.
- **Por identificar** (§6.2): el vehículo que llegó sin caso cargado no tiene RP; lo recibe cuando administración completa el alta.
- **04CAM** (§6.1): un solo caso y un solo RP, con dos formularios 04 (chasis y motor).
- **El 08** (§6.1, §6.11): no se desarma ni se compacta, salvo que se decida que vuelve al circuito de baja.
- **Piezas pedidas** (§6.2): se guardan por el uuid del catálogo, porque Casos no puede depender de Tramites.
- **Orden de traslado y carátula del legajo** (§6.1): el servidor entrega los datos y las imprime el navegador.
- **04C y 04CAM** (§6.1, §6.4): el circuito es el del caso. Sus piezas quedan sin documentación por su origen, aunque se pidan como recuperables. El motor del 04CAM entra al stock al cargar el caso, con su propio formulario.
- **Costo en dólares** (§6.1): se convierte con la cotización del Banco Nación del día del pago; si no hay (feriado, fin de semana), la del último día hábil anterior. Sin cotización queda pendiente y `casos:cotizar-pendientes` la busca cada hora. También se puede cargar a mano.
- **Orden de pago** (§6.9): paga varias facturas y varios vehículos; al tramitador le llega un solo aviso por orden.

## Qué ofrece a los demás módulos

| Contract | Para qué |
|---|---|
| `CasoLookup` | Buscar el caso por id, uuid, RP, dominio o chasis |
| `BajaRegistral` | Qué vehículos están dados de baja (la baja registral está cargada): lo usa Stock para la compactación (DN-122) |
| `VehiculosPartidos` | Puerto que implementa Stock: si el vehículo ya está partido, no se le cambia el tipo (DN-121) |
| `TramiteDeLasPiezas` | Puerto que implementa Tramites: si el trámite de las piezas sigue sin finalizar (DN-130) |
| `RegistrarCasoPorIdentificar` | Registrar el vehículo que llegó sin caso cargado. Idempotente por uuid |
| `CasoBloqueos` | Si está complicado, anulado o si se puede desarmar. Lanza si el caso no existe |
| `PiezasPedidasDelCaso` | Qué piezas eligió administración en el alta |
| `DocumentoDelMotor` | El formulario propio del motor de un 04CAM |
| `FotosDelCaso` | Sumar al caso las fotos que saca el receptor |
| `CircuitoDel08` | Cerrar un 08 o devolverlo al circuito de baja (solo Casos08) |
| `DirectorioTramitadores`, `RegistroCompanias`, `RegistroTransportes`, `RegistroMarcasModelos` | Avisos y la migración |
| `RegistroCasosMigrados` | La migración (§10): alta del caso del sistema actual con su RP tal cual, idempotente por RP. No publica `CasoRegistrado` y deja la secuencia del RP por encima |
| `NumeracionDelRp` | El día del cambio: desde qué número sigue el RP. Nunca por debajo de un RP cargado o ya entregado (`rp_ya_usado`) |

## El pase al histórico por compactación (E2-STK-05, DN-130)

`PaseAlHistorico` pasa el caso al histórico cuando tiene cargada la constancia de compactación y no le queda nada abierto: pago, factura del proveedor (si el tipo de caso la lleva) y trámite de las piezas. Se evalúa al subir la constancia y cada vez que se cierra uno de esos pendientes; el 04C sin costo no espera pago ni factura.
