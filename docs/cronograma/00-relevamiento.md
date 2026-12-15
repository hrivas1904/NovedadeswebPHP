# Módulo Cronograma — Fase 0: relevamiento

Fecha: 2026-12-15 · Rama: `franTest141226-Crono` · Base analizada: `desarrollo`

Este documento registra qué existe hoy, qué propone el artefacto y qué diferencias hay entre ambos.
No describe cambios hechos: en la fase 0 no se modificó código ni base de datos.

## 1. Fuentes analizadas

| Fuente | Qué es |
|---|---|
| `HP3C_Prototipo_Cronograma_Web.html` | Prototipo completo en JavaScript puro (2.294 líneas, datos embebidos). |
| `HP3C_Cronogramas.jsx` | El mismo prototipo envuelto como componente React (2.393 líneas). |
| `hp3c-payload.json` | Datos de ejemplo: áreas, turnos, novedades, feriados, personal y cronograma. |
| `hp3c-tarja.json` | Marcas del reloj de julio 2026 (Enfermería). |
| `SP_CRONO_export.sql` | Los 25 procedimientos `SP_CRONO_*` actuales. |
| Código del repo | `CronogramaController`, vista `calendarios/cronogramaTrabajo`, JS en `public/js/calendario`, rutas en `routes/rrhh.php`. |

El HTML y el JSX tienen las mismas 103 funciones de negocio y la misma barra de botones. El JSX solo agrega
el envoltorio de React (6 funciones). El sistema no usa React, así que la base para portar es el HTML.

## 2. Lo que existe hoy en el sistema

### Código
- `app/Http/Controllers/RRHH/CronogramaController.php`: períodos, grilla, puestos, slots, celda, funciones por día, pincel, copiar mes y conflictos.
- `resources/views/calendarios/cronogramaTrabajo.blade.php` y 10 archivos en `public/js/calendario` (se excluye `calendarioServicio.js`, que es de otra funcionalidad).
- Rutas en `routes/rrhh.php`, bloque "CRONOGRAMAS DE TRABAJO".

### Defectos conocidos del módulo actual
- Tres rutas apuntan a métodos inexistentes en `CronogramaController`: `viewCronogramaAreas`, `actualizarCaracterCronoFeriado`, `actualizarVerificadoCronoFeriado`.
- Al entrar a la pantalla aparece "DataTables warning: table id=tbRepartosTurnos - Ajax error". Causa: `cronogramaEquidad.js` pide `/rrhh/personal/listarColaboradoresDatatable` y esa ruta no existe.
- Botones sin funcionalidad: Publicar, Enviar novedades, Acuse de recibo, Deshacer, Cierre del mes, Exportar. `cronogramaDiario.js` y `cronogramaEquidad.js` son esqueletos.

### Base de datos
- Tablas `crono_periodos`, `crono_puestos`, `crono_slots`, `crono_asignaciones_dia`, `crono_slot_funcion_dia` (sin claves foráneas, solo datos de prueba).
- 25 procedimientos `SP_CRONO_*`. Ninguno registra en `log_transactions`.
- Defectos de los SP: eliminaciones que dejan datos huérfanos; quitar una persona no limpia sus días; asignar no valida nada; el ciclo de publicación no está modelado; los conflictos solo miran el área filtrada y el mes en curso.

## 3. Lo que propone el artefacto

### Modelo de datos
```
período (AAAA-MM)
 └─ área
     └─ subárea
         └─ turno ── puestos, dotación mínima
             └─ slot (puesto ocupado) ── persona, rol (titular | apoyo)
                 ├─ novedades por día   (un código por día)
                 └─ funciones por día   (varias por día)
```
- Estado por defecto de un día sin novedad: titular = "Trabaja el turno" (`T`); apoyo = "Libre" (`LIB`).
- Publicación, acuse y cierre se llevan por período + área + subárea.

