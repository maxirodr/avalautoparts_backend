# Seguridad — Aval Autopartes, Etapa 1

- **Estado:** propuesto (Sprint 0, 18-dic-2026). Lo aprueba Juani junto con la arquitectura.
- **Rol que lo firma:** Seguridad. Revisión por entrega con el checklist del §13.
- **Fuentes:** documento del sistema v2.1 (`C:\NexoSmart\Projects\avalautoparts\docs\sdr\sdr-final.md` §4, §5, §6.7, §9), prompt de desarrollo (`C:\NexoSmart\Projects\avalautoparts\docs\handoff\2026-12-18-prompt-desarrollo-etapa-1.md` §3 "Seguridad por defecto", §5 "Datos y privacidad").
- **Tests:** cada control de este documento tiene su test en `docs/qa/plan-de-pruebas.md` (§2.2 y §2.3) y su fila en `docs/qa/matriz-trazabilidad.md`.

> Qué se protege, en una línea: **datos de personas y fiscales** (CUIT, DNI, domicilios de clientes y titulares), **documentos del trámite** ante el ente, **obleas** (documentos de número único), **la plata** (cobros, cuenta corriente, caja) y **los certificados de ARCA**. Un error acá no es un bug: es un problema legal para Aval.

---

## 1. Autenticación

- **Sanctum en modo SPA con cookie** (`HttpOnly`, `Secure` en staging y producción, `SameSite=Lax`), protección CSRF con `/sanctum/csrf-cookie`. **Sin tokens en `localStorage`.** `SANCTUM_STATEFUL_DOMAINS` y `SESSION_DOMAIN` limitados al dominio del front.
- **Usuario y contraseña** (C.0: además la sucursal en la que trabaja, que se cambia sin volver a entrar; cambiar de sucursal **no** amplía permisos: el alcance sale de la matriz).
- **Contraseñas** con el hasher por defecto de Laravel (bcrypt/argon2id), largo mínimo 10, chequeo contra contraseñas filtradas (`Password::uncompromised()`) si el servicio externo se aprueba; si no, solo largo y lista local.
- **Regeneración de sesión** al entrar y al cambiar de rol o permisos propios; invalidación de **todas** las sesiones de un usuario cuando se lo desactiva o se le cambia la contraseña.
- **Recuperación solo por correo** (§4, C.0): token de un solo uso, vencimiento corto (60 min), respuesta **idéntica** exista o no el correo (no se enumeran usuarios), throttle por correo e IP, el mail sale **por cola** desde noreply. Al usarse, se cierran las otras sesiones y queda en el registro de actividad.
- **Celular del predio "recordado por turno"** (C.0): la sesión del celular dura **hasta el fin de la franja del perfil**, no indefinida. Sin franja definida, un máximo configurable (propuesta: 12 h). No hay "recordarme" permanente.
- **Bloqueo por intentos:** tras N fallos (propuesta 5) en una ventana, se frena ese usuario + IP por minutos crecientes; queda en el registro. Configurable.
- **Horario de acceso por perfil** (§5.2):
  - Se evalúa **en el login y en cada request** (un middleware), no solo al entrar: una sesión abierta a las 17:25 no sigue viva a las 23:00.
  - La franja se calcula en hora de Argentina (`America/Argentina/Buenos_Aires`), en el servidor. Nunca con la hora que manda el navegador.
  - Con varios roles, rige la franja más amplia de sus perfiles (los permisos se suman); un ajuste personal puede restringirla.
  - **Fuera de franja: no deja entrar** (se le dice que está fuera de su horario solo si el usuario y la contraseña eran correctos; con la contraseña mal, la respuesta genérica de siempre) **y avisa el intento** a quienes se eligió en el panel, dentro del sistema (y por correo si esa persona lo tiene activado). **Solo se avisa cuando se rompe la restricción**; el resto queda en el registro de actividad.
  - Los avisos de intento fuera de horario se **agrupan** (uno por persona por día; todos los intentos quedan en el registro), para no inundar a nadie.

## 2. Autorización: la matriz editable

