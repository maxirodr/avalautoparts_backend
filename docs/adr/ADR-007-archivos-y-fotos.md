# ADR-007 — Archivos y fotos

- **Estado:** propuesto (Sprint 0, 18-dic-2026) — pendiente de aprobación de Juani.
- **Rol que lo firma:** CTO / Arquitecto (revisa Seguridad).
- **Fuentes:** documento del sistema v2.1 §6.1 (fotos del vehículo sin tope, **relación 3×2** recortando o **centrando sobre fondo blanco**, peso reducido automáticamente, "lo que importa es la proporción, no el tamaño": ejemplos de 1.149 a 1.570 px de ancho), §6.3 (planillas del ente, formularios escaneados, constancia del ingeniero), §6.4 (hasta tres fotos por pieza, descargar o compartir la foto), §6.8 (firma en pantalla o adjunto), §6.11 (cada fecha con su comprobante adjunto); prompt §3 ("las fotos de piezas y documentos del trámite no se sirven públicas: van por endpoint autorizado"); ADR-006 (fotos cargadas sin señal).

## Contexto

El sistema guarda muchos archivos de naturaleza distinta: fotos de vehículos y piezas (las ve todo el mostrador), documentos del caso con datos personales y fiscales (título, formulario firmado, factura del proveedor), planillas del ente, extractos bancarios, firmas de conformidad. **Ninguno es público**: una URL filtrada de un título de propiedad es un incidente de datos personales.

Volumen estimado (100–150 vehículos nuevos por mes):
- Vehículo: ~6 fotos × ~300 KB ≈ 2 MB por vehículo → ~0,3 GB/mes.
- Piezas: ~50 piezas × 1–2 fotos × ~250 KB ≈ 20 MB por vehículo → ~2–3 GB/mes en régimen.
- Documentos: ~5 PDF/imagen por vehículo × ~500 KB → ~0,4 GB/mes.
- **Orden de magnitud: 30–40 GB por año**, más thumbnails (~5 %).

El celular del predio saca fotos de 3–12 MB (y en iPhone, a veces HEIC), con señal despareja (ADR-006).

## Decisión

### 1. Un componente `Archivos` en el shared kernel

- Tabla `archivos`: `uuid` (generado en el cliente si viene del celular), `disco`, `ruta`, `mime`, `bytes`, `ancho`, `alto`, `sha256`, `tipo` (`foto_vehiculo`, `foto_pieza`, `foto_recepcion`, `documento_caso`, `planilla_ente`, `constancia`, `firma`, `extracto`, `comprobante_adjunto`…), `propietario_modulo`, `propietario_tipo`, `propietario_uuid`, `subido_por`, `thumbnail_ruta`.
- Cada módulo **es dueño de sus asociaciones** (`fotos_pieza(pieza_id, archivo_id, orden)`, `documentos_caso(caso_id, archivo_id, tipo_documento)`) y de sus reglas: **hasta 3 fotos por pieza** es una regla de Stock; "qué documentos faltan" es de Casos.
- **Autorización delegada al dueño**: cada módulo registra un `AutorizadorArchivos` para sus tipos (`Stock` decide quién ve una foto de pieza; `Casos` quién ve el título). El componente no decide nada por sí mismo.

### 2. Nunca públicos: endpoint autorizado

- Almacenamiento en un disco **privado** (`storage/app/privado`, fuera de `public/`), **nunca** `storage:link` para estos archivos.
- Se sirven por `GET /api/v1/archivos/{uuid}` y `GET /api/v1/archivos/{uuid}/thumb`: sesión Sanctum + autorizador del dueño → *stream* del archivo. Objeto fuera de alcance → 403 (mismo criterio IDOR que ADR-004).
- Funciona directo en `<img src>` porque la SPA y la API comparten dominio registrable (requisito de Sanctum SPA): la cookie viaja sola, no hace falta token en la URL.
- Cabeceras: `Cache-Control: private, max-age=3600` (el navegador cachea, ningún proxy intermedio), `ETag` por `sha256`, `X-Content-Type-Options: nosniff`, y `Content-Disposition: attachment` para todo lo que no sea imagen.
- **Descargar o compartir** la foto con el cliente (§6.4): la SPA baja el archivo autorizado y usa la **Web Share API** con el archivo (`navigator.share({ files })`) o la descarga. No se genera ninguna URL pública.
- **URLs firmadas de corta vida** (5 minutos, `URL::temporarySignedRoute`) solo para lo que no puede mandar la cookie: abrir un PDF en pestaña nueva para imprimir y, si algún día se pasa a almacenamiento S3, la redirección al objeto después de autorizar.

### 3. Dónde se guarda: disco local del servidor, detrás de la abstracción de Laravel

- **Decisión: disco local privado del servidor de producción**, con el `Filesystem` de Laravel. 30–40 GB por año entran holgados en un disco de servidor; no suma un servicio pago ni una credencial más.
- El código solo conoce el puerto `AlmacenArchivos` (y el disco por nombre de configuración): pasar a un almacenamiento S3-compatible es **cambiar la configuración y correr una migración de archivos**, no tocar código.
- **Backups**: los archivos entran en el backup diario fuera del servidor (lo define DevOps en `docs/deploy.md`); sin eso, esta decisión no vale. Se monitorea el uso de disco con aviso al 75 %.
- 🟡 **Requiere OK de Juani** solo si se elige pasar a almacenamiento externo S3-compatible (servicio pago): la recomendación es **no** hacerlo en la Etapa 1 y revisarlo al año con el volumen real.

