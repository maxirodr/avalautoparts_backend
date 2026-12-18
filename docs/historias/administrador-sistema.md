# Historias — Administrador del sistema

> Quien la empresa elija, y los administradores por área que nombre. Puede conservar además su rol de siempre (los permisos se suman).

**Fuente de los pasos:** Administrador del sistema (pack, pág. 12), `avalautoparts/docs/entregas/2026-10-28-pack-flujo-por-usuario/generar.mjs` (v1.8). **Manda el documento v2.1** (`avalautoparts/docs/sdr/sdr-final.md`): el criterio de cada historia es la sección citada. Las marcadas *(del documento v2.1, sin paso en el pack)* son pasos que el pack no tenía; las *(negativa de permiso)* prueban lo que este rol **no** debe poder hacer —el runner entra con el usuario de este rol y espera el botón oculto **y** la API respondiendo prohibido—.

**Cómo se lee el permiso:** `modulo.accion` es el casillero propuesto para la matriz editable (§5.2). `¬ permiso` = el rol de arranque **no** lo tiene. "(lee)" en módulos = consume datos de ese módulo sin escribir en él.

## Índice

| Id | Historia | Entrega | Permiso | Origen |
|---|---|---|---|---|
| H-SIS-01 | Entra y abre en usuarios y permisos | 1 | `identidad.usuarios` | pack |
| H-SIS-02 | Da de alta a una persona con uno o más roles | 1 | `identidad.usuarios` | pack |
| H-SIS-03 | Define qué ve cada rol en la grilla | 1 | `identidad.roles` | pack |
| H-SIS-04 | Suma o quita un acceso a una persona puntual | 1 | `identidad.usuarios` | pack |
| H-SIS-05 | Nombra administradores por área | 1 | `identidad.delegar` | pack |
| H-SIS-06 | Pone franjas de horario por perfil | 1 | `identidad.franjas` | pack |
| H-SIS-07 | Revisa la actividad y la exporta | 1 | `identidad.ver_actividad` | pack |
| H-SIS-08 | Transfiere los permisos protegidos de Caso Complicado | 1 | `identidad.permisos_protegidos` | pack |
| H-SIS-09 | Activa los avisos por correo de una persona | 1 | `avisos.configurar` | del documento v2.1, sin paso en el pack |
| H-SIS-10 | Cada persona recupera su contraseña sola | 1 | `(sin permiso: público)` | pack |
| H-SIS-11 | NO puede borrar un rol fijo | 1 | `¬ (regla del rol fijo)` | negativa de permiso |
| H-SIS-12 | El administrador de área NO toca otras áreas | 1 | `¬ identidad.usuarios (otra área)` | negativa de permiso |
| H-SIS-13 | Un usuario NO entra fuera de su franja | 1 | `¬ (franja de acceso)` | negativa de permiso |
| H-SIS-14 | Cada persona activa o desactiva el correo en Mi cuenta | 1 | `(sin permiso: Mi cuenta)` | del documento v2.1, sin paso en el pack |
| H-SIS-15 | Importa las posiciones de los vehículos por sector | 1 | `importacion.ejecutar` | del documento v2.1, sin paso en el pack |
| H-SIS-16 | Importa la planilla del buscador | 2 | `importacion.ejecutar` | del documento v2.1, sin paso en el pack |
| H-SIS-17 | Importa la lista de precios | 3 | `importacion.ejecutar · ventas.modificar_precios` | del documento v2.1, sin paso en el pack |

## H-SIS-01 · Entra y abre en usuarios y permisos

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero entrar y ver usuarios y permisos para manejar los accesos sin llamar a nadie.
- **Pantalla:** C.0 · Entrar → C.11 · Usuarios
- **Botón / acción:** Entrar
- **Criterio de aceptación (§5.2):** Qué ve cada rol lo maneja la empresa; cambiar un permiso es tildar o destildar un casillero.
- **Módulos que toca:** Identidad, Avisos (lee)
- **Entrega:** 1
- **Permiso que exige:** `identidad.usuarios`
- **Fuente:** pack Administrador, "abre" (propuesta)