- 🔴 **Nada de roles escritos en el código.** Cada endpoint declara **un permiso** (`casos.crear`, `obleas.asignar`, `precios.ver`…) y la Policy/Gate lo resuelve contra la **matriz editable** (§5.2): roles de la persona (se suman) + ajustes personales (sumar o quitar).
- **Default deny:** una ruta sin permiso declarado no se puede publicar (test de cobertura de autorización, plan de pruebas §2.2).
- **Cache de permisos** en Redis por usuario, **invalidado en el mismo commit de la transacción** que cambia la matriz, un rol o un ajuste personal. Test: destildar y la siguiente request ya da 403.
- **Permisos protegidos** ("Caso Complicado" y los que el cliente marque): no se borran por error, se transfieren desde el panel, y cada transferencia queda en el registro.
- **Administración delegada por área:** un administrador de área solo administra usuarios y permisos **de su área**, y **no puede darse a sí mismo ni a otros permisos que él no tiene** (sin escalada). Sin escalada quiere decir, como en ADR-004 §5: solo con permisos de áreas que administra, nunca protegidos ni los del administrador general, nunca sobre sí mismo, sobre un rol que tiene, un rol fijo u otro administrador. En el panel de permisos ve y cambia solo las columnas y filas de sus áreas. El administrador general no se puede quitar el último permiso de administración (no se deja el sistema sin dueño).
- **Solo lectura:** ve todo y no modifica ningún dato del negocio (test sobre todas las rutas de escritura). Lo de solo mirar en Identidad y la configuración (usuarios, roles, la grilla, horarios, áreas, parámetros, palabras de los estados, pedidos de autorización) lo abre el permiso de lectura `identidad.consultar`, separado de los de escritura; cada permiso de lectura nuevo le llega solo al crearse. Quedan afuera **las cosas propias de la persona**, que son de todos (documento del sistema, C.0 *Entrar*, *Avisos del sistema* y *Mi cuenta*, "Quién la usa: todos", `sdr-final.md:621`, `:633` y `:637`): entrar y salir, recuperar y cambiar su contraseña, cerrar sus otras sesiones, cambiar de sucursal entre las suyas, marcar leídos sus avisos y elegir si le llegan por correo.
- **Ver precios es un permiso:** se filtra **en el API Resource**, no en el front. Quien no lo tiene no recibe la clave en el JSON.
- **Autorizaciones de un superior** (señar sin trámite finalizado, compactar con lo señado, ajustes de stock, pasar el límite de "cliente esperando"): quien pide no puede autorizarse a sí mismo; la autorización queda con quién, cuándo y motivo.

### 2.1 Sin permiso y frenado por una regla no son lo mismo

- **Sin sesión → 401. Sin el permiso → 403.** El permiso se controla **antes** que la regla: quien no lo tiene nunca recibe el 422, que le contaría algo del dato.
- **Con el permiso, pero lo frena una regla → 422**, con el código en `errors.regla` y un mensaje que diga qué hacer. No cambia nada.

| Código | Cuándo |
|---|---|
| `credenciales_invalidas` | Entrar con un usuario que no existe, la contraseña mal o una persona desactivada: la respuesta es idéntica en los tres casos |
| `sucursal_no_permitida` | Entrar o cambiarse a una sucursal que la persona no tiene asignada |
| `enlace_invalido` | El enlace de la contraseña ya se usó o venció |
| `sin_administrador_general` | El cambio dejaría el sistema sin ningún administrador general activo (baja, roles, ajuste personal o matriz) |
| `rol_solo_lectura` | Darle a un rol de solo lectura un permiso que modifica |
| `rol_fijo` | Borrar, renombrar o desactivar un rol fijo |
| `autorizacion_obligatoria` | Apagar la autorización de una acción que siempre la pide (anular un caso) |
| `sector_lleno` | Recibir o mover un vehículo a un sector que llegó a su tope (DN-39) |
| `zona_llena` | Recibir o mover un vehículo a un sector de una zona que llegó a su tope (DN-39) |
| `sector_no_disponible` | Recibir o mover un vehículo a un sector que no existe o está desactivado |
| `vehiculo_ya_recibido` | Recibir otra vez, con otra clave, un vehículo que ya está en el predio: no duplica ni lo mueve (DN-40) |
| `pieza_ya_revisada` | Confirmar o descartar una pieza sugerida que otra persona ya revisó: no se pisa (DN-43) |
| `tope_de_fotos` | Sumarle una foto a una pieza que ya tiene las tres (DN-44) |
| `rp_ya_usado` | El día del cambio, seguir el RP desde un número menor o igual al mayor RP cargado, o menor al que ya iba a salir: ningún RP se renumera ni se reutiliza (DN-62) |
| `ubicacion_requerida` | Subir la planilla de posiciones sin elegir el predio, o la del stock sin elegir el depósito (DN-63) |
| `columnas_faltantes`, `formato_no_soportado`, `archivo_ilegible`, `hoja_inexistente` | La planilla subida no tiene las columnas obligatorias o no se puede leer: no se registra nada |
| `estado_no_admite` | Confirmar una importación que no está validada (ya cancelada) |
| `venta_ya_resuelta` | Resolver una venta del sistema viejo que ya no está pendiente (DN-61) |
| `pieza_no_corresponde` | Resolver una venta del sistema viejo con una pieza que no es de las que coinciden, o ya no está disponible (DN-61) |