### 4. Procesamiento: el celular recorta y comprime, el servidor normaliza y verifica

**En el cliente** (antes de subir o de guardar en el outbox, ADR-006):
- Decodifica la foto (incluido HEIC en Safari, que lo decodifica nativo), corrige la orientación EXIF.
- **Fotos de vehículo** (§6.1): pantalla de encuadre a la vista con el marco 3×2; si el operario no recorta, **se centra sobre fondo blanco** completando el lado que falte (a los costados si es vertical, arriba y abajo si es más apaisada). Lado largo máximo **1.600 px** (dentro del rango que el ente ya acepta).
- **Fotos de pieza y recepción**: sin forzar proporción; lado largo máximo 1.600 px.
- Re-codifica a **JPEG calidad 0,82** con `canvas` → típicamente 200–400 KB. Esto es lo que hace viable trabajar sin señal y no saturar el sistema.

**En el servidor** (el servidor es la autoridad; el cliente puede fallar o ser otro):
- Valida por **contenido** (`finfo`), no por extensión: `image/jpeg`, `image/png`, `image/webp`, `image/heic`, `image/heif`, `application/pdf`. 🔴 No se usa la regla `image` de Laravel para fotos: rechaza HEIC.
- **Re-codifica toda imagen** con `intervention/image` v3 (driver Imagick): **borra todos los metadatos EXIF** (incluida la ubicación GPS del celular), fija la orientación, limita a 1.600 px y JPEG 82.
- Para fotos de vehículo **verifica la proporción 3×2** (tolerancia 1 %) y, si no la cumple, aplica el mismo relleno blanco centrado. El resultado es siempre válido para el ente, venga de donde venga.
- **HEIC** que llega sin convertir (por ejemplo, subido desde una computadora): se convierte con Imagick + libheif. Nunca se le pide a la persona que convierta la foto: un servidor sin Imagick o sin HEIC está mal instalado y la subida falla como error nuestro, con su registro (21-dic-2026). El CI instala Imagick con libheif y corta si falta HEIC; en una máquina de desarrollo sin la extensión, los tests que la necesitan se saltean con el motivo.
- **La foto original se conserva** para poder volver a encuadrarla, y se **purga a los `fotos.original_dias` días** (parámetro, inicial 30): después queda solo la versión 3×2 (modelo de datos, `archivo_original_id`).
- **Thumbnail** de 400 px (lado largo) en la cola `archivos`, después del commit. Hasta que existe, el endpoint `thumb` sirve el original.
- **Duplicados**: misma `sha256` sobre el mismo propietario → se devuelve el existente (idempotencia natural).

### 5. Límites

| Tipo | Formatos | Tamaño máximo al subir |
|---|---|---|
| Fotos (vehículo, pieza, recepción) | JPEG, PNG, WebP, HEIC/HEIF | 15 MB (llega ya comprimida; el límite cubre el caso sin procesar) |
| Documentos del caso, planillas, constancias, comprobantes adjuntos | PDF, JPEG, PNG | 20 MB |
| Extractos bancarios | PDF, CSV, XLS/XLSX | 10 MB |
| Firma en pantalla | PNG (trazo) | 1 MB |

`upload_max_filesize`, `post_max_size` y el límite del proxy se alinean con estos valores (DevOps). Los archivos de importación (Excel, PDF del ente) siguen ADR-009.

### 6. Firma de conformidad

El trazo se captura como PNG en el cliente y se guarda como `archivo` tipo `firma`, asociado al remito de entrega con fecha y usuario que la tomó (§6.8). El adjunto en papel (foto o escaneo) usa el mismo camino. Qué valor documental tiene lo define el contador de Aval, no el sistema.

### 7. Borrado

Los archivos **no se borran** por defecto: son respaldo ante inspecciones (§6.9, "todo lo que el sistema registra queda archivado y consultable"). Reemplazar un archivo (la planilla antes del reenvío, §6.3) crea uno nuevo y marca el anterior como reemplazado, con su historia.

## Alternativas descartadas

- **Carpeta pública con nombres difíciles de adivinar.** Sigue siendo pública: una URL reenviada por WhatsApp abre un título de propiedad.
- **Procesar todo en el servidor.** Obliga a subir 5–12 MB por foto con la señal del predio; y no permite guardar sin señal sin llenar el celular.
- **Procesar todo en el cliente, sin verificar.** El servidor quedaría a merced de lo que mande cualquier cliente (EXIF con GPS, proporción incorrecta, archivos que no son imágenes).
- **Almacenamiento S3 desde el día uno.** Un servicio pago y una credencial más para 30–40 GB/año; la abstracción deja la puerta abierta.
- **WebP como formato de salida.** El ente y los clientes del mostrador reciben JPEG sin sorpresas; la ganancia de peso no compensa.

## Consecuencias

- Ningún archivo es accesible sin sesión y permiso; los tests de IDOR cubren también `/archivos`.
- Las fotos llegan livianas y ya en 3×2; las que no, el servidor las corrige.
- El backup del servidor tiene que incluir los archivos (dependencia explícita con DevOps).
- El servidor necesita **Imagick con soporte HEIC** (paquete del sistema operativo): 🟡 lo confirma DevOps con Juani al armar el entorno.
