# Módulo `Predio`

**De qué se ocupa:** Recepción en el predio, ubicación (predio + zona + sector), fotos, apto / no apto y ocupación.

**Sección del documento del sistema (v2.1):** 6.2

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `predio/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `PredioServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Predio/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

- **El tope manda en dos niveles** (§6.2): un sector o una zona llenos no se pueden elegir. `UbicarVehiculoAction` cuenta con candado, así que dos celulares a la vez no pasan el tope. Solo la importación puede excederlo, y avisa.
- **El lugar se libera al compactar, no al marcar**: mientras la ubicación siga vigente, ocupa.
- **Apto o no apto lo dice el sistema** (`VeredictoDeRecepcion`), nunca el receptor: sin identificar, Caso Complicado, 08 y, por último, el trámite. El no apto se recibe y se ubica igual.
- **Reenviar no duplica**: el celular genera el uuid de cada envío (ADR-006). La recepción y el cambio de lugar lo usan como clave.
- **Por identificar**: entra sin RP, avisa a quien puede cargar casos y, cuando administración completa los datos, publica `VehiculoIdentificado` y Stock carga sus piezas.
- **Sin señal**: `GET predio/vehiculos-esperados` da los que todavía no llegaron, con sus piezas, para que el celular los tenga guardados.
- **Lista del día** (`GET predio/recepciones?dia=`): el día es el de Argentina.
- **RP o patente pintada**: `PredioParametro::TiposConPatentePintada`; la regla final es de Aval (DN-20).

- **Las fotos de la recepción son fotos del caso** (`Casos\Contracts\FotosDelCaso`): mismo 3×2, y se pueden sumar después de recibido.

- **Vehículo partido** (E2-STK-06): `ubicaciones_vehiculo` lleva una fila vigente por parte (`estructura_id`, `parte`). Partir cierra la del vehículo entero (`motivo_retiro = particion`) y abre una por parte en el mismo sector; desde ahí el vehículo entero no se ubica (`vehiculo_partido`). Cada parte cuenta como un ocupante del sector. `GET predio/sectores/{sector}/vehiculos` devuelve una entrada por parte, con `parte`.

### Lo que ofrece a otros módulos

`UbicacionDeEstructuras` (partir y ubicar chasis y cabina; lo usa Stock), `UbicacionDeVehiculos` (dónde está cada vehículo; de uno partido da la cabina o, si no hay, el chasis: DN-109), `Ubicaciones` (predios, depósitos y sucursales) y los eventos `VehiculoRecibido`, `VehiculoUbicado` y `VehiculoIdentificado`.

- **Retiro** (E2-STK-05; DN-124): `Contracts\RetiroDeVehiculos` cierra la ubicación vigente del vehículo —o de una parte del partido— con el motivo `retiro` y publica `VehiculoRetirado`. Es lo único que libera el lugar de un vehículo marcado para compactar; lo llama Stock al registrar que se lo llevaron.