## 3. Alcance de los datos (IDOR)

Tener el permiso no alcanza: **cada consulta se filtra por el alcance del usuario** en la capa de Application (query scope), y cada acceso por id verifica que el recurso esté dentro de ese alcance.

| Alcance | Regla (fuente) | Ejemplo de test |
|---|---|---|
| Sucursal | Facturación factura lo de su sucursal y **consulta** las otras (§5.1) | Cajero de la sucursal 1 lee una operación de la 2 → 200; intenta facturarla → 404 |
| Área | Compras lo ve solo Compras; Ventas y Logística comparten (§5.2) | Vendedor pide una factura de proveedor por id → 404 |
| Equipo / propio | El supervisor ve "las operaciones que ejecutan ellos" (§5.2, configurable) | Supervisor de un área pide una orden de otro equipo → 404 si el alcance es "su equipo" |
| Administración por área | El administrador de área administra su área | Admin de área edita un usuario de otra área → 404 |

- **Fuera de alcance → 404**, no 403: no se confirma que el recurso existe. Dentro de alcance pero sin la acción → 403.
- **Ids:** se usan ids internos, pero **ningún endpoint confía en el id** sin pasar por el scope. Para recursos sensibles expuestos en URLs firmadas (archivos), se usa un identificador no adivinable (ULID/UUID).
- Tests de IDOR **por cada recurso con alcance**, en la suite de feature, y en las historias por rol con el usuario `otra-sucursal@e2e.test`.

## 4. OWASP Top 10 (2021) aplicado a este sistema

| # | Riesgo | Dónde aparece acá | Control |
|---|---|---|---|
| A01 | Control de acceso roto | Matriz editable, alcance por sucursal/área, archivos del trámite, autorizaciones de superior | §2, §3, §7; test de cobertura de rutas; IDOR por recurso |
| A02 | Fallas criptográficas | Credencial de Cuonti, contraseñas, cookies | §9; HTTPS forzado + HSTS en producción; la key de Cuonti solo en el `.env` del backend |
| A03 | Inyección | Filtros componibles de la consulta del mostrador, importación de Excel/PDF, export a Excel | Query builder con bindings, **lista blanca** de campos de filtro y orden; **CSV/Excel injection**: escapar celdas que empiezan con `= + - @` en toda exportación (registro de actividad, libros, panel) |
| A04 | Diseño inseguro | Doble facturación, reasignación de oblea, ventas que se pierden con ARCA caída | Invariantes I-2 e I-8 en el dominio; idempotencia con clave de operación; bandeja de pendientes |
| A05 | Configuración insegura | `APP_DEBUG`, cabeceras, switch e2e, adapter falso de ARCA | `APP_DEBUG=false` fuera de local; §5; el adapter falso y los comandos `e2e:*` **no se registran** fuera de `e2e.*`/`testing` (test de arquitectura) |
| A06 | Componentes vulnerables | Dependencias de Composer y npm | `composer audit` y `npm audit --omit=dev` en CI (falla en alta/crítica); revisión antes de cada entrega |
| A07 | Autenticación | Login, recuperación, celular recordado, franja horaria | §1 |
| A08 | Integridad de software y datos | Importación de planillas del ente, carga inicial, offline del celular | Validación de tipo real del archivo; la importación corre en cola, transaccional, con reporte de lo rechazado; **la cola offline del celular reenvía con la misma clave de idempotencia** (no duplica) |
| A09 | Registro y monitoreo | Registro de actividad, `/errors` | §10 y §11 |
| A10 | SSRF | La cotización del dólar "de una fuente en línea" (§6.1), ARCA | URLs de fuentes externas **fijas en configuración**, nunca provistas por el usuario; timeout corto; sin redirecciones a hosts no listados |

## 5. Cabeceras y respuestas