## H-SIS-02 · Da de alta a una persona con uno o más roles

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero dar de alta a una persona con su correo y uno o más roles para que entre con lo que necesita.
- **Pantalla:** C.11 · Usuarios
- **Botón / acción:** Nuevo usuario
- **Criterio de aceptación (§4 · 5.2):** Con varios roles los permisos se suman (lo que uno no permite y el otro sí, queda permitido); los roles se cambian con un clic.
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `identidad.usuarios`
- **Fuente:** pack Administrador paso 1

## H-SIS-03 · Define qué ve cada rol en la grilla

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero tildar qué módulos ve cada rol y qué puede hacer, y crear, dividir o combinar roles para acompañar la reorganización de puestos.
- **Pantalla:** C.11 · Panel de permisos
- **Botón / acción:** Tildar / destildar · Nuevo rol
- **Criterio de aceptación (§5.2):** El cambio rige sin programador: al destildar un permiso, la pantalla deja de mostrarse y la API lo rechaza para ese rol.
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `identidad.roles`
- **Fuente:** pack Administrador paso 2

## H-SIS-04 · Suma o quita un acceso a una persona puntual

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero sumar o quitar un acceso concreto a una persona para no crear un rol nuevo solo para ella.
- **Pantalla:** C.11 · Usuarios
- **Botón / acción:** Ajuste puntual
- **Criterio de aceptación (§5.2):** "Se le puede sumar o quitar un acceso concreto a una persona sin tener que crear un rol nuevo solo para ella." El ajuste personal se aplica último: si le quita un acceso, gana sobre lo que le da el rol.
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `identidad.usuarios`
- **Fuente:** pack Administrador paso 2 · dudas.md DN-11

## H-SIS-05 · Nombra administradores por área

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero nombrar administradores por área para que cada área dé de alta a su gente sin esperar a una sola persona.
- **Pantalla:** C.11 · Usuarios
- **Botón / acción:** Nombrar administrador de área
- **Criterio de aceptación (§5.2):** Un administrador general nombra administradores por área, que dan de alta a su gente y ajustan sus permisos.
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `identidad.delegar`
- **Fuente:** pack Administrador paso 3

## H-SIS-06 · Pone franjas de horario por perfil

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero definir si cada perfil entra en cualquier horario o en una franja y a quién se avisa el intento para detectar ingresos fuera de horario.
- **Pantalla:** C.11 · Panel de permisos
- **Botón / acción:** Configurar franja · Elegir a quién avisar
- **Criterio de aceptación (§5.2):** Fuera de su franja el sistema no deja entrar y avisa el intento; solo avisa cuando se rompe una restricción. Con varios roles, entra si alguno de sus roles lo deja entrar a esa hora. Las franjas concretas se definen en la entrega (§8).
- **Módulos que toca:** Identidad, Avisos
- **Entrega:** 1
- **Permiso que exige:** `identidad.franjas`
- **Fuente:** pack Administrador paso 4 · dudas.md DN-15

## H-SIS-07 · Revisa la actividad y la exporta

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero ver quién hizo qué y cuándo, filtrar por persona y exportar para revisar sobre todo las excepciones.
- **Pantalla:** C.11 · Registro de actividad
- **Botón / acción:** Filtrar · Exportar
- **Criterio de aceptación (§5.2):** Incluye los ingresos al sistema y desde dónde; consultable, exportable y filtrable por usuario.
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `identidad.ver_actividad`
- **Fuente:** pack Administrador paso 5

## H-SIS-08 · Transfiere los permisos protegidos de Caso Complicado

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero transferir a otra persona el permiso de poner y el de levantar la marca de Caso Complicado para no tener que llamar a nadie.
- **Pantalla:** C.11 · Panel de permisos
- **Botón / acción:** Transferir permiso protegido
- **Criterio de aceptación (§5.2):** "Queda como permiso protegido dentro del panel, para que puedan transferirlo sin llamarnos." Son dos casilleros protegidos (poner y levantar) con el mismo titular inicial; cada uno se transfiere por separado.
- **Módulos que toca:** Identidad, Casos (lee)
- **Entrega:** 1
- **Permiso que exige:** `identidad.permisos_protegidos`
- **Fuente:** pack Administrador "para tener en cuenta" · §8 · dudas.md DH-16

