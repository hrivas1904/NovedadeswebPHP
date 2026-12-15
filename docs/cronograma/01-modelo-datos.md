# Módulo Cronograma — Fase 1: modelo de datos

Fecha: 2026-12-15 · Estado: **aprobado y creado en `desarrollo`** (no en producción).

Scripts: [`sql/01_tablas.sql`](sql/01_tablas.sql) y [`sql/02_conceptos_iniciales.sql`](sql/02_conceptos_iniciales.sql).

## Registro de ejecución

| Fecha | Base | Qué se ejecutó | Resultado |
|---|---|---|---|
| 2026-12-15 | `desarrollo` (MySQL 8.0.46) | `01_tablas.sql` | 9 tablas creadas, 23 claves foráneas. |
| 2026-12-15 | `desarrollo` | `02_conceptos_iniciales.sql` | 51 conceptos: 4 estados propios y 47 novedades (34 en la grilla, 13 calculadas, 4 manuales). |
| 2026-12-15 | `desarrollo` | Abreviaturas de `novedades` | 47 completadas con `SP_EDITAR_CONCEPTO_ABREV` (el mismo procedimiento de Parametrización), registradas en `log_transactions`. Ver [02-cambios.md](02-cambios.md). |

Ejecutado con el usuario `rrhh-fran`. Para producción se corren los mismos scripts con el usuario `rrhh`.

## 1. Criterio general

- El cronograma **no crea ni duplica datos maestros**. Áreas, servicios, turnos, funciones, novedades, personal y feriados se leen de las tablas actuales.
- Las tablas `CRONOG_` guardan solo lo propio del cronograma: períodos, dotación, quién ocupa cada puesto, qué pasa cada día, y el ciclo de publicación, acuse y cierre.
- No se modifica ninguna tabla existente. No se referencia ninguna tabla de descriptivos.
- La persona se guarda con legajo e id de tramo.

## 2. De dónde sale cada dato

| Dato | Tabla | Se edita en |
|---|---|---|
| Áreas | `areas` | Parametrización |
| Servicios (las "subáreas" del artefacto) | `servicios` | Parametrización |
| Turnos, horas reales y computadas, días que opera, tolerancia | `turnos_areas` | Parametrización |
| Funciones adicionales | `funciones_adicionales_area` | Parametrización |
| Novedades (nombre, código de liquidación, unidad, tope, abreviatura) | `novedades` | Parametrización |
| Feriados | `eventos_programados` | Cronograma (carácter y verificado, como hoy) |
| Personal | `empleados`, `vinculosxpersonal`, `vinculos_dependencia` | Legajos |
| Marcas del reloj | `zkteco_marcaciones` | Reloj |
| Períodos | `CRONOG_PERIODOS` | Cronograma |
| Comportamiento de cada concepto en la grilla | `CRONOG_CONCEPTOS` | Cronograma |
| Puestos y dotación mínima por turno | `CRONOG_DOTACIONES` | Cronograma |
| Asignaciones, días y funciones | `CRONOG_SLOTS`, `CRONOG_DIAS`, `CRONOG_DIAS_FUNCIONES` | Cronograma |
| Publicación, acuses y cierre | `CRONOG_PUBLICACIONES`, `CRONOG_ACUSES`, `CRONOG_CIERRES` | Cronograma |

## 3. Tablas nuevas

```
CRONOG_PERIODOS
   └─ CRONOG_DOTACIONES   (período + área + servicio + turno)
         └─ CRONOG_SLOTS  (persona en un puesto)
               ├─ CRONOG_DIAS            (concepto de un día)
               └─ CRONOG_DIAS_FUNCIONES  (funciones de un día)
CRONOG_CONCEPTOS       (qué puede valer un día)
CRONOG_PUBLICACIONES   (versiones publicadas)
CRONOG_ACUSES          (acuse de recibo por persona)
CRONOG_CIERRES         (envío de novedades y bloqueo)
```