- Sin `X-Powered-By` ni `Server` con versión (se sacan en PHP `expose_php=Off` y en nginx `server_tokens off`); la API no expone framework, versión ni nombre de la app.
- `GET /` devuelve `{"status":"ok"}`.
- **API:** `Content-Type: application/json`, `X-Content-Type-Options: nosniff`, `Cache-Control: no-store` en respuestas con datos.
- **Front (nginx):** `Content-Security-Policy` estricta (`default-src 'self'`; `img-src 'self' blob: data:` para fotos y cámara; `connect-src 'self'`; sin `unsafe-eval`), `Strict-Transport-Security` (producción), `X-Frame-Options: DENY` / `frame-ancestors 'none'`, `Referrer-Policy: same-origin`, `Permissions-Policy: camera=(self), microphone=(self), geolocation=()` (la cámara lee obleas y el micrófono dicta piezas, §4).
- Errores: mensaje útil en `message`, **nunca** trazas, SQL ni rutas del servidor en la respuesta.

## 6. Rate limiting (Redis)

| Endpoint | Límite propuesto |
|---|---|
| Login | 5/min por usuario + IP, 20/min por IP |
| Recuperación de contraseña | 3/hora por correo, 10/hora por IP |
| `/errors` (con token) | 60/min |
| API autenticada general | 120/min por usuario |
| Consulta del mostrador | 60/min por usuario (no frena el uso real, sí un scraping) |
| Subida de archivos e importaciones | 20/min por usuario |
| Exportaciones (registro de actividad, libros, panel) | 10/min por usuario |

Los valores son configuración. Superar el límite responde `429` y queda en el log (sin el cuerpo de la request).

## 7. Archivos privados

- **Nada se sirve público**: fotos de vehículos y piezas, documentos del caso (título, formularios, certificado de baja, planilla del ente, factura del proveedor, constancia del ingeniero), comprobantes y conformidades firmadas viven en un **disco privado** (`storage/app/private` o un bucket sin acceso público).
- Se entregan **por endpoint autorizado** (permiso + alcance del caso) o por **URL firmada de vida corta** (5 min) generada por ese endpoint, nunca por la ruta del archivo.
- **Subida:** validación del tipo **real** (MIME por contenido, no por extensión), tamaño máximo, re-encodeo de imágenes (lo hace igual el recorte 3×2 y la reducción de peso, §6.1) que **borra metadatos EXIF** (incluida la ubicación del celular); PDFs sin ejecutar nada; nombres de archivo generados por el sistema.
- Ver `docs/qa/plan-de-pruebas.md`: test de IDOR sobre archivos (pedir el documento de un caso fuera de alcance → 404).

## 8. Secretos fuera del repo

- `.env`, `.env.e2e.*`, `.claude/bug-report.json`, `e2e/.auth/`, certificados y claves **gitignored** desde el primer commit. Se versionan solo los `.example` sin valores.
- `ERRORS_TOKEN`, la clave de Resend, la contraseña de la base y la de Redis: en el `.env` del servidor (y en los secretos de la CI cuando haga falta), nunca en el código ni en los logs.
- Escaneo de secretos en la CI (p. ej. gitleaks) sobre cada PR.
- Rotación: si un secreto se expuso (commit, log, captura), se rota **ese día** y se registra en la bitácora.

## 9. Facturación electrónica: credencial de Cuonti y certificados (ADR-005)

- **Aval no guarda certificados de ARCA**: emite por la API `/pub/v1` de Cuonti. Cada razón social es una **cuenta** de Cuonti, con su CUIT, su certificado y sus puntos de venta, administrados del lado de Cuonti. En la base de Aval: solo el `cta_…` de cada razón social y los avisos de vencimiento que llegan por webhook.
- La **API key** (`ck_sandbox_…` / `ck_live_…`) y el **secreto del webhook** (`whsec_…`) viven solo en el `.env` del backend: nunca en el front, en el repo, en fixtures ni en logs. El navegador nunca habla con Cuonti.
- El `Cuonti-Cuenta` de cada emisión sale de la razón social de la operación en el backend, nunca de un parámetro del navegador sin verificar.
- El webhook de Cuonti verifica la firma sobre el cuerpo crudo (±300 s, comparación en tiempo constante), deduplica por `entrega_id` y procesa en cola; firma inválida → 401.
- **Sandbox y live separados**: staging solo tiene la credencial sandbox (homologación, sin valor fiscal); la live, solo producción.
- En e2e y en tests: emisor falso (`FakeEmisorComprobantes`), que **no puede activarse en producción**; la sandbox real solo en la corrida de la Entrega 3, de a un runner.

## 10. Logs sin datos sensibles

