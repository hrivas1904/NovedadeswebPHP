# Módulo Cronograma — Registro de cambios

Cambios hechos fuera de las tablas `CRONOG_`, sobre funcionalidades existentes del sistema.

## 2026-12-15 · Abreviaturas de novedades

**Qué:** se completó `novedades.abreviatura` en `desarrollo` para las 47 novedades que no la tenían. Es la sigla que muestra cada celda del cronograma.

**Cómo:** con `SP_EDITAR_CONCEPTO_ABREV`, el mismo procedimiento que usa la pantalla de Parametrización, con el usuario Francisco Fernández (id 2). Cada cambio quedó en `log_transactions`. No se crearon novedades ni se cambió la estructura de la tabla. Se respetaron las que ya tenían abreviatura (ART, PRE, ABR).

**Pendiente para producción:** las abreviaturas son datos, no código. Hay que cargarlas en producción desde Parametrización o repitiendo la llamada al procedimiento, verificando antes que los ID coincidan.

| ID | Novedad | Abreviatura |
|---|---|---|
| 2 | Ausencia injustifica | AUSI |
| 3 | Licencia anual | VAC |
| 4 | Licencia profiláctica | LPRO |
| 5 | Licencia por maternidad | LMTR |
| 6 | Licencia por paternidad | LPAT |
| 7 | Licencia por matrimonio | LMAT |
| 8 | Licencia por mudanza | LMUD |
| 9 | Licencia por estudio | LEST |
| 10 | Licencia por enfermedad | LENF |
| 11 | Licencia por familiar enfermo | LFAM |
| 13 | Licencia especial | LESP |
| 14 | Suspensión | SUSP |
| 15 | Reserva empleo | RESE |
| 16 | Horas extras 50% | HE50 |
| 17 | Horas extras 100% | HE100 |
| 18 | Feriado | FER |
| 20 | Adicional administrativo | ADMI |
| 21 | Anticipo de sueldo | ANTI |
| 22 | Noche | ADNO |
| 23 | Unidad Terapia Intensiva | UTI |
| 29 | Licencia por fallecimiento cónyuge | LFA1 |
| 30 | Licencia por fallecimiento padres, hijos y/o hermanos a cargo | LFA2 |
| 31 | Licencia por fallecimiento abuelos, hermanos y/o nietos | LFA3 |
| 32 | Licencia por fallecimiento tío, suegro, yerno, cuñado | LFA4 |
| 33 | Licencia por casamiento hijos | LCAS |
| 34 | Caja recepción | CAJA |
| 35 | Noche recepción | NREC |
| 36 | Semana pasiva | SEMP |
| 37 | Atención sanatorial | ATSA |
| 38 | Titulo universitario | TITU |
| 39 | Noche regimen | NREG |
| 40 | Horas extras | HEXT |
| 41 | UTI adulto | UTIA |
| 42 | UTI neo | UTIN |
| 43 | UTI pediátrica | UTIP |
| 44 | Quirófano | QUIR |
| 45 | Guardias extras | GEXT |
| 46 | Semana pasiva mantenimiento | SEPM |
| 47 | Semana pasiva hemodinamia | SEPH |
| 48 | Semana pasiva rayos | SEPR |
| 49 | Hora activa rayos | HARY |
| 50 | Hora pasiva rayos | HPRY |
| 51 | Estudio hemodinamia | HEMO |
| 52 | Dia Descuento Autorizado | DDA |
| 54 | Colaborador de baja | BAJA |
| 56 | Día trabajado | DT |
| 57 | Día descanso | DD |

Quedaron sin abreviatura los dos conceptos de prueba (ID 53 y 55).

Las siglas son las del artefacto donde había equivalente. Se eligieron nuevas para FER, HE50, HE100, CAJA y SEPM (en el artefacto, el código de "Semana pasiva mantenimiento" figuraba como "Guardia pasiva mantenimiento", GPMA).

## 2026-12-15 · Columna Abreviatura en Parametrización

**Qué:** en Parametrización › Catálogo novedades, la columna ABREVIATURA pasó a estar a la derecha de NOVEDAD.

**Archivos:**
- `resources/views/novedades/configNovedades.blade.php`: orden de los encabezados.
- `public/js/ajustes/parametrizacionNovedades.js`: orden de las columnas del DataTable.