| Tabla | Un renglón es | Reemplaza a |
|---|---|---|
| `CRONOG_PERIODOS` | Un mes abierto. | `crono_periodos` |
| `CRONOG_CONCEPTOS` | Un valor posible de una celda y cómo se comporta. | — |
| `CRONOG_DOTACIONES` | Un turno de un servicio en un mes: cantidad de puestos y dotación mínima. | `crono_puestos` |
| `CRONOG_SLOTS` | Una persona asignada a un puesto, con su rol (titular o apoyo). | `crono_slots` |
| `CRONOG_DIAS` | Un día de una persona con un concepto distinto del estado base. | `crono_asignaciones_dia` |
| `CRONOG_DIAS_FUNCIONES` | Una función adicional de una persona en un día. | `crono_slot_funcion_dia` |
| `CRONOG_PUBLICACIONES` | Una versión publicada de un servicio en un mes. | — |
| `CRONOG_ACUSES` | El acuse de una persona sobre un servicio en un mes. | — |
| `CRONOG_CIERRES` | El envío de novedades y bloqueo de un servicio en un mes. | — |

### Diferencias con las tablas `crono_*` actuales
- **Slots solo ocupados.** Hoy se crean slots vacíos. En el modelo nuevo el slot existe cuando hay una persona; las vacantes se calculan como puestos menos slots. Es como funciona el artefacto.
- **Quitar una persona borra sus días.** Los días y funciones dependen del slot y se eliminan con él. Cambiar la persona de un puesto conserva el patrón de descansos, igual que el artefacto.
- **Estado base sin renglón.** Un titular trabaja todo día sin novedad; un apoyo está libre salvo los días marcados. Solo se guarda lo que difiere.
- **Varias funciones por día.** La tabla actual admite una sola.
- **Claves foráneas.** Las tablas actuales no tienen; las nuevas sí.
- **Auditoría.** Todas guardan quién creó o modificó, además del registro en `log_transactions`.

## 4. Conceptos del cronograma

`CRONOG_CONCEPTOS` resuelve qué puede valer una celda sin tocar `novedades`:

- **Estados propios** (sin novedad vinculada): Trabaja (`T`), Descanso semanal (`DES`), Libre (`LIB`) y Sin definir (`SIND`). Son informativos y no generan novedad de sueldo. "Trabaja" es lo que después se cruza con la tarja.
- **Novedades existentes**: una fila por cada novedad de `novedades` que el cronograma usa. Acá solo va el comportamiento (familia/color, si cuenta como trabajado, si descuenta del régimen, si pide respaldo, si es frecuente). El nombre, el código de liquidación, la unidad, el tope y la abreviatura se leen siempre de `novedades`.

La sigla que se ve en la celda es `novedades.abreviatura`. Se completaron en `desarrollo` (ver [02-cambios.md](02-cambios.md)); si una novedad no tiene abreviatura, la celda muestra las primeras letras del nombre.

### Novedades que se cargan a mano
Son 4: Anticipo de sueldo, Atención sanatorial, Título universitario y Préstamo. No tienen relación con el cronograma: se siguen cargando en el módulo de Novedades, como hoy. El cronograma no las muestra en el desplegable ni las incluye en el envío de novedades; solo las lista en Configuración para que se vea su clasificación.

### Clasificación propuesta
La tomé del catálogo del artefacto, emparejando por nombre con las novedades de la base. Está completa en `02_conceptos_iniciales.sql`.

| Uso | Cantidad | Ejemplos |
|---|---|---|
| Se asignan en la grilla | 30 | Licencia anual, Licencia por enfermedad, ART, Suspensión, Semana pasiva, Guardias extras |
| Las calcula el sistema | 13 | Feriado, Horas extras, Noche, UTI adulto/neo/pediátrica, Caja recepción |
| Se cargan a mano en Novedades | 4 | Anticipo de sueldo, Atención sanatorial, Título universitario, Préstamo |

### Novedades que no se cargan como concepto
- `Día trabajado` (DT) y `Día descanso` (DD): existen en `novedades` de `desarrollo`, creadas para el cronograma anterior. Los reemplazan los estados propios `T` y `DES`. No se tocan.
- Los tres conceptos de prueba (ID 53, 55 y 58).

### Conceptos del artefacto que no existen en la base
No se crean. Si hacen falta, se dan de alta en Parametrización y después se clasifican en el cronograma:
Feriado trabajado (`FINN_LCT_7041`), Ausente con aviso, Apercibimiento, Permiso particular - Facturación, Permiso judicial, Horas extras Coordinación, Adicional hs UTI - Limpieza, Unid. hs Quirófano - Limpieza, Fidelidad - Caja, Cambio de obra social, Cambio de régimen.