## H-SIS-09 · Activa los avisos por correo de una persona — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero activar que una persona reciba los avisos también por correo para que quien lo prefiera no dependa de estar en la pantalla.
- **Pantalla:** C.11 · Usuarios · C.0 · Mi cuenta
- **Botón / acción:** Avisos por correo: sí / no
- **Criterio de aceptación (§4):** Los avisos se reciben dentro del sistema para todos; el correo es una preferencia de cada usuario. En el alta inicial el correo arranca activado solo para las dos personas que la empresa nombró; el resto arranca solo con los avisos dentro del sistema.
- **Módulos que toca:** Avisos, Identidad
- **Entrega:** 1
- **Permiso que exige:** `avisos.configurar`
- **Fuente:** §4 · §5.2 · D-044 · P-38 · dudas.md DH-18

## H-SIS-10 · Cada persona recupera su contraseña sola

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero que cada persona recupere su contraseña por correo para no tener que resetearla yo.
- **Pantalla:** C.0 · Entrar
- **Botón / acción:** ¿Te olvidaste la contraseña?
- **Criterio de aceptación (§4 · C.0):** "Si se olvida la contraseña, la recupera solo por correo."
- **Módulos que toca:** Identidad, Avisos
- **Entrega:** 1
- **Permiso que exige:** `(sin permiso: público)`
- **Fuente:** pack Administrador paso 1

## H-SIS-11 · NO puede borrar un rol fijo — *(negativa de permiso)*

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero que los roles fijos no se puedan borrar para que nadie los borre por error.
- **Pantalla:** C.11 · Panel de permisos
- **Botón / acción:** Borrar rol fijo
- **Criterio de aceptación (§5.2):** "Algunos pueden quedar fijos, para que nadie los borre por error."
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `¬ (regla del rol fijo)`
- **Fuente:** §5.2

## H-SIS-12 · El administrador de área NO toca otras áreas — *(negativa de permiso)*

- **Rol:** Administrador del sistema (administrador por área)
- **Historia:** Como Administrador del sistema (administrador por área) quiero dar de alta y ajustar permisos solo de la gente de mi área para que la delegación no abra todo.
- **Pantalla:** C.11 · Usuarios
- **Botón / acción:** Editar usuario de otra área
- **Criterio de aceptación (§5.2):** Los administradores por área dan de alta a su gente y ajustan sus permisos; fuera de su área la acción no está disponible.
- **Módulos que toca:** Identidad
- **Entrega:** 1
- **Permiso que exige:** `¬ identidad.usuarios (otra área)`
- **Fuente:** §5.2

## H-SIS-13 · Un usuario NO entra fuera de su franja — *(negativa de permiso)*

- **Rol:** Administrador del sistema
- **Historia:** Como Administrador del sistema quiero que un usuario fuera de su franja no pueda entrar y se me avise para detectar lo que no es normal.
- **Pantalla:** C.0 · Entrar
- **Botón / acción:** Entrar fuera de horario
- **Criterio de aceptación (§5.2):** Fuera de su franja no deja entrar y avisa el intento a quienes se eligieron; queda en el registro de actividad.
- **Módulos que toca:** Identidad, Avisos
- **Entrega:** 1
- **Permiso que exige:** `¬ (franja de acceso)`
- **Fuente:** §5.2

## H-SIS-14 · Cada persona activa o desactiva el correo en Mi cuenta — *(del documento v2.1, sin paso en el pack)*