### Pantallas y acciones
| Pantalla | Qué hace |
|---|---|
| Barra superior | Período (anterior/siguiente), área, servicio (incluye "Todos los servicios"), estado de publicación, Publicar, Acuse de recibo, Enviar novedades. |
| Barra de acciones | Configuración, Copiar mes anterior, Pincel, Deshacer, buscador, Tarja, Día, Equidad, Cierre del mes, PDF/Imprimir, tema oscuro, exportar JSON y CSV. |
| Indicadores (8) | Puestos definidos, turnos asignados, descansos, funciones, días bajo dotación, personas sin descanso semanal, días sin definir, doble asignación. Al hacer clic resaltan la grilla o abren el detalle. |
| Grilla | Por turno: puestos y dotación mínima con +/−; por puesto: persona, rol, subir/bajar, rotación de francos, cambiar persona, limpiar, quitar; por día: novedad y funciones; fila de cobertura contra el mínimo; totales por persona. |
| Popover de celda | Novedades frecuentes, "ver todas" por familia, y funciones adicionales (varias). |
| Pincel | Elegir novedad y funciones y arrastrar sobre la grilla. |
| Rotación de francos | Ciclos 6x1, 5x2, 4x1, 3x1, 2x2, 7x2 o personalizado; respeta o sobrescribe lo cargado. |
| Selector de persona | Búsqueda por nombre o legajo, filtro por área, "solo sin asignar", aviso si ya está asignada en otro lugar. |
| Configuración | 4 pestañas: Áreas y subáreas (turnos, tolerancias, funciones, subáreas), Catálogo de novedades, Feriados, Períodos. |
| Vista de una persona | Mes completo, horas, nocturnidad, fin de semana, feriados, vacaciones según antigüedad. |
| Tablero del día | Cobertura por turno de un día y marcas del reloj. |
| Equidad | Reparto de turnos, fines de semana y feriados entre personas. |
| Cierre del mes | 4 pestañas: Novedades a liquidar, Horas y adicionales al régimen, Puntualidad, Noche y UTI. Exporta CSV. |
| Revisión previa | Lista de controles antes de publicar (permite publicar igual). |
| Paneles inferiores | Cruce con el reloj y publicación; Cobertura y puestos; Personas y cumplimiento. |
| PDF / Imprimir | Hoja imprimible del cronograma. |

### Reglas de negocio que calcula
- Doble asignación entre todas las áreas.
- Descanso menor a 12 horas entre turnos (art. 197 LCT).
- Siete días corridos sin descanso (art. 204 LCT), con propuesta automática de francos.
- Cobertura contra dotación mínima, solo los días en que el turno opera.
- Cruce con el reloj: entrada, salida, tardanza y retiro anticipado con tolerancias.
- Novedades a liquidar: feriado trabajado, adicional UTI, nocturnidad, adicionales por función (días u horas), horas adicionales al régimen por semana.
- Cumpleaños y vencimiento del período de prueba.

## 4. Cruce artefacto ↔ base existente

| Dato del artefacto | Existe en la base | Situación |
|---|---|---|
| Áreas (12) | `areas` (18 activas) | Se reutiliza. La base tiene duplicados (3 "Administración", 3 "rse") y áreas que el artefacto no trae (Hemodinamia, RSE). |
| Subáreas (ej. Enfermería: 12) | `servicios` (Enfermería: 9) | **No coinciden.** Ver decisión 1. |
| Turnos por área | `turnos_areas` (6 filas) | Se reutiliza. Ya tiene horas reales, horas computadas, días que opera y tolerancia de ingreso. Falta tolerancia de egreso. Solo 3 áreas tienen turnos cargados. |
| Funciones por área | `funciones_adicionales_area` (2 filas, de prueba) | Se reutiliza. El código de liquidación y la unidad salen de la novedad vinculada. |
| Catálogo de novedades (57) | `novedades` (52) | Parcial. La base tiene código de liquidación, nombre, unidad, tope y abreviatura. **Faltan** familia, uso, trabajado, descanso, prorrateo, respaldo y frecuente. Ver decisión 2. |
| Feriados | `eventos_programados` | Se reutiliza. Ya tiene `caracter` y `verificado`. |
| Personal | `empleados`, `vinculosxpersonal`, `vinculos_dependencia`, `puestosxtramos` | Se reutiliza. Están todos los campos que usa el artefacto (régimen, noche, UTI, convenio, coordinador, fin de prueba, nacimiento, ingreso). |
| Marcas del reloj | `zkteco_marcaciones` | Se reutiliza (en `desarrollo` hay pocas filas). |
| Períodos | `crono_periodos` | Tabla nueva `CRONOG_`. |
| Puestos, dotación, slots, días | `crono_*` | Tablas nuevas `CRONOG_`. El artefacto admite varias funciones por día; la tabla vieja admite una. |
| Publicación, versiones, acuses, cierre | — | No existe. Tablas nuevas `CRONOG_`. |
| Descriptivos, tramos | `descriptivo_versiones`, `aceptacionesxcolaboradores`, `puestosxtramos` | Solo lectura. El artefacto no los usa; se suman como información del colaborador asignado. |