El artefacto genera "Feriado trabajado" automáticamente. Como ese concepto no existe, la propuesta lo vincula a la novedad `Feriado` (ID 18). A confirmar en la fase 5.

## 5. Configuración del cronograma

Un solo lugar para editar cada cosa:

| Pestaña del artefacto | En el sistema |
|---|---|
| Áreas y subáreas | **Solo lectura.** Muestra áreas, servicios, turnos y funciones existentes, con un enlace a Parametrización para editarlos. |
| Catálogo de novedades | Lista las novedades existentes. **Se edita solo el comportamiento en la grilla** (familia, trabajado, descanso, régimen, respaldo, frecuente). Alta, nombre, código y tope: en Parametrización. |
| Feriados | Como hoy: lista `eventos_programados` y permite cambiar carácter y verificado. |
| Períodos | Editable: abrir mes, abrir año, visible, eliminar si está vacío. |

Motivo: si turnos y funciones se editaran en dos pantallas habría dos caminos de escritura sobre las mismas tablas, con validaciones y registros de log distintos.

**Permisos:** el botón Configuración del cronograma solo se muestra al rol `Administrador/a`; para el resto de los roles queda oculto, y las rutas que guardan cambios de configuración también validan el rol en el servidor. Los roles se administran en `/rrhh/administrarUsuarios`.

## 6. Deshacer

En el artefacto, Deshacer revierte cualquier cambio porque todo está en memoria. Con datos guardados en la base:

- Deshace las operaciones de la grilla hechas **en la sesión actual**: novedad de un día, pincel, rotación de francos, asignar, quitar o cambiar persona, puestos y dotación. Hasta 40 pasos, como el artefacto.
- Cada deshacer es una operación nueva que queda registrada en el log.
- No deshace: publicar, enviar novedades ni cambios de Configuración.
- Al recargar la página se pierde la pila de deshacer; los datos quedan guardados.

No necesita tabla propia.

## 7. Puntos abiertos

1. ~~Claves foráneas hacia tablas actuales.~~ Aprobadas: no se puede eliminar un servicio, turno o función usado en un cronograma (se puede desactivar).
2. **Tolerancia de egreso.** El artefacto la tiene por área; `turnos_areas` solo tiene tolerancia de ingreso. Propuesta: usar la de ingreso también para el egreso hasta que se defina.
3. **Turno "Rotador / apoyo" sin horario.** `turnos_areas` admite horario vacío, pero hay que verificar que el formulario de Parametrización lo permita.
4. **Qué ve el personal al publicar.** `CRONOG_PUBLICACIONES.contenido` guarda la foto de cada versión para que el colaborador vea lo publicado y no el borrador. La pantalla del colaborador no está en el artefacto: se define en la fase 5.
5. **Destino de "Enviar novedades".** Las novedades de sueldo actuales se guardan en `novedadxempleados`. El detalle de qué se inserta ahí se diseña en la fase 5, después de revisar ese módulo.
6. **IDs de novedades en producción.** La carga inicial usa los `ID_NOVEDAD` de `desarrollo`; hay que verificarlos contra producción antes del pase.

## 8. Plan de fases actualizado

| Fase | Contenido | Estado |
|---|---|---|
| 0. Relevamiento | Análisis de lo existente y del artefacto. | Completa |
| 1. Modelo de datos | Tablas `CRONOG_` y conceptos iniciales. | Completa en `desarrollo` |
| 2. Base y grilla | Crear tablas y `SP_CRONOG_`; controller, rutas con prefijo `cronograma`; vista, JS y CSS portados del HTML del artefacto; grilla con columna fija, selector de persona, novedad por día, funciones, pincel, puestos y dotación, copiar mes, períodos. | Pendiente |
| 3. Controles e indicadores | Los 8 indicadores, paneles inferiores, doble asignación, descanso de 12 h, descanso semanal con propuesta, rotación de francos, revisión previa, deshacer. | Pendiente |
| 4. Vistas de análisis | Detalle de la persona, tablero del día, equidad, cruce con el reloj, PDF, CSV, tema oscuro. | Pendiente |
| 5. Ciclo del mes | Publicar y versiones, acuse de recibo, cierre del mes, envío de novedades a sueldos, datos de descriptivo del colaborador. | Pendiente |
| 6. Cierre | Pruebas, permisos, retiro de `crono_*`, `SP_CRONO_*` y archivos viejos, documentación final. | Pendiente |