No cambia el comportamiento: la edición identifica el campo por `data-campo`, no por la posición de la columna.

## 2026-12-15 · Fase 2: procedimientos, controller y pantalla

**Qué:** primera versión usable del módulo nuevo sobre las tablas `CRONOG_*`. El detalle está en `03-fase2-pantalla.md`.

**Archivos nuevos:**
- `docs/cronograma/sql/03_procedimientos.sql`: 32 procedimientos `SP_CRONOG_*`, ejecutados en desarrollo.
- `app/Http/Controllers/RRHH/Cronograma/CronogramaController.php`
- `resources/views/cronograma/index.blade.php`
- `public/css/cronograma/cronograma.css`
- `public/js/cronograma/cronograma.js`

**Archivos modificados:**
- `routes/rrhh.php`:
  - se agregó el `use` de `CronogramaController` (con el alias `CronogramaNuevoController`) y el grupo `Route::prefix('cronograma')->name('cronograma.')` con 20 rutas;
  - el bloque de rutas viejo queda marcado "versión anterior, se retira en la fase 6".

**No se tocó:** las tablas `crono_*`, los `SP_CRONO_*`, la pantalla vieja, el enlace del menú (en ese momento seguía apuntando a la pantalla vieja; se cambió después, ver la entrada siguiente) ni nada de descriptivos de puestos.

**Para producción:**
- ejecutar `01_tablas.sql`, `02_conceptos_iniciales.sql` y `03_procedimientos.sql` con el usuario `rrhh`, porque los procedimientos quedan a nombre de quien los crea;
- cargar las abreviaturas de las novedades.

## 2026-12-15 · Enlace del menú a la pantalla nueva

**Qué:** el ítem "Cronograma de trabajo" del menú lateral ahora abre la pantalla nueva (`rrhh.cronograma.index`, `/rrhh/cronograma`) en vez de la vieja (`rrhh.cronogramaTrabajo`). Lo autorizó Francisco Fernández.

**Archivo:** `resources/views/layouts/app.blade.php`. Solo se cambió el nombre de la ruta del enlace.

**Sin cambios:**
- El ítem sigue visible solo para el rol Administrador/a, igual que antes.
- La pantalla vieja sigue accesible por su URL hasta la fase 6.

## 2026-12-15 · Correcciones tras el testing del sitio

**1. Choque de rutas.** `GET /rrhh/cronograma` ya existía como la ruta vieja `rrhh.cronogramaPersonal` (`PersonalController::cronogramaPersonal`), y la ruta nueva la pisaba.
- Se quitó la ruta vieja de `routes/rrhh.php`.
- No se usaba en ningún lado y su vista (`personal.cronogramaPersonal`) no existe.
- El método del controller viejo queda sin ruta; se retira en la fase 6.

**2. Acceso al módulo.** Antes podía entrar cualquier usuario logueado. Ahora (`CronogramaController`, middleware propio vía `HasMiddleware`):
- solo entran los roles `Administrador/a`, `Coordinador/a` y `Coordinador/a L2`;
- el resto recibe 403 con "No tenés acceso al cronograma de trabajo.", tanto en la pantalla como en todos los endpoints.

**3. Datos de personal.** Para quien no es administrador, `/datos` sigue mandando a todo el personal, porque hace falta para elegir apoyos de otras áreas y para detectar dobles asignaciones. Pero de las personas de otras áreas va con estos campos vacíos: fecha de nacimiento, género, título, convenio, coordinador, ingreso, fin del período de prueba y egreso. Del personal de su área llega todo, para la ficha de la persona.

**Prueba (desarrollo):**

| Usuario | Pantalla | `/datos` |
|---|---|---|
| Administrador/a (id 2) | 200, con Configuración | 230 personas, todas con datos completos |
| Coordinador/a (id 4, Enfermería) | 200, sin Configuración | 90 personas de Enfermería con datos completos; 140 de otras áreas sin datos personales |
| Colaborador/a (id 23) | 403 | 403 (también la grilla) |

**Pendiente:** el ítem del menú sigue visible solo para Administrador/a. Para que los coordinadores lleguen desde el menú hay que ampliar esa condición en `layouts/app.blade.php`, lo que queda para la revisión de permisos por rol del sitio.
