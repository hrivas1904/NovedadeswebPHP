# Módulo Cronograma — Fase 2: procedimientos, controller y pantalla

Estado: **hecho en desarrollo** (2026-12-15). Falta la prueba de punta a punta con un usuario logueado en el navegador (ver "Pruebas").

## 1. Qué se hizo

- 32 procedimientos `SP_CRONOG_*`. Toda la lectura y la escritura del módulo pasa por ellos. Cada escritura registra una sola fila en el log con `SP_REGISTRAR_LOG` (módulo `CRONOGRAMA`).
- Un controller nuevo y 20 rutas bajo el prefijo `cronograma`.
- La pantalla del artefacto, portada a Blade con el encabezado, el menú y la paleta del sistema.

## 2. Archivos

| Archivo | Qué es |
|---|---|
| `docs/cronograma/sql/03_procedimientos.sql` | Los 32 procedimientos (DELIMITER `$$`). |
| `app/Http/Controllers/RRHH/Cronograma/CronogramaController.php` | Controller del módulo. |
| `routes/rrhh.php` | Bloque `Route::prefix('cronograma')` (modificado; el bloque viejo sigue y se retira en la fase 6). |
| `resources/views/cronograma/index.blade.php` | Pantalla. Extiende `layouts.app`. |
| `public/css/cronograma/cronograma.css` | CSS del artefacto, más un bloque de integración con la paleta del sistema. |
| `public/js/cronograma/cronograma.js` | Lógica del artefacto más la capa de datos. |

## 3. Procedimientos

Todos los de escritura reciben al final `p_idUser, p_ip, p_navegador`. Los errores de negocio salen con `SIGNAL SQLSTATE '45000'` y un texto en castellano. El controller los devuelve como 422 y la pantalla los muestra tal cual.

**Auxiliares**

| Procedimiento | Qué hace |
|---|---|
| `SP_CRONOG_LOG` | Arma la descripción "Nombre Apellido …" con `CONCAT_WS(users.name, users.surname)` y llama a `SP_REGISTRAR_LOG`. Ignora el apellido cuando está guardado como el texto `'null'`. |
| `SP_CRONOG_CTX_DOTACION` | Devuelve el texto de contexto: ", del area X, del servicio Y, del turno Z, del período P". |
| `SP_CRONOG_CTX_SLOT` | Lo mismo, más ", del colaborador NOMBRE (legajo N)". |
| `SP_CRONOG_VALIDAR_EDITABLE` | Falla si el período no existe o si el servicio tiene un cierre vigente. |
| `SP_CRONOG_DOTACION_OBTENER` | Crea la dotación (3 puestos) si no existe. Valida que el turno y el servicio sean del área. |
| `SP_CRONOG_TRAMO_VIGENTE` | Devuelve el tramo vigente de `vinculos_dependencia` del legajo. |

**Lectura**

`SP_CRONOG_AREAS_LISTAR`, `SP_CRONOG_SERVICIOS_LISTAR`, `SP_CRONOG_TURNOS_LISTAR`, `SP_CRONOG_FUNCIONES_LISTAR`, `SP_CRONOG_CONCEPTOS_LISTAR`, `SP_CRONOG_FERIADOS_LISTAR`, `SP_CRONOG_PERSONAL_LISTAR`, `SP_CRONOG_PERIODOS_LISTAR`, `SP_CRONOG_GRILLA_LISTAR(periodo)`, `SP_CRONOG_SLOT_UBICAR(id)`.

`SP_CRONOG_GRILLA_LISTAR` devuelve una fila por slot. Los días vienen en JSON: `novedades = {"día": id_concepto}` y `funciones = {"día": [id_funcion]}`.

**Escritura** (texto de ejemplo del log entre comillas)