- 🔴 **Ningún log, error, issue, commit ni servicio externo lleva CUIT, DNI, domicilios, patentes/dominios, números de motor o chasis, ni números de oblea reales**, ni contraseñas, tokens o cookies.
- Un **procesador de Monolog** enmascara por patrón antes de escribir (CUIT `\d{2}-?\d{8}-?\d`, DNI, dominios de formato viejo y Mercosur, obleas `[A-Z]{2}\d{8}`, números de 8 y 10 dígitos en campos conocidos) y por nombre de clave (`password`, `token`, `cuit`, `dni`, `dominio`, `motor`, `chasis`, `oblea`). Test unitario del procesador con los formatos ficticios.
- En los logs se identifica por **id interno** (caso 123, pieza 456), no por dominio ni RP+dominio.
- Las excepciones se registran con su mensaje útil (nunca un `catch` genérico que lo trague), pero **sin el payload de la request**.
- `/errors` (infra `/bug-report`) aplica el mismo enmascarado antes de exponer nada.

## 11. Registro de actividad

- Quién, qué, cuándo, **desde dónde** (IP y dispositivo) — incluidos **los ingresos**, los fallidos y los **fuera de horario** (§5.2). Consultable, **exportable** y filtrable por usuario.
- Se escribe en la misma transacción que la operación (si la operación no se confirma, no queda un registro falso) y es **solo de agregar**: no hay endpoint que edite ni borre registros; el usuario de la app en la base no necesita `UPDATE/DELETE` sobre esa tabla (propuesta para el DBA).
- **Cambios de permisos, roles, ajustes personales, franjas y permisos protegidos** siempre quedan, con el antes y el después.
- **Excepciones** (autorizaciones de superior, anulaciones, compactación con motivo, rechazos) siempre dejan huella con su motivo.
- Exportarlo es un permiso; la exportación escapa celdas (CSV injection, §4 A03).
- El registro **sí** contiene datos del negocio (es su función), así que se protege como dato sensible: solo con permiso y por alcance.

## 12. Datos y privacidad (§5 del prompt)

- Seeders y fixtures con datos ficticios que se vean ficticios (`docs/qa/plan-de-pruebas.md` §5.1). Los archivos reales del cliente **no se commitean**; la importación se prueba con copias locales fuera del repo.
- Las capturas de las corridas y de QC salen de datos ficticios; nunca de staging con datos reales.
- Backups cifrados, con acceso restringido (DevOps, `docs/deploy.md`). Los datos son de Aval: exportables a su pedido.

---

## 13. Checklist de revisión de seguridad por entrega

Se completa en `docs/qc/entrega-N.md` (sección Seguridad) o en un `docs/seguridad/revision-entrega-N.md`, con evidencia por punto.

- [ ] `/security-review` corrido sobre el diff de la entrega; hallazgos resueltos o justificados.
- [ ] Test de cobertura de autorización en verde: **ninguna ruta nueva sin permiso**.
- [ ] Permitido / denegado / IDOR en verde para **cada endpoint nuevo**; los 12 usuarios corridos en cada módulo de la entrega (`docs/qa/plan-de-pruebas.md` §4.11).
- [ ] Solo lectura: ninguna ruta de escritura nueva le da 2xx, salvo las de sus cosas propias (§2).
- [ ] Ver precios: ningún payload nuevo filtra precios sin el permiso.
- [ ] Archivos nuevos: privados, por endpoint autorizado, tipo real validado, EXIF borrado.
- [ ] Idempotencia en toda operación nueva que no se puede duplicar (RP, oblea, aviso, pago, comprobante, reenvío del celular).
- [ ] Cabeceras verificadas con curl contra staging (sin `X-Powered-By`, sin versión en `Server`, CSP, HSTS en producción).
- [ ] Rate limiting de los endpoints nuevos expuestos.
- [ ] `composer audit` y `npm audit --omit=dev` sin altas ni críticas.
- [ ] Escaneo de secretos limpio; `.env*`, certificados y `bug-report.json` fuera del repo.
- [ ] Logs de una corrida e2e revisados: **cero** CUIT, DNI, dominios, obleas o contraseñas (búsqueda por patrón sobre `storage/e2e/*/logs`).
- [ ] Registro de actividad: las acciones nuevas y sus excepciones quedan registradas con quién, cuándo y desde dónde.
- [ ] Horario de acceso: un usuario fuera de franja no entra ni sigue con su sesión, y el aviso llega solo a los elegidos.
- [ ] (Entrega 3) Key y secreto de webhook de Cuonti solo en el backend; sandbox separada de live; firma de webhook verificada; el emisor falso no se activa en producción.
- [ ] (Entrega 3) Exportaciones (libros, panel, registro) con escape de celdas.