- **Rol:** cualquier usuario (se prueba con el de cada rol)
- **Historia:** Como cualquier usuario (se prueba con el de cada rol) quiero activar o desactivar desde Mi cuenta que los avisos me lleguen también por correo para elegir yo cómo me entero sin pedírselo al administrador.
- **Pantalla:** C.0 · Mi cuenta
- **Botón / acción:** Avisos por correo: sí / no
- **Criterio de aceptación (§4 · C.0):** Es una preferencia de cada usuario, sin permiso especial: lo que cada uno puede cambiar de su propio acceso. Los avisos dentro del sistema siguen llegando igual; el cambio rige desde el próximo aviso.
- **Módulos que toca:** Avisos, Identidad (lee)
- **Entrega:** 1
- **Permiso que exige:** `(sin permiso: Mi cuenta)`
- **Fuente:** §4 · C.0 Mi cuenta · P-38 · dudas.md DH-18

## H-SIS-15 · Importa las posiciones de los vehículos por sector — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administrador del sistema (o la persona designada por Aval, con ajuste puntual)
- **Historia:** Como Administrador del sistema (o la persona designada por Aval, con ajuste puntual) quiero subir el Excel de posiciones de vehículos por sector con la herramienta de importación para que el stock del predio no se cargue a mano.
- **Pantalla:** Herramienta de importación (§10, sin boceto en el Anexo C)
- **Botón / acción:** Subir Excel · procesar predio por predio
- **Criterio de aceptación (§10 · 11 (Entrega 1)):** Se sube el Excel y el sistema lo procesa predio por predio; lo que no entra derecho queda señalado para revisar, sin cortar la carga. La importación la corre el Administrador del sistema y se le suma como ajuste puntual a la persona que ya maneja esas planillas; el rol Administración completo no la tiene.
- **Módulos que toca:** Importacion, Predio, Stock
- **Entrega:** 1
- **Permiso que exige:** `importacion.ejecutar`
- **Fuente:** §10 · §11 (Entrega 1, stock del predio) · D-080 · dudas.md DH-01 (antes H-ADM-24)

## H-SIS-16 · Importa la planilla del buscador — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administrador del sistema (o la persona designada por Aval, con ajuste puntual)
- **Historia:** Como Administrador del sistema (o la persona designada por Aval, con ajuste puntual) quiero subir la planilla del buscador con la herramienta de importación para que lo que hoy vive en esa planilla entre al sistema con la Entrega 2.
- **Pantalla:** Herramienta de importación (§10, sin boceto en el Anexo C)
- **Botón / acción:** Subir planilla · procesar
- **Criterio de aceptación (§10 · 11 (Entrega 2)):** "Se carga con esta entrega la planilla del buscador." Las hojas que no entran derecho las prepara el equipo de desarrollo antes de importar; lo que no se puede leer queda señalado para revisar.
- **Módulos que toca:** Importacion, Stock, Ordenes (lee)
- **Entrega:** 2
- **Permiso que exige:** `importacion.ejecutar`
- **Fuente:** §10 · §11 (Entrega 2) · D-080 · dudas.md DH-01 (antes H-ADM-24)

## H-SIS-17 · Importa la lista de precios — *(del documento v2.1, sin paso en el pack)*

- **Rol:** Administrador del sistema (o la persona designada por Aval, con ajuste puntual)
- **Historia:** Como Administrador del sistema (o la persona designada por Aval, con ajuste puntual) quiero subir la lista de precios desde su Excel con la herramienta de importación para que el precio sugerido aparezca en la consulta desde la Entrega 3.
- **Pantalla:** Herramienta de importación (§10, sin boceto en el Anexo C) · C.6 · Lista de precios
- **Botón / acción:** Subir Excel · procesar
- **Criterio de aceptación (§6.6 · 10 · 11 (Entrega 3)):** Además de importar, exige el permiso de modificar precios: sin él la importación de la lista se rechaza. Cada precio importado queda con su fecha de carga. Las hojas que no entran derecho las prepara el equipo de desarrollo.
- **Módulos que toca:** Importacion, Ventas
- **Entrega:** 3
- **Permiso que exige:** `importacion.ejecutar · ventas.modificar_precios`
- **Precondición del runner:** usuario de este rol **con ajuste puntual** `ventas.modificar_precios` (§5.2); el rol de arranque completo no lo tiene.
- **Fuente:** §6.6 · §10 · §11 (Entrega 3) · D-080 · dudas.md DH-01 (antes H-ADM-24)