| Procedimiento | Qué hace |
|---|---|
| `SP_CRONOG_PERIODO_ABRIR(periodo, copiar)` | Abre un mes. Con `copiar` trae las dotaciones y las personas del mes anterior abierto, sin los días. |
| `SP_CRONOG_PERIODO_ABRIR_ANIO(anio)` | Abre los meses que falten del año. |
| `SP_CRONOG_PERIODO_VISIBLE(periodo, visible)` | Muestra u oculta el mes en el selector. Siempre queda al menos uno visible. |
| `SP_CRONOG_PERIODO_ELIMINAR(periodo)` | Solo si el mes no tiene datos y no es el único. |
| `SP_CRONOG_DOTACION_GUARDAR` | Puestos (1–12) y dotación mínima. Los puestos no pueden quedar por debajo de las personas asignadas. "cambió los puestos de 3 a 4 y la dotación mínima de 0 a 2…" |
| `SP_CRONOG_SLOT_ASIGNAR` | Asigna una persona en una posición y corre las demás. Guarda el tramo vigente. |
| `SP_CRONOG_SLOT_CAMBIAR` | Reemplaza a la persona y conserva los días. |
| `SP_CRONOG_SLOT_QUITAR` | Quita a la persona con sus días y compacta el orden. |
| `SP_CRONOG_SLOT_ROL` | Titular ↔ apoyo. |
| `SP_CRONOG_SLOT_MOVER(id, ±1)` | Sube o baja una posición. |
| `SP_CRONOG_SLOT_LIMPIAR` | Borra francos, novedades y funciones del puesto. |
| `SP_CRONOG_DIAS_GUARDAR(id_slot, dias, operacion, detalle)` | Guarda uno o varios días. Operaciones: PINCEL, NOVEDAD, FUNCION, ROTACION, DESCANSO. Un solo registro en el log por llamada. "pintó el rango 2026-12-01 al 2026-12-02 del slot 8 con la novedad DES (Descanso semanal)…" |
| `SP_CRONOG_COPIAR_MES(periodo, area, servicio, con_francos)` | Copia el mes anterior abierto en un servicio. Los días se copian por número hasta el largo del mes más corto. |
| `SP_CRONOG_TURNO_RESTAURAR` | Deja un turno como estaba antes del último cambio (botón Deshacer). |
| `SP_CRONOG_CONCEPTO_EDITAR(id, campo, valor)` | Comportamiento de una novedad en el cronograma. T y LIB no se pueden cambiar de familia, uso ni "cuenta como trabajado". |
| `SP_CRONOG_FERIADO_EDITAR(id_evento, campo, valor)` | Carácter (inamovible, trasladable, puente, nolab) o verificado. |

En `SP_CRONOG_DIAS_GUARDAR`:
- un concepto nulo, o igual al estado base del rol (T para titular, LIB para apoyo), no guarda fila;
- las funciones de un día que no es trabajado se borran;
- solo se aceptan conceptos activos con uso `crono` y funciones del área del slot.

**Definer:** los procedimientos no tienen cláusula `DEFINER`, así que quedan a nombre de quien ejecuta el script. En desarrollo se crearon con `rrhh-fran`. En producción el script lo tiene que ejecutar el usuario `rrhh`, que es el de la conexión de la aplicación.

## 4. Rutas

Todas dentro del grupo `rrhh`. Las URL quedan en `/rrhh/cronograma/...` y los nombres en `rrhh.cronograma.*`.

| Método | Ruta | Acción | Solo administrador |
|---|---|---|---|
| GET | `/` | Pantalla | |
| GET | `/datos` | Catálogos, personal, períodos y permisos | |
| GET | `/periodos` | Períodos | |
| GET | `/grilla/{periodo}` | Grilla del mes | |
| POST | `/periodos` | Abrir mes | |
| POST | `/periodos/anio` | Abrir año | sí |
| PATCH | `/periodos/{periodo}/visible` | Mostrar u ocultar | sí |
| DELETE | `/periodos/{periodo}` | Eliminar mes vacío | sí |
| POST | `/dotacion` | Puestos y dotación mínima | |
| POST | `/slots` | Asignar persona | |
| PATCH | `/slots/{id}/persona` · `/rol` · `/mover` | Reemplazar, rol, mover | |
| DELETE | `/slots/{id}` · `/slots/{id}/dias` | Quitar, limpiar | |
| POST | `/slots/{id}/dias` | Guardar días | |
| POST | `/copiar-mes` | Copiar mes anterior | |
| POST | `/restaurar` | Deshacer | |
| PATCH | `/conceptos/{id}` | Comportamiento de una novedad | sí |
| PATCH | `/feriados/{id}` | Carácter y verificado | sí |

**Permisos.** Solo entran `Administrador/a`, `Coordinador/a` y `Coordinador/a L2`; el resto recibe 403. El administrador ve todas las áreas y el botón Configuración. Los coordinadores ven solo el área de su usuario (`users.area_id`), sin el botón Configuración, y del personal de otras áreas no reciben datos personales (ver `02-cambios.md`, "Correcciones tras el testing del sitio"). El controller rechaza con 403 cualquier escritura sobre otra área y cualquier cambio de configuración de alguien que no sea administrador.

## 5. La pantalla

La lógica es la del artefacto (`createCronogramas`), portada casi sin cambios. Cada cambio respecto del artefacto está marcado en el código con `// [BD]`.

**Datos.** Al abrir la pantalla se piden `/datos` y la grilla del mes, y se arma el objeto `DATA` del artefacto:

| En el artefacto | En la base |
|---|---|
| Área `A<id>` | `areas.ID_AREA` |
| Subárea `S<id>` | `servicios.ID_SERVICIOS`; `S0` "General" si el área no tiene servicios |
| Turno `T<id>` | `turnos_areas.id` |
| Función `F<id>` | `funciones_adicionales_area.id` |
| Persona | legajo |
| Código de concepto | código propio (T, DES, LIB, SIND) o `novedades.abreviatura`; el feriado (FER) se llama FERT como en el artefacto |

**Guardado.** Cada acción actualiza la pantalla y se guarda en el momento. Si el servidor rechaza el cambio, se muestra el motivo y se recarga el mes desde la base.

| Acción | Endpoint |
|---|---|
| Asignar o reemplazar persona | `/slots`, `/slots/{id}/persona` |
| Mover, rol, quitar, limpiar | `/slots/{id}/...` |
| Puestos y dotación mínima | `/dotacion` |
| Elegir un concepto o una función en una celda | `/slots/{id}/dias` (NOVEDAD o FUNCION) |
| Pincel arrastrando | Se guarda una sola vez al soltar el mouse (PINCEL, un registro en el log). |
| Generar rotación | ROTACION, con el detalle "6 x 1 con primer franco el día N". |
| Asignar descansos propuestos | DESCANSO |
| Copiar mes anterior | `/copiar-mes`, y se recarga la grilla. |
| Cambiar de mes | Se pide la grilla de ese mes. |

**Deshacer.** Antes de cada cambio se guarda cómo estaba el turno afectado (todos los turnos del servicio, en "Copiar mes anterior"). Deshacer manda ese estado a `/restaurar` y recarga. Guarda hasta 40 pasos, solo de la grilla. Los cambios de configuración no se deshacen.

**Configuración (solo administradores).**

| Pestaña | Qué se puede hacer |
|---|---|
| Áreas y subáreas | Solo lectura (turnos, días que operan, horas, funciones y servicios), con un botón a Parametrización. Se edita allá, para que haya un solo lugar de edición. |
| Catálogo de novedades | Familia, uso y los indicadores (trabajado, descanso, prorrateo, genera novedad, respaldo, frecuente). El nombre, la sigla, el código de liquidación y el tope se editan en Parametrización. |
| Feriados | Carácter y verificado. El alta y la baja se hacen en los eventos programados. |
| Períodos | Abrir mes, abrir año, mostrar u ocultar, eliminar un mes vacío. |

**Lo que queda para otras fases.**
- Publicar, acuse de recibo y enviar novedades: los botones están deshabilitados con el aviso "se habilitan en la fase 5".
- Tarja (cruce con el reloj): fase 4.
- Se quitó el botón de exportar JSON del prototipo.

**Integración visual.** Las variables de color del artefacto en modo claro se mapean a la paleta del sistema (`--nav-bg`, `--color-default`, `--title-color`, `--color-accent-green`, `--color-accent-red`). El encabezado del cronograma queda pegado debajo de la barra superior del sistema. El modo oscuro sigue el tema que eligió el usuario en el sistema.

## 6. Pruebas

**Procedimientos.** Se probaron llamándolos directo en desarrollo (2026-12-15), incluidos los casos de error: período duplicado, persona duplicada, día fuera del mes, concepto automático, turno o servicio de otra área, puestos por debajo de los asignados, eliminar un mes con datos.

**Controller.** Se probó como el usuario 2 contra desarrollo, en Enfermería › Tarde, 2026-12. Asignar, duplicado (422), pincel, novedad, día 32 (422), rol, mover, dotación, grilla y restaurar dieron el resultado esperado.

**Pantalla.** Se probó con los datos reales de desarrollo y la API simulada:
- carga;
- selector de personas;
- pincel arrastrando: una sola llamada;
- celda con VAC;
- deshacer: llamada a `/restaurar` con el estado anterior;
- las cuatro pestañas de Configuración y sus llamadas.

No hubo errores de JavaScript del cronograma. La página de prueba fue temporal y se borró.

**Pendiente:** recorrer la pantalla real con un usuario logueado (administrador y no administrador).

**Estado de la base después de las pruebas:** queda abierto solo el período 2026-12, sin dotaciones, slots ni días. Las pruebas dejaron filas en `log_transactions` con `modulo='CRONOGRAMA'` a nombre del usuario 2 (ids 268 a 300 aprox.). Se pueden borrar si molestan.

## 7. Observaciones sobre datos de desarrollo

- Hay dos áreas llamadas "Administración" sin servicios ni personal, además de "Administración.". Aparecen en el selector porque están activas.
- Solo las áreas 1, 3 y 4 tienen turnos cargados. En las demás, la grilla aparece vacía hasta que se carguen turnos en Parametrización.
