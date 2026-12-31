# Módulo `Stock`

**De qué se ocupa:** Piezas con y sin documentación, depósitos y estanterías, remitos internos, faltantes, compactación y el vehículo partido.

**Sección del documento del sistema (v2.1):** 6.4

Arquitectura: `docs/arquitectura.md` §4, ADR-002 (límites del módulo) y ADR-003 (capas). Nombres: ADR-001.

## Estructura

| Carpeta | Qué va | Visibilidad |
|---|---|---|
| `Contracts/` | Interfaces chicas (una por capacidad) + DTOs de lectura `readonly`. Nunca modelos Eloquent. | **pública** |
| `Events/` | Eventos de dominio que publica el módulo. | **pública** |
| `Http/` | Controllers delgados, FormRequests, API Resources. Rutas en `Http/routes.php`: se montan solas bajo `/api/v1` con el grupo `api`; usar prefijo `stock/...`. | privada |
| `Application/` | Actions (un caso de uso por clase, `execute(DTO, Actor)`), DTOs, Queries (query objects). | privada |
| `Domain/` | Models, Enums, Value Objects, States, Strategies, Rules puras, excepciones, puertos. Sin `Illuminate\Http` ni facades. | privada |
| `Infrastructure/` | Implementaciones de Contracts y puertos, adapters externos, Repositories (solo si hacen falta), Listeners. | privada |
| `Database/` | `Migrations/` (se cargan solas), `Seeders/`, `Factories/` del módulo. Solo datos ficticios. | privada |
| `Providers/` | `StockServiceProvider`: se descubre solo; bindings, listeners y scheduler del módulo. | privada |

Dependencias solo hacia adentro: `Http → Application → Domain`; `Infrastructure` implementa puertos de `Domain` / `Contracts`. Otro módulo solo importa `Contracts` y `Events` de este, nunca sus tablas. Lo verifican `tests/Architecture/*`.

Tests del módulo: `tests/Modules/Stock/{Unit,Feature}`, con nombres que digan la regla.

## Reglas del módulo

- **Una pieza sin documentación se identifica por el RP de su vehículo** (invariante 3), que se copia al darla de alta. La historia (`piezas_historial`) solo admite altas.
- **Las piezas nacen al recibir el vehículo** (§6.2): las que eligió administración entran como sugeridas; las que el receptor vio, confirmadas; las que faltan o llegaron rotas, descartadas con su motivo. Un 08 no carga nada.
- **Confirmar por tandas** (§10): solo cambia las sugeridas. Lo que otra persona ya revisó no se pisa.
- **Estanterías**: nombre único por depósito, capacidad opcional que informa y no limita.

### Lo que usa Órdenes (§6.5, DN-82 y DN-86)

Órdenes depende de Stock, nunca al revés. Cuatro contratos, implementados en `Infrastructure/Contracts`:

- `PiezasParaDesarmar`: lo que Órdenes necesita leer de una pieza para pedirla (situación, confirmación, documentación, RP).
- `DesarmeDePiezas::desarmada(pieza, orden)`: la pieza salió del vehículo al quedar lista la orden.
- `AjusteDeStockPorRechazo::aplicar(...)`: da de baja la pieza que el desarmador encontró rota o que no estaba, ya aprobado el ajuste; deja en la historia el motivo, la orden y la autorización. Repetirlo para la misma orden no hace nada.
- `ConfirmacionDePiezas::confirmarAlVerla(pieza)`: el buscador confirma una sugerida desde la consulta; solo cambia las sugeridas.

### La consulta del mostrador (ADR-008)

`mostrador_piezas` es una copia para mostrar; ninguna regla se decide con ella. `ProyectarPiezaEnMostrador` rehace la fila entera desde la fuente, así que repetirla no cambia nada. Se dispara por eventos, después del commit y en la cola `proyecciones` (`ActualizarMostrador`). **Quien cambie algo que el mostrador muestra tiene que publicar un evento y sumarlo ahí.**

- `php artisan mostrador:reconstruir`: rehace todo (después de importar).
- `php artisan mostrador:verificar`: cada noche; si corrige algo lo deja en el log, porque falta un evento.
- `php scripts/medir-mostrador.php`: carga 175.000 piezas inventadas y mide; local y fuera de la suite. El 21-dic-2026, con 440 búsquedas de a una y sin concurrencia: p95 541 ms; la peor, solo por año (564 ms, recorre toda la tabla). Falta medir en staging.

La oblea la dice Tramites (`Contracts\ObleasDePiezas`). La foto es la propia de la pieza (`fotos_pieza`, hasta tres) o, si no tiene, la primera de su vehículo.
