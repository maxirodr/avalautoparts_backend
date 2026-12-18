// node generar.mjs <carpeta docs del backend>
import fs from 'fs';
import path from 'path';
import { ADM, PRE, BUS, VEN } from './datos-1.mjs';
import { LOG, FAC, SUP, SIS } from './datos-2.mjs';

const DOCS = process.argv[2] ?? new URL('../../docs', import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1');
const MODULOS = ['Casos', 'Tramites', 'Predio', 'Stock', 'Ordenes', 'Ventas', 'Facturacion', 'Posventa', 'Libros', 'Panel', 'Casos08', 'Identidad', 'Avisos', 'Importacion'];
const ROLES = [
  { k: 'ADM', archivo: 'administracion.md', nombre: 'Administración', datos: ADM,
    quienes: 'La administración de los autos y Compras, desde la computadora de la oficina.', fuentePack: 'Administración (pack, pág. 5)' },
  { k: 'PRE', archivo: 'predio.md', nombre: 'Predio (receptor y desarmador)', datos: PRE,
    quienes: 'El receptor y el desarmador: dos pantallas dentro del mismo rol, desde el celular y con guantes. Se pueden separar en dos roles desde el panel (§5.1).', fuentePack: 'Predio (pack, pág. 6)' },
  { k: 'BUS', archivo: 'buscador.md', nombre: 'Buscador', datos: BUS,
    quienes: 'El que va a ver la pieza, desde el celular. Comparte con el desarmador la pantalla de trabajo del día.', fuentePack: 'Buscador (pack, pág. 7)' },
  { k: 'VEN', archivo: 'vendedor.md', nombre: 'Vendedor', datos: VEN,
    quienes: 'El mostrador, desde la computadora.', fuentePack: 'Vendedor (pack, pág. 8)' },
  { k: 'LOG', archivo: 'deposito-logistica.md', nombre: 'Depósito y logística', datos: LOG,
    quienes: 'El depósito de autopartes y los choferes de grúa, desde el celular; y quien organiza los movimientos de vehículos, con su permiso.', fuentePack: 'Depósito y logística (pack, pág. 9)' },
  { k: 'FAC', archivo: 'facturacion.md', nombre: 'Facturación', datos: FAC,
    quienes: 'La caja de cada sucursal, desde la computadora.', fuentePack: 'Facturación (pack, pág. 10)' },
  { k: 'SUP', archivo: 'supervision-direccion.md', nombre: 'Supervisión y dirección', datos: SUP,
    quienes: 'Supervisores, mandos medios y directores, cada uno con lo de su nivel; más un perfil de solo lectura.', fuentePack: 'Supervisión y dirección (pack, pág. 11)' },
  { k: 'SIS', archivo: 'administrador-sistema.md', nombre: 'Administrador del sistema', datos: SIS,
    quienes: 'Quien la empresa elija, y los administradores por área que nombre. Puede conservar además su rol de siempre (los permisos se suman).', fuentePack: 'Administrador del sistema (pack, pág. 12)' },
];

const ORIGEN = { pack: 'pack', v21: 'del documento v2.1, sin paso en el pack', neg: 'negativa de permiso' };
const pad = n => String(n).padStart(2, '0');
for (const r of ROLES) r.datos.forEach((h, i) => { h.id = `H-${r.k}-${pad(i + 1)}`; h.rolK = r.k; });
const TODAS = ROLES.flatMap(r => r.datos);

// validaciones
for (const h of TODAS) {
  for (const m of h.mods) if (!MODULOS.includes(m.split(':')[0])) throw new Error(`${h.id}: módulo desconocido ${m}`);
  if (![1, 2, 3].includes(h.e)) throw new Error(`${h.id}: entrega`);
  const txt = [h.t, h.como, h.quiero, h.para, h.crit, h.bot, h.pant].join(' ');
  if (/\b(P|D|RN)-\d/.test(txt)) throw new Error(`${h.id}: código interno en el texto`);
  if (/en negro|Ruta 3|Franco|Gonzalo|Florencia|Sebasti|Yuliano|Juani|Maxi/i.test(txt)) throw new Error(`${h.id}: palabra prohibida`);
}
for (const r of ROLES) if (!r.datos.some(h => h.origen === 'neg')) throw new Error(`${r.k} sin negativa`);

const modsTxt = h => h.mods.map(m => m.endsWith(':V') ? `${m.slice(0, -2)} (lee)` : m).join(', ');
const marca = h => h.origen === 'v21' ? ' — *(del documento v2.1, sin paso en el pack)*' : h.origen === 'neg' ? ' — *(negativa de permiso)*' : '';

function archivoRol(r) {
  const out = [];
  out.push(`# Historias — ${r.nombre}\n`);
  out.push(`> ${r.quienes}\n`);
  out.push(`**Fuente de los pasos:** ${r.fuentePack}, \`avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs\` (v1.8). **Manda el documento v2.1** (\`avalautoparts/docs/sdr/sdr-final.md\`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.\n`);
  out.push(`**Cómo se lee el permiso:** \`modulo.accion\` es el casillero propuesto para la matriz editable (§5.2). \`¬ permiso\` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.\n`);
  out.push(`## Índice\n`);
  out.push(`| Id | Historia | Entrega | Permiso | Origen |`);
  out.push(`|---|---|---|---|---|`);
  for (const h of r.datos) out.push(`| ${h.id} | ${h.t} | ${h.e} | \`${h.perm}\` | ${ORIGEN[h.origen]} |`);
  out.push('');
  for (const h of r.datos) {
    out.push(`## ${h.id} · ${h.t}${marca(h)}\n`);
    out.push(`- **Rol:** ${h.como}`);
    out.push(`- **Historia:** Como ${h.como} quiero ${h.quiero} para ${h.para}.`);
    out.push(`- **Pantalla:** ${h.pant}`);
    out.push(`- **Botón / acción:** ${h.bot}`);
    out.push(`- **Criterio de aceptación (§${h.sec}):** ${h.crit}`);
    out.push(`- **Módulos que toca:** ${modsTxt(h)}`);
    out.push(`- **Entrega:** ${h.e}`);
    out.push(`- **Permiso que exige:** \`${h.perm}\``);
    out.push(`- **Fuente:** ${h.fuente}\n`);
  }
  return out.join('\n');
}

fs.mkdirSync(path.join(DOCS, 'historias'), { recursive: true });
fs.mkdirSync(path.join(DOCS, 'qa'), { recursive: true });
for (const r of ROLES) fs.writeFileSync(path.join(DOCS, 'historias', r.archivo), archivoRol(r));

// ── matriz ──
const celda = {}; // celda[mod][rol] = 'T' | 'V' | 'N'
const idsPor = {}; // idsPor[mod][rol] = [ids]
const rango = { T: 3, V: 2, N: 1 };
for (const m of MODULOS) { celda[m] = {}; idsPor[m] = {}; }
for (const h of TODAS) for (const raw of h.mods) {
  const m = raw.split(':')[0];
  const tipo = h.origen === 'neg' ? 'N' : raw.endsWith(':V') ? 'V' : 'T';
  const prev = celda[m][h.rolK];
  if (!prev || rango[tipo] > rango[prev]) celda[m][h.rolK] = tipo;
  (idsPor[m][h.rolK] ||= []).push(h.id);
}

const DISCREPANCIAS = [
  ['Vendedor, paso 6: "si hay una pieza para reponer en el momento, el cambio se resuelve en el mostrador… si no, lo carga como reclamo"', '§6.8 v2.1: el panel de reclamos **se usa para todos los casos**, también el cambio resuelto en el mostrador, y distingue uno de otro', 'Manda v2.1 → H-VEN-20'],
  ['Facturación, paso 3: "el RP y la oblea van solos en cada renglón"', '§6.7 v2.1: en la **columna del código va el RP**; la descripción lleva **nombre de la pieza + oblea + RP** (y certificado de baja y 04D/IPV cuando corresponde); sin documentación, nombre + RP', 'Manda v2.1 → H-FAC-03'],
  ['Depósito paso 6 y Supervisión paso 4: compactar se decide desde la lista de candidatos (Compactación y chatarra), y "qué terminar de desarmar" lo decide supervisión', '§6.1 v2.1: la **pantalla de logística** es donde quien organiza los movimientos, con su permiso, **decide qué vehículo se manda a desarmar o a compactar**; §6.4: se puede **compactar desde el patio**, al lado de "desarmar", con confirmación y motivo obligatorio. §6.5 sigue diciendo que la decisión de terminar de desarmar es de supervisores y mandos medios', 'Conviven por permiso → H-LOG-14, H-LOG-15, H-SUP-17'],
  ['Pack, página 4 (matriz): "Depósito y logística no entra al caso"', '§6.1 v2.1: la pantalla de logística (traslados, bateas, pedidos a las grúas, vehículos con su ubicación y aptitud) la usa quien organiza los movimientos "con su permiso"', 'Propuesta: el rol entra a la **pantalla de logística** (módulo Casos), no a la ficha ni a Pagos y gastos → H-LOG-13, H-LOG-19'],
  ['Pack Depósito: no tiene el vehículo partido ni los tres grupos de piezas', '§6.4 v2.1: chasis y cabina con el mismo RP y ubicación propia; piezas en tres grupos (sueltas, chasis, cabina; cabina solo camioneta y camión)', 'Agregada → H-LOG-07, H-VEN-02'],
  ['Pack Facturación: medios "contado, transferencia, tarjetas, Mercado Pago, cheques o cuenta corriente"', '§6.7 v2.1: suma cheque físico y electrónico por separado, el pagaré (excepcional) y la **condición de pago** con varios medios, plazo, vencimiento y recargo calculado', 'Manda v2.1 → H-FAC-02'],
  ['Pack Facturación: no tiene cierre de caja, pendientes de facturar, control de cobertura del comprobante, concepto de lo que no va al comprobante, chatarra ni conformidad firmada', '§6.7 y §6.8 v2.0/v2.1', 'Agregadas → H-FAC-04, 05, 06, 09, 13, 14'],
  ['Pack Administración: no tiene conciliación, gastos generales, razones sociales ni el circuito del 08 (solo lo nombra en "para tener en cuenta")', '§6.7 (v2.0) dice que **la acreditación la confirma administración**; §6.11 escribe el circuito del 08', 'Agregadas → H-ADM-27 a 31, 33 a 35'],
  ['Pack Vendedor: no tiene renglón sujeto a consulta, estado del cobro, venta de pieza de otra sucursal, seña sobre pieza a confirmar, aviso de gestión abierta con el mismo cliente ni devolución sin reclamo', '§6.6 y §6.8 v1.9/v2.0', 'Agregadas → H-VEN-15 a 18, H-VEN-21'],
  ['Pack Supervisión, "lo que pide su autorización": no incluye la devolución o el cambio por encima del importe configurado', '§6.8 v1.9: "por encima de un importe configurable lo aprueba un superior"', 'Agregada → H-SUP-13'],
  ['Pack Supervisión: no tiene el aviso de orden sin seña, el indicador de conversión, los cierres de caja ni la revisión de señas por vendedor', '§6.6, §6.7, §6.10 v1.9/v2.0', 'Agregadas → H-SUP-03, 15, 16, 21'],
  ['Pack Facturación, paso 4: "desde la entrega corre la garantía"', '§6.8 v2.1: también cuando la pieza se despacha, y la conformidad se firma en pantalla o se adjunta', 'Manda v2.1 → H-FAC-08, H-FAC-09'],
  ['El plan de testing habla de "50 pasos repartidos en 8 roles"', '`generar.mjs` (PAGINAS) tiene **47 pasos** (6 + 8 + 5 + 6 + 6 + 5 + 6 + 5); la diferencia probablemente viene del PDF "Las pantallas de cada rol", que numera pantallas, no pasos', 'Se transcribieron los 47 (algunos partidos en más de una historia para que cada una sea verificable)'],
  ['Las pantallas del pack son las del Anexo C', 'El Anexo C v2.1 avisa que **no tienen boceto**: la pantalla de logística, el circuito del 08 y el bloque administrativo (caja, conciliación, gastos, razones sociales); tampoco la lista de pendientes de facturar', 'En esas historias la pantalla dice "(§x, sin boceto)"; se dibujan en la entrega que las lleva'],
];

const DUDAS = [
  ['Quién corre la herramienta de importación de planillas (posiciones por sector, planilla del buscador, lista de precios)', '§10 (no nombra rol)', 'Administración para posiciones y planilla del buscador (H-ADM-24); la lista de precios quien tiene el permiso de precios (H-SUP-20). Hoy esas planillas las maneja una persona de la empresa que acompaña la carga: se le da `importacion.ejecutar` con su rol.'],
  ['Quién sube el extracto bancario', '§6.7: solo dice que la acreditación "la confirma administración"', 'Administración sube y confirma (H-ADM-33).'],
  ['Quién registra los gastos generales y da de alta las razones sociales', '§6.7 (no nombra rol)', 'Administración (Compras ya lleva la plata del vehículo) — H-ADM-34, H-ADM-35.'],
  ['Quién arma la venta de un vehículo entero (08)', '§6.1 "se registra como cualquier otra venta"; §6.11 no dice quién vende', 'La arma quien tenga `ventas.crear`: el vendedor (H-VEN-22) y, como hoy el 08 se lleva aparte desde administración, Administración con ese permiso sumado.'],
  ['Quién decide que un 08 antieconómico vuelve a baja', '§6.11 "se configura desde el panel de permisos"', 'Supervisión y dirección (H-SUP-23).'],
  ['Quién carga la constancia de compactación', '§6.4 (no nombra rol)', 'Administración, en Documentos del caso (H-ADM-26).'],
  ['Quién edita el tope de zonas y sectores y la capacidad de las estanterías', '§6.2 y §6.4 "ustedes lo editan"', 'Supervisión y dirección desde la planificación del predio (H-SUP-05); la capacidad de estantería, quien crea la estantería (depósito).'],
  ['Quién marca "listo para compactar" de arranque', '§6.4 "lo definen ustedes desde el panel de permisos"', 'Supervisión y dirección + quien organiza los movimientos en Depósito y logística (H-SUP-17, H-LOG-15, H-LOG-16).'],
  ['En qué entrega cae la pantalla de logística', '§6.1 la describe; §11 no la nombra', 'Ver traslados y bateas: Entrega 1 (con el caso) — H-LOG-13. Mandar a desarmar y compactar desde ahí: Entrega 2 (con órdenes y compactación) — H-LOG-14, H-LOG-15.'],
  ['Pegar la oblea en el depósito: ¿Entrega 1 o 2?', '§11: Entrega 1 trae "el trámite de baja con sus obleas"; Entrega 2 "el depósito con sus estanterías"', 'Entrega 2 (es la pantalla del depósito); la Entrega 1 solo importa la planilla y lleva el stock de obleas.'],
  ['El panel de supervisión es Entrega 3, pero la lista de más desarmados y la de candidatos se usan desde la Entrega 2', '§11 Entrega 2 (compactación) vs Entrega 3 (panel)', 'En la Entrega 2 se ven desde Compactación y chatarra y la pantalla de logística (H-SUP-17 queda en Entrega 2); el panel las repite en la 3.'],
  ['Las tandas de confirmación de piezas sugeridas: quién y en qué pantalla', '§10 "en tandas dedicadas que organizan ustedes"', 'Buscador (o quien tenga `stock.confirmar_pieza`) sobre la ficha del vehículo, desde la Entrega 1 porque el stock del predio se carga ahí (H-BUS-07).'],
  ['Quién toma la firma de conformidad', '§6.8 "quién la tomó"; §8 lo deja para la entrega', 'La caja que entrega (H-FAC-09); si despacha el depósito, el mismo permiso `posventa.conformidad`.'],
  ['Pieza sin precio: "deja el precio cargado para la próxima"', '§6.6, frente a "quién puede modificar precios se configura"', 'El vendedor consulta y lo carga quien tiene `ventas.modificar_precios`; no se hizo historia de vendedor cargando precio.'],
  ['El supervisor ve "solo las operaciones que ellos ejecutan" o "lo de su área"', '§5.2 (operaciones que ejecutan, "si quisieron decir su equipo, márquenlo") vs §6.10 y C.10 ("cada supervisor, lo de su área")', 'Arrancar como dice §5.2 y dejarlo como casillero (H-SUP-26); preguntar en la Entrega 1 si es su equipo.'],
  ['Quién levanta la marca de Caso Complicado', '§8 (hoy solo está definido quién la pone)', 'El mismo permiso protegido pone y levanta (H-SUP-22).'],
  ['Quién cambia la ubicación de un vehículo ya recibido', '§6.2 "quien tenga ese permiso"; §5.1 dice que los choferes de grúa cambian la ubicación', 'Receptor y choferes, con `predio.cambiar_ubicacion` (H-PRE-04, H-LOG-11).'],
  ['Avisos por correo: ¿lo activa cada usuario o el administrador?', '§4 "configurable por usuario"', 'Las dos cosas: el administrador lo activa (H-SIS-09) y cada uno lo cambia en Mi cuenta.'],
  ['Inicio de Buscador, Depósito, Facturación y Administrador del sistema', 'El pack lo marca como "proponemos que al entrar vea…"; el documento solo fija el del receptor, el desarmador, la dirección y el vendedor', 'Se tomó la propuesta del pack; se valida en la entrega.'],
];

// README
const porEntrega = r => [1, 2, 3].map(e => r.datos.filter(h => h.e === e).length);
const porOrigen = (r, o) => r.datos.filter(h => h.origen === o).length;
const tot = (f) => ROLES.reduce((a, r) => a + f(r), 0);
const rd = [];
rd.push(`# Historias de usuario por rol — Aval Autopartes (NS-2026-039)\n`);
rd.push(`Inventario para la **puerta de staging** (prompt de desarrollo §7) y el método de testeo de dirección (\`avalautoparts/docs/plan-de-testing.md\`): **una sesión de navegador por historia, entrando con el usuario de ese rol**.\n`);
rd.push(`- **Fuente de los pasos:** el pack "Cómo funciona el sistema, persona por persona" (v1.8, \`generar.mjs\` → \`PAGINAS\` y \`MATRIZ\`).`);
rd.push(`- **Contrato:** documento v2.1 (\`avalautoparts/docs/sdr/sdr-final.md\`). Ante conflicto manda el v2.1; las diferencias están abajo.`);
rd.push(`- **Criterio de aceptación** de cada historia = la sección del documento citada. Lo que §9 deja fuera **no** es historia.`);
rd.push(`- **Entrega** según §11 y el reparto del bloque administrativo (04C/04CAM, compras y arranque del 08 en la 1; caja, conciliación, gastos, razones sociales y venta de vehículos enteros en la 3).`);
rd.push(`- **Permiso** \`modulo.accion\`: propuesta para la matriz editable; el catálogo completo está en \`../qa/matriz-roles-modulos.md\`.\n`);
rd.push(`## Archivos y conteo\n`);
rd.push(`| Rol | Archivo | Total | Entrega 1 | Entrega 2 | Entrega 3 | Del pack | Del v2.1 (sin paso en el pack) | Negativas de permiso |`);
rd.push(`|---|---|---|---|---|---|---|---|---|`);
for (const r of ROLES) { const [a, b, c] = porEntrega(r); rd.push(`| ${r.nombre} | [\`${r.archivo}\`](${r.archivo}) | ${r.datos.length} | ${a} | ${b} | ${c} | ${porOrigen(r, 'pack')} | ${porOrigen(r, 'v21')} | ${porOrigen(r, 'neg')} |`); }
const [t1, t2, t3] = [0, 1, 2].map(i => tot(r => porEntrega(r)[i]));
rd.push(`| **Total** | | **${TODAS.length}** | **${t1}** | **${t2}** | **${t3}** | **${tot(r => porOrigen(r, 'pack'))}** | **${tot(r => porOrigen(r, 'v21'))}** | **${tot(r => porOrigen(r, 'neg'))}** |\n`);
rd.push(`Los **47 pasos** del pack quedan todos cubiertos; algunos se partieron en más de una historia para que cada una tenga un solo criterio verificable (por ejemplo, el paso 4 de Administración —el trámite— quedó en cuatro historias). Las historias "Entra y ve…" salen del campo "al entrar ve" de cada página del pack.\n`);
rd.push(`## Formato de cada historia\n`);
rd.push('`id · rol · "Como <rol> quiero <acción> para <objetivo>" · pantalla (Anexo C, C.x) · botón / acción · criterio (§) · módulos que toca · entrega · permiso · fuente`. "(lee)" junto a un módulo = lo consume sin escribir. En el texto de la historia no van códigos internos; la columna **fuente** sí los cita.\n');
rd.push(`## Discrepancias pack (v1.8) ↔ documento (v2.1)\n`);
rd.push(`| Lo que dice el pack | Lo que dice el v2.1 | Resolución |`);
rd.push(`|---|---|---|`);
for (const [a, b, c] of DISCREPANCIAS) rd.push(`| ${a} | ${b} | ${c} |`);
rd.push(`\n## Dudas (con propuesta: la más cercana a cómo trabajan hoy)\n`);
rd.push(`| # | Duda | Fuente | Propuesta |`);
rd.push(`|---|---|---|---|`);
DUDAS.forEach(([a, b, c], i) => rd.push(`| ${i + 1} | ${a} | ${b} | ${c} |`));
rd.push('');
fs.writeFileSync(path.join(DOCS, 'historias', 'README.md'), rd.join('\n'));

// matriz
const mx = [];
mx.push(`# Matriz módulo × rol — qué roles se corren antes de subir cada módulo a staging\n`);
mx.push(`Sale de las historias de \`../historias/\`: una celda se marca por lo que **las historias de ese rol** hacen en ese módulo. Es la tabla que lee la puerta de staging (prompt de desarrollo §7): **si un rol de la lista de un módulo falla, el módulo no sube**.\n`);
mx.push(`- **T** — el rol **trabaja** en el módulo: alguna de sus historias escribe ahí (carga, mueve, confirma, aprueba).`);
mx.push(`- **V** — el rol **solo lo ve o lo consume** (lee datos del módulo en sus pantallas).`);
mx.push(`- **N** — el rol no usa el módulo, pero tiene una **historia negativa** sobre él (lo que no debe poder hacer). Se corre igual: un cambio en ese módulo puede abrirle algo que no debe ver.`);
mx.push(`- vacío — no se corre por ese módulo (salvo las reglas de abajo).\n`);
mx.push(`| Módulo | ${ROLES.map(r => r.k).join(' | ')} |`);
mx.push(`|---|${ROLES.map(() => ':-:').join('|')}|`);
for (const m of MODULOS) mx.push(`| **${m}** | ${ROLES.map(r => celda[m][r.k] || '').join(' | ')} |`);
mx.push(`\nRoles: ${ROLES.map(r => `**${r.k}** ${r.nombre}`).join(' · ')}.\n`);
mx.push(`## Reglas que pisan la tabla\n`);
mx.push(`1. 🔴 **Un cambio en \`Identidad\` (usuarios, roles, matriz de permisos, franjas, registro de actividad) obliga a correr los 8 roles completos**, con todas sus historias —incluidas las negativas—. Un permiso mal tildado rompe a cualquiera, y lo que el cliente más pidió es que cada rol vea solo lo suyo.`);
mx.push(`2. 🔴 **Un cambio en \`Avisos\` toca a los 8 roles**: todos reciben avisos dentro del sistema (§4). Se corren de cada rol las historias que listan Avisos y la de entrada ("Entra y ve…").`);
mx.push(`3. **Un permiso nuevo en cualquier módulo** (un casillero que se agrega a la matriz) cuenta como cambio en \`Identidad\`: regla 1.`);
mx.push(`4. **Una regla transversal de autorización** (un pedido nuevo que espera aprobación de un superior) obliga a correr el rol que la dispara **y** Supervisión y dirección.`);
mx.push(`5. **Al cierre de cada entrega**: corrida completa de las historias de esa entrega de los 8 roles, además del barrido por módulo.\n`);
mx.push(`## Por módulo: roles a correr y sus historias\n`);
for (const m of MODULOS) {
  mx.push(`### ${m}\n`);
  if (m === 'Identidad' || m === 'Avisos') mx.push(`**Regla ${m === 'Identidad' ? '1' : '2'}: se corren los 8 roles.** Historias que lo tocan directamente:\n`);
  const roles = ROLES.filter(r => idsPor[m][r.k]);
  if (!roles.length) { mx.push('—\n'); continue; }
  mx.push(`| Rol | Marca | Historias |`);
  mx.push(`|---|:-:|---|`);
  for (const r of roles) mx.push(`| ${r.nombre} | ${celda[m][r.k]} | ${idsPor[m][r.k].join(', ')} |`);
  const ent = [...new Set(TODAS.filter(h => h.mods.some(x => x.split(':')[0] === m)).map(h => h.e))].sort();
  mx.push(`\nEntregas en las que aparece: ${ent.join(', ')}.\n`);
}
// catálogo de permisos
const cat = {};
for (const h of TODAS) {
  if (h.origen === 'neg') continue;
  for (const p of h.perm.split(' · ')) {
    if (!/^[a-z0-9_]+\.[a-z_*]+$/.test(p.trim())) continue;
    (cat[p.trim()] ||= { roles: new Set(), ids: [] });
    cat[p.trim()].roles.add(h.rolK); cat[p.trim()].ids.push(h.id);
  }
}
mx.push(`## Catálogo de permisos propuesto (arranque de la matriz editable)\n`);
mx.push(`Sale de las historias **positivas**: qué rol de arranque tiene cada casillero el primer día. Es una **propuesta** (§5.2: "nosotros proponemos la primera matriz… y ustedes la corrigen"); los casilleros sin historia que lo use (por ejemplo, \`stock.ver_precios\` para supervisión) se completan en la configuración inicial con el cliente.\n`);
mx.push(`| Permiso | Roles de arranque | Historias |`);
mx.push(`|---|---|---|`);
for (const p of Object.keys(cat).sort()) mx.push(`| \`${p}\` | ${[...cat[p].roles].join(', ')} | ${cat[p].ids.join(', ')} |`);
mx.push(`\nPermisos que **ningún** rol de arranque tiene por defecto y se prueban en negativo: ver las historias marcadas *(negativa de permiso)* en cada archivo de rol.\n`);
fs.writeFileSync(path.join(DOCS, 'qa', 'matriz-roles-modulos.md'), mx.join('\n'));

console.log('total', TODAS.length);
for (const r of ROLES) console.log(r.k, r.datos.length, porEntrega(r).join('/'), 'pack', porOrigen(r, 'pack'), 'v21', porOrigen(r, 'v21'), 'neg', porOrigen(r, 'neg'));
console.log('matriz');
for (const m of MODULOS) console.log(m.padEnd(12), ROLES.map(r => (celda[m][r.k] || '.')).join(' '));