### Subáreas del artefacto frente a servicios de la base (Enfermería)
| Artefacto | Base (`servicios`) |
|---|---|
| Nursey | ENFERMERA/O - NURSERY |
| UTI - Neo | ENFERMERA/O - UTI NEO |
| UTI - Pediatría | ENFERMERA/O - UTI PEDIATRICA |
| UTI Adulto | ENFERMERA/O - UTI ADULTO |
| Guardia | ENFERMERA/O - GUARDIA |
| Auxiliar de Transporte | ENFERMERA/O - AUX. DE TRANSPORTE |
| Internación Estandar Piso 1, Piso 2, Desing PB, Desing 1, Desing 2, Desing 3 | ENFERMERA/O - INTERNACION (un solo servicio) |
| — | ENFERMERA/O - COORDINACION |
| — | ENFERMERA/O - QUIMIOTERAPIA |

## 5. Decisiones tomadas

- Prefijos: tablas `CRONOG_`, procedimientos `SP_CRONOG_`.
- Carpetas: `resources/views/cronograma`, `public/js/cronograma`, `public/css/cronograma`.
- Archivos en `/Services`, `/Providers`, `/Support`: prefijo `Cronograma`.
- Rutas bajo `Route::prefix('cronograma')->name('cronograma.')` en `routes/rrhh.php`.
- Tablas y SP de descriptivos: no se modifican.
- Tablas nuevas, sin migrar los datos de prueba de `crono_*`.
- La persona se guarda con legajo e id de tramo.
- Los SP se crean en `desarrollo` con el usuario `rrhh-fran`; los `.sql` versionados llevan `DEFINER=rrhh@%` y se recrean con `rrhh` antes de producción.
- Log: toda escritura llama a `SP_REGISTRAR_LOG` con módulo `CRONOGRAMA`, un registro por operación, descripción con `CONCAT_WS()` e identificando al usuario por `users.name` y `users.surname`. Formato: "Francisco Fernandez pintó el rango 2026-12-01 al 2026-12-15 del slot 42 con la novedad DT, del area X, del turno X, del colaborador X."
- El artefacto manda en lo visual y funcional; los datos maestros salen de las tablas existentes.

## 6. Decisiones tomadas tras el relevamiento (2026-12-15)

1. **Subáreas:** se usan los servicios de la base (`servicios`). Lo del artefacto era simulación.
2. **Novedades:** se usan las de la base (`novedades`). "Trabaja" no es novedad de sueldo: es informativo y se vincula a la tarja.
3. **Configuración:** los datos maestros provienen de Parametrización (`/rrhh/ajustes/parametrización`). Se centraliza la edición ahí; el cronograma los muestra.
4. **Estética:** encabezado, menú y paleta del sistema. Se conserva todo el comportamiento del artefacto: columna de colaborador fija con desplazamiento de fechas, barra del servicio, detalle al hacer clic en el colaborador, indicadores.
5. **Deshacer:** a criterio del desarrollo; se limita a operaciones de la grilla de la sesión actual.
6. **Prototipo:** se mantiene el tema oscuro; se quitan exportar JSON y los textos de "datos de prueba".
7. **Datos de `desarrollo`:** es base de prueba. No se corrigen áreas duplicadas; se cargan turnos a medida que se prueba.

El modelo de datos resultante está en [01-modelo-datos.md](01-modelo-datos.md).
