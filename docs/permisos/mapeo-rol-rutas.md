# Mapeo rol → rutas

Aprobado por Francisco Fernández e implementado el 2026-12-15, sobre las 493 rutas de `php artisan route:list`; al integrar el cronograma nuevo se quitó la versión anterior de `/rrhh/cronograma` y quedaron 492. Cada ruta aparece en un solo grupo.

**Al agregar una ruta nueva** hay que ponerle su control: solo con `auth`, entra cualquier usuario con sesión. Los roles están en `App\Http\Middleware\VerificarRol` (`->middleware(VerificarRol::ADMIN)`), los permisos por área o usuario en los Gates de `AppServiceProvider`, y el control de legajo en `App\Http\Middleware\VerificarAccesoLegajo`.

| Grupo | Quién entra | Cómo se aplica | Rutas |
|---|---|---|---|
| PUB | Público (sin sesión) | Sin cambios: login, alta de usuario, restaurar clave y enlaces con token | 16 |
| TODOS | Todos los usuarios con sesión | `auth` | 42 |
| PROPIO | Todos, solo con su propio legajo | `auth` + middleware `legajo:` (Gate `acceder-legajo`) | 9 |
| ADMIN | Solo Administrador/a | `rol:Administrador/a` | 161 |
| COORD | Administrador/a, Coordinador/a, Coordinador/a L2 | `rol:Administrador/a,Coordinador/a,Coordinador/a L2` | 51 |
| L2 | Administrador/a, Coordinador/a L2 | `rol:Administrador/a,Coordinador/a L2` | 9 |
| CALIDAD | Administrador/a, Supervisor/a Calidad | `rol:Administrador/a,Supervisor/a Calidad` | 25 |
| FINANZAS | Usuarios 1, 2, 5 y 6 (regla actual del menú) | Gate `acceder-finanzas` | 81 |
| COMPRAS | Todos los roles menos Colaborador/a (regla actual del menú), más las excepciones por ID | Gates `acceder-compras` y `acceder-cobranzas` | 41 |
| LINKS | Administrador/a o área 1 (Administración), excepto Colaborador/a | Gate `acceder-links` | 4 |
| GATE | Ya protegidas | Gates existentes `acceder-recepcion`, `acceder-sistemas`, `organigrama.*` y control propio de Biblioteca | 53 |

## Ítems del menú

| Ítem del menú | Quién lo ve | Grupo de sus rutas |
|---|---|---|
| RRHH: Dashboard | Administrador/a | ADMIN |
| Mi legajo | Todos | TODOS; familiares y req. alimentarios en PROPIO |
| Mi descriptivo, Mis evaluaciones | Todos | TODOS |
| Colaboradores (nómina) | Administrador/a, Coordinador/a, Coordinador/a L2 | COORD; altas, bajas, préstamos, cuentas y tramos en ADMIN |
| Descriptivos | Administrador/a, Coordinador/a, Coordinador/a L2 | COORD; alta en ADMIN |
| Evaluaciones de desempeño | Administrador/a, Coordinador/a, Coordinador/a L2 | COORD; generar período y asignar evaluador en ADMIN |
| Calendario recepción | Administrador/a, Coordinador/a L2 | L2 |
| Cronograma de trabajo (nuevo) | Administrador/a, Coordinador/a, Coordinador/a L2 | `VerificarRol::COORD` |
| Cronograma de trabajo (versión anterior), Marcaciones, Médicos, Monotributistas | Administrador/a | ADMIN |
| Votaciones | Administrador/a, Supervisor/a Calidad | CALIDAD |
| Mis novedades | Todos | TODOS; detalle de una novedad en PROPIO |
| Registro e histórico de novedades | Administrador/a, Coordinador/a, Coordinador/a L2 | COORD; liquidar en ADMIN |
| Solicitud adelanto sueldo | Todos | TODOS y PROPIO; aprobar, rechazar, depositar y exportar en ADMIN |
| Parámetros generales | Administrador/a | ADMIN |
| Calidad (toda la sección) | Administrador/a, Supervisor/a Calidad | CALIDAD |
| Links de importación | Administrador/a o área 1, excepto Colaborador/a | LINKS |
| Gestión financiera, Productos y Proveedores | Usuarios 1, 2, 5 y 6 | FINANZAS |
| Pedidos de compras (cargar y panel) | Todos menos Colaborador/a | COMPRAS |
| Cobranzas IPS | Todos menos Colaborador/a | COMPRAS |
| Recepción, Sistemas, Organigrama, Biblioteca | Gates o control propio | GATE, sin cambios |
| Administrar usuarios, Log de transacciones | Administrador/a | ADMIN |
| Inicio: avisos y eventos | Los ven todos; los publican Administrador/a y Supervisor/a Calidad | TODOS para leer, CALIDAD para escribir |

Las rutas que ninguna pantalla del menú usa (por ejemplo `rrhh/personal/listar` o `rrhh/configuraciones`) quedan en ADMIN, salvo las de tickets y otras de uso general. El cronograma nuevo (`/rrhh/cronograma`, 20 rutas) no está en los listados de abajo. Entran Administrador/a, Coordinador/a y Coordinador/a L2 (`VerificarRol::COORD`, aprobado el 2026-12-15); además, `CronogramaController` limita los cambios al área del usuario y la configuración a Administrador/a.

## Criterios aprobados

1. **Rutas sin sesión.** Las 23 rutas de `routes/core.php` marcadas "antes sin `auth`" exigen sesión.
2. **Grupo PROPIO.** Cada usuario accede solo a su legajo. Administrador/a y Coordinador/a L2 acceden a todos; Coordinador/a, a los de su área.
3. **Cuentas bancarias, préstamos y novedades del legajo.** Siguen visibles para coordinadores, pero limitadas a su área, igual que `verLegajo`. Incluye los comprobantes adjuntos a las novedades.
4. **Excepciones por ID.** Se conservan las que ya están en el código aunque el usuario sea Colaborador/a: 49 y 217 en compras, 50 y 224 en cobranzas. Esos IDs no existen en `desarrollo`, así que no se pudo ver su rol.
5. **Inicio.** `rrhh/home/dashboardDiario` queda en ADMIN, y el inicio no lo pide para los demás roles, que no ven esas tarjetas.

## PUB: Público (sin sesión)

- `GET /`
- `GET /calidad/dashboard/completo/{token}`
- `GET /calidad/dashboardCalidadPublico/{token}`
- `GET /forgotPassword`
- `POST /ingresar`
- `POST /logout`
- `POST /restaurarPassword`
- `GET /rrhh/guiaInterna/{token}`
- `GET /rrhh/obtenerColaboradoresxGrupo/{token}`
- `GET /rrhh/votacionEntrePares/{token}`
- `POST /rrhh/votaciones/emitirVoto/{token}`
- `POST /rrhh/votaciones/validarDni/{token}`
- `GET /storage/{path}`
- `GET /up`
- `GET /usuario`
- `POST /usuario/guardar`

## TODOS: Todos los usuarios con sesión

- `POST /alertas/leida` **(antes sin `auth`)**
- `POST /alertas/limpiar` **(antes sin `auth`)**
- `GET /alertas/listar` **(antes sin `auth`)**
- `GET /alertas/listarTodasAlertas` **(antes sin `auth`)**
- `POST /alertas/marcarLeidaMasivo` **(antes sin `auth`)**
- `GET /cumpleannios` **(antes sin `auth`)**
- `GET /eventosProgramados/lista` **(antes sin `auth`)**
- `GET /feriados/lista` **(antes sin `auth`)**
- `GET /index`
- `GET /notificaciones/lista` **(antes sin `auth`)**
- `GET /notificaciones/panel` **(antes sin `auth`)**
- `GET /notificaciones/ver/{id}` **(antes sin `auth`)**
- `POST /push/subscribe` **(antes sin `auth`)**
- `POST /rrhh/actualizarMiLegajo`
- `GET /rrhh/ayuda`
- `POST /rrhh/descriptivos/mi-descriptivo/aceptar`
- `GET /rrhh/descriptivos/mi-descriptivo/datos`
- `GET /rrhh/descriptivos/miDescriptivo`
- `GET /rrhh/edd/formularioEvaluacion/{id}`
- `POST /rrhh/edd/formularioEvaluacion/{id}/enviar`
- `POST /rrhh/edd/formularioEvaluacion/{id}/firmar`
- `POST /rrhh/edd/formularioEvaluacion/{id}/guardar`
- `GET /rrhh/edd/formularioEvaluacion/{id}/respuestas`
- `GET /rrhh/edd/misEvaluaciones`
- `GET /rrhh/edd/misEvaluaciones/listar`
- `GET /rrhh/geo/localidades`
- `GET /rrhh/home/misOperaciones`
- `GET /rrhh/mi-legajo/foto`
- `POST /rrhh/mi-legajo/foto/actualizar`
- `GET /rrhh/novedades/lista`
- `GET /rrhh/novedades/listarMisNovedades`
- `GET /rrhh/novedades/misNovedades`
- `GET /rrhh/obra-social/lista`
- `GET /rrhh/personal/listarSolicitudes`
- `GET /rrhh/personal/miLegajo`
- `GET /rrhh/requerimientos-alimentarios`
- `GET /rrhh/solicitudes`
- `GET /rrhh/tickets/lista`
- `POST /rrhh/tickets/registrar`
- `POST /rrhh/tickets/responder`
- `GET /rrhh/tickets/verChat`
- `GET /rrhh/verMiLegajo`

## PROPIO: Todos, solo con su propio legajo

- `GET /rrhh/novedades/verDetalleRegistroNovedad/{idRegistro}`
- `POST /rrhh/personal/agregarFamiliares`
- `POST /rrhh/personal/anularSolicitud`
- `GET /rrhh/personal/editarFamiliares`
- `GET /rrhh/personal/info/{legajo}`
- `GET /rrhh/personal/listarFamiliares`
- `POST /rrhh/personal/quitarFamiliares`
- `GET /rrhh/personal/{legajo}/req-alimenticios`
- `POST /rrhh/solicitudes/registrar`

## ADMIN: Solo Administrador/a

- `PATCH /actualizarCaracterCronoFeriado` **(antes sin `auth`)**
- `PATCH /actualizarVerificadoCronoFeriado` **(antes sin `auth`)**
- `GET /configuracion/roles/lista`
- `GET /configuracion/roles/{rolId}/permisos/{slugModulo}`
- `GET /configuracion/rolesPermisosView`
- `GET /log/listarLogTransaccional` **(antes sin `auth`)**
- `GET /log/vista` **(antes sin `auth`)**
- `POST /rrhh/abrirAnnioCronoPeriodo`
- `POST /rrhh/abrirCronoPeriodo`
- `PATCH /rrhh/actualizarCaracterCronoFeriado`
- `PATCH /rrhh/actualizarCronoCeldaNovedad`
- `PATCH /rrhh/actualizarCronoSlotFuncionDia`
- `PATCH /rrhh/actualizarVerificadoCronoFeriado`
- `GET /rrhh/administrarUsuarios`
- `PATCH /rrhh/ajustarCantidadCronoPuesto`
- `PATCH /rrhh/ajustarDotacionCronoPuesto`
- `GET /rrhh/ajustes/parametrización`
- `POST /rrhh/areas/crear`
- `DELETE /rrhh/areas/{id}`
- `POST /rrhh/asignarCronoSlot`
- `POST /rrhh/asistencia/egreso`
- `POST /rrhh/asistencia/ingreso`
- `GET /rrhh/asistencia/tarja`
- `GET /rrhh/buscarCronoEmpleados`
- `POST /rrhh/cambiarCondicionVinculo`
- `POST /rrhh/categorias/crear`
- `PUT /rrhh/categorias/{id}/campo`
- `GET /rrhh/configAreasView`
- `GET /rrhh/configCategoriasView`
- `GET /rrhh/configNovedades`
- `GET /rrhh/configRegimenesView`
- `GET /rrhh/configuraciones`
- `PUT /rrhh/contratos/editarEstadoTipoContrato`
- `PUT /rrhh/contratos/editarNombreTipoContrato`
- `GET /rrhh/contratos/obtenerTiposContratos`
- `GET /rrhh/contratos/obtenerTiposContratosActivos`
- `POST /rrhh/contratos/registrarNuevoTipoContrato`
- `GET /rrhh/controlAsistencia`
- `POST /rrhh/copiarCronoMesAnterior`
- `POST /rrhh/crearCronoPuesto`
- `DELETE /rrhh/cronoPeriodo/{periodo}`
- `PATCH /rrhh/cronoPeriodo/{periodo}/visible`
- `GET /rrhh/cronogramaAreas`
- `GET /rrhh/cronogramaTrabajo`
- `POST /rrhh/cuentas/actualizar`
- `POST /rrhh/cuentas/crear`
- `POST /rrhh/cuentas/eliminar`
- `POST /rrhh/cuentas/priorizar`
- `GET /rrhh/dashboard`
- `GET /rrhh/dashboard/adelantosPorMes`
- `GET /rrhh/dashboard/area-mas-novedades`
- `GET /rrhh/dashboard/area-menos-novedades`
- `GET /rrhh/dashboard/colaboradores-activos`
- `GET /rrhh/dashboard/colaboradores-baja`
- `GET /rrhh/dashboard/historico-colaboradores`
- `GET /rrhh/dashboard/novedades-historicos`
- `GET /rrhh/dashboard/novedades-mas-frec`
- `GET /rrhh/dashboard/novedades-menos-frec`
- `GET /rrhh/dashboard/novedades-mes-actual`
- `GET /rrhh/dashboard/novedades-por-area`
- `GET /rrhh/dashboard/novedades-por-mes`
- `GET /rrhh/dashboard/novedades-por-tipo`
- `GET /rrhh/dashboard/tasa-rotacional`
- `GET /rrhh/dashboard/top-empleados-novedades`
- `GET /rrhh/dashboard/totalAdelantosSueldos`
- `POST /rrhh/descriptivos/altaDescriptivo`
- `POST /rrhh/edd/generar`
- `GET /rrhh/edd/{id}/candidatos`
- `POST /rrhh/edd/{id}/evaluador`
- `DELETE /rrhh/eliminarCronoPuesto`
- `GET /rrhh/estados/lista`
- `POST /rrhh/funciones-adicionales/crear`
- `GET /rrhh/funcionesAdicionales/por-area/{id}`
- `PUT /rrhh/funcionesAdicionales/{id}/campo`
- `GET /rrhh/home/dashboardDiario`
- `GET /rrhh/listarCronoAreasActivas`
- `GET /rrhh/listarCronoAsignacionesDia`
- `GET /rrhh/listarCronoConflictos`
- `GET /rrhh/listarCronoFuncionesActivas/{idArea}`
- `GET /rrhh/listarCronoGrilla`
- `GET /rrhh/listarCronoNovedadesActivas`
- `GET /rrhh/listarCronoPeriodo`
- `GET /rrhh/listarCronoPeriodosVisibles`
- `GET /rrhh/listarCronoServiciosActivos/{idArea}`
- `GET /rrhh/listarCronoSlotFuncionesDia`
- `GET /rrhh/listarCronoTurnosActivos/{idArea}`
- `GET /rrhh/medicos`
- `GET /rrhh/medicos/obtenerLegajo/{idMedico}`
- `GET /rrhh/medicos/obtenerMedicos`
- `GET /rrhh/medicos/obtenerServicios`
- `PUT /rrhh/medicos/registrarNuevoMedico`
- `GET /rrhh/nominaPersonalBaja`
- `POST /rrhh/novedades/alta-novedad`
- `POST /rrhh/novedades/crear`
- `POST /rrhh/novedades/editar`
- `POST /rrhh/novedades/liquidarNovedades`
- `GET /rrhh/novedades/listarConceptos`
- `PUT /rrhh/novedades/{id}/campo`
- `GET /rrhh/obra-social/administrarObraSociales`
- `POST /rrhh/obra-social/crear`
- `POST /rrhh/obra-social/editar`
- `PUT /rrhh/obras-sociales/{id}/campo`
- `POST /rrhh/parametrizacion/editarArea`
- `GET /rrhh/parametrizacion/verArea`
- `GET /rrhh/parametrizacion/verServicio`
- `POST /rrhh/parametros/activarRegimen`
- `POST /rrhh/parametros/crearRegimen`
- `PUT /rrhh/parametros/editarHorasRegimen`
- `PUT /rrhh/parametros/editarRegimen`
- `GET /rrhh/parametros/listarRegimenesColab`
- `POST /rrhh/personal/actualizarCampoPuestoTramo`
- `POST /rrhh/personal/agregarPuestoTramo`
- `POST /rrhh/personal/alta`
- `POST /rrhh/personal/aprobarSolicitud`
- `POST /rrhh/personal/asignarPuestoTramo`
- `POST /rrhh/personal/baja/{legajo}`
- `POST /rrhh/personal/cerrarPuestoTramo`
- `POST /rrhh/personal/depositarAdelantos`
- `GET /rrhh/personal/exportarListaColabBajaDatatable`
- `POST /rrhh/personal/guardarEdicionLegajo`
- `GET /rrhh/personal/listar`
- `GET /rrhh/personal/listarPersonalBaja`
- `GET /rrhh/personal/monotributistasView`
- `GET /rrhh/personal/obtenerPersonalMonotributista`
- `POST /rrhh/personal/quitarPuestoTramo`
- `POST /rrhh/personal/rechazarSolicitud`
- `PUT /rrhh/personal/{legajo}`
- `POST /rrhh/personal/{legajo}/actualizar`
- `POST /rrhh/pintarCronoSlotRango`
- `POST /rrhh/puestos/actualizarCampoPuesto`
- `GET /rrhh/puestos/configPuestosView`
- `POST /rrhh/puestos/guardarPuesto`
- `GET /rrhh/puestos/obtenerTodosPuestos`
- `POST /rrhh/quitarCronoSlot`
- `GET /rrhh/regimenes/lista`
- `POST /rrhh/registrarPrestamo`
- `GET /rrhh/registroAsistencia`
- `GET /rrhh/registroNovedades`
- `DELETE /rrhh/servicio/{id}`
- `POST /rrhh/servicios/crear`
- `GET /rrhh/servicios/listar`
- `PUT /rrhh/servicios/{id}/campo`
- `GET /rrhh/solicitudes/exportar-excel`
- `POST /rrhh/tickets/resolver`
- `POST /rrhh/turnos/crear`
- `GET /rrhh/turnos/por-area/{id}`
- `PUT /rrhh/turnos/{id}/campo`
- `POST /rrhh/usuarios/actualizar`
- `POST /rrhh/usuarios/baja`
- `POST /rrhh/usuarios/crear`
- `GET /rrhh/usuarios/listar`
- `GET /rrhh/usuarios/obtener/{legajo}`
- `GET /rrhh/zkteco`
- `GET /rrhh/zkteco/diagnostico`
- `GET /rrhh/zkteco/marcaciones`
- `GET /rrhh/zkteco/marcaciones/exportar`
- `GET /rrhh/zkteco/probar-conexion`
- `GET /rrhh/zkteco/probar-lectura`
- `GET /rrhh/zkteco/probar-usuarios`
- `GET /rrhh/zkteco/sincronizar`
- `POST /rrhh/zkteco/sincronizar`

## COORD: Administrador/a, Coordinador/a, Coordinador/a L2

- `GET /rrhh/areas/lista`
- `GET /rrhh/categorias-empleados/lista`
- `GET /rrhh/comprobantes/{id}/ver`
- `GET /rrhh/controlNovedades`
- `GET /rrhh/convenios/lista`
- `POST /rrhh/descriptivos/cambiarEstadoDescriptivo`
- `POST /rrhh/descriptivos/editarDescriptivo`
- `POST /rrhh/descriptivos/eliminar`
- `GET /rrhh/descriptivos/exportar`
- `POST /rrhh/descriptivos/generarNuevaVersion`
- `GET /rrhh/descriptivos/index`
- `GET /rrhh/descriptivos/obtenerDescriptivos`
- `GET /rrhh/descriptivos/verDetalleDescriptivo`
- `GET /rrhh/descriptivos/{id}/pdf`
- `GET /rrhh/edd/index`
- `GET /rrhh/edd/index/listar`
- `GET /rrhh/legajo/prestamos`
- `GET /rrhh/legajo/prestamos/cuotas`
- `GET /rrhh/nomina`
- `POST /rrhh/novedades/actualizar`
- `POST /rrhh/novedades/anular`
- `GET /rrhh/novedades/exportarExcel`
- `GET /rrhh/novedades/exportarExcelHist`
- `GET /rrhh/novedades/historial/{legajo}`
- `GET /rrhh/novedades/historico`
- `GET /rrhh/novedades/historicoNovedades`
- `GET /rrhh/novedades/listarNovedadesPorArea`
- `POST /rrhh/novedades/registrar`
- `POST /rrhh/novedades/registrar-masivo`
- `GET /rrhh/novedades/selector`
- `POST /rrhh/novedades/subir-comprobante`
- `GET /rrhh/novedades/{codigo}`
- `GET /rrhh/novedades/{id}/comprobantes`
- `GET /rrhh/obra-social/{id}`
- `GET /rrhh/obtenerAreasSelector`
- `GET /rrhh/obtenerServiciosPersonal`
- `GET /rrhh/obtenerTiposContrato`
- `POST /rrhh/personal/actualizarCampoLegajo`
- `GET /rrhh/personal/cuentasBancarias`
- `GET /rrhh/personal/exportarListaColab`
- `GET /rrhh/personal/exportarListaColabDatatable`
- `GET /rrhh/personal/listarCargaMasiva`
- `GET /rrhh/personal/listarPuestosLegajo/{id_personal}`
- `GET /rrhh/personal/obtenerCategoriasActivas`
- `GET /rrhh/personal/obtenerPersonalDependencia`
- `GET /rrhh/personal/obtenerPuestoTrabajoActivos`
- `GET /rrhh/personal/obtenerRegimenesActivos`
- `GET /rrhh/personal/verLegajo`
- `GET /rrhh/personal/verNovedadesLegajo`
- `GET /rrhh/roles-empleados/por-categoria/{id}`
- `GET /rrhh/servicios-empleados/por-area/{id}`

## L2: Administrador/a, Coordinador/a L2

- `GET /rrhh/calendario-servicios`
- `GET /rrhh/calendario/colaboradores-area`
- `POST /rrhh/calendario/editarEvento`
- `POST /rrhh/calendario/eliminarEvento`
- `GET /rrhh/calendario/eventos/{idArea}`
- `POST /rrhh/calendario/guardar`
- `POST /rrhh/calendario/reporte/exportar`
- `GET /rrhh/calendario/verDetalleEvento`
- `POST /rrhh/eventos/modificar`

## CALIDAD: Administrador/a, Supervisor/a Calidad

- `POST /avisos/enviar`
- `POST /calendario/agendarEvento` **(antes sin `auth`)**
- `GET /calidad/altaDireccion/index`
- `GET /calidad/dashboard/completo`
- `GET /calidad/dashboard/resultados`
- `GET /calidad/dashboardCalidad`
- `GET /calidad/encuestas/guardia-adulto/data`
- `POST /calidad/encuestas/importar`
- `POST /calidad/encuestas/procesar`
- `GET /calidad/encuestas/resultados/{idImportacion}`
- `GET /calidad/encuestas/tipos`
- `GET /calidad/encuestasCalidad`
- `GET /calidad/respuestasEncuestas`
- `POST /eventosProgramados/editar` **(antes sin `auth`)**
- `POST /eventosProgramados/eliminar` **(antes sin `auth`)**
- `GET /eventosProgramados/verDetalle/{idEvento}` **(antes sin `auth`)**
- `POST /notificaciones/borrar` **(antes sin `auth`)**
- `POST /notificaciones/editar` **(antes sin `auth`)**
- `POST /notificaciones/publicar` **(antes sin `auth`)**
- `GET /rrhh/eventos/exportarConfirmacionesExcel`
- `GET /rrhh/listarAsistencias`
- `GET /rrhh/mejores3xGrupo`
- `GET /rrhh/obtenerRespuestas`
- `GET /rrhh/verVotaciones`
- `GET /rrhh/votaciones/resultadosxGrupo`

## FINANZAS: Usuarios 1, 2, 5 y 6 (regla actual del menú)

- `GET /administracion/analisis/comparativo-diario`
- `GET /administracion/analisis/comparativo-diario/detalle`
- `GET /administracion/analisis/flujo-fondos/detalle`
- `GET /administracion/comparativaPresupuestoView`
- `GET /administracion/comparativaView`
- `GET /administracion/comparativoSeis/detalle`
- `POST /administracion/compras/productos/crear`
- `POST /administracion/compras/productos/editar`
- `POST /administracion/compras/proveedores/crear`
- `POST /administracion/compras/proveedores/editar`
- `GET /administracion/conciliacion/data`
- `POST /administracion/conciliacion/estado-masivo`
- `POST /administracion/conciliacion/extracto/confirmar`
- `POST /administracion/conciliacion/extracto/preview`
- `POST /administracion/conciliacion/movimiento/{id}/comentario`
- `POST /administracion/conciliacion/movimiento/{id}/comprobante`
- `POST /administracion/conciliacion/movimiento/{id}/estado`
- `POST /administracion/conciliacion/pagos-honorarios/confirmar`
- `POST /administracion/conciliacion/pagos-honorarios/preview`
- `POST /administracion/conciliacion/pagos/confirmar`
- `POST /administracion/conciliacion/pagos/preview`
- `GET /administracion/conciliacionesFrances1001View`
- `GET /administracion/conciliacionesFrances986View`
- `GET /administracion/conciliacionesHomeView`
- `GET /administracion/conciliacionesMacroView`
- `GET /administracion/conciliacionesNacionView`
- `GET /administracion/flujoFondosView`
- `GET /administracion/homeAnalisisView`
- `GET /administracion/homeView`
- `GET /administracion/hoy/data`
- `GET /administracion/importMovBancariosView`
- `GET /administracion/importMovCajaView`
- `GET /administracion/importTsvView`
- `POST /administracion/importacion/bancos/confirmar`
- `POST /administracion/importacion/bancos/preview`
- `POST /administracion/importacion/caja/confirmar`
- `POST /administracion/importacion/caja/preview`
- `POST /administracion/importacion/tsv/confirmar`
- `POST /administracion/importacion/tsv/preview`
- `GET /administracion/importacionView`
- `POST /administracion/interbanking/confirmar`
- `POST /administracion/interbanking/preview`
- `GET /administracion/interbankingView`
- `GET /administracion/movimientos/data`
- `POST /administracion/movimientos/exportar-seleccionados`
- `POST /administracion/movimientos/manual`
- `POST /administracion/movimientos/masivo/duplicar`
- `POST /administracion/movimientos/masivo/eliminar`
- `POST /administracion/movimientos/masivo/estado`
- `POST /administracion/movimientos/masivo/fecha`
- `POST /administracion/movimientos/{id}/concepto`
- `POST /administracion/movimientos/{id}/cuenta`
- `POST /administracion/movimientos/{id}/duplicar`
- `POST /administracion/movimientos/{id}/eliminar`
- `POST /administracion/movimientos/{id}/estado`
- `POST /administracion/movimientos/{id}/fecha`
- `POST /administracion/movimientos/{id}/importe`
- `POST /administracion/movimientos/{id}/operacion`
- `POST /administracion/movimientos/{id}/texto`
- `GET /administracion/movimientosView`
- `GET /administracion/operacionDiaView`
- `GET /administracion/posicion/data`
- `GET /administracion/presupuestadoView`
- `GET /administracion/presupuestar`
- `POST /administracion/presupuestar/finnegans/confirmar`
- `POST /administracion/presupuestar/finnegans/preview`
- `POST /administracion/presupuestar/geclisa/confirmar`
- `POST /administracion/presupuestar/geclisa/preview`
- `GET /administracion/presupuestar/recurrentes`
- `POST /administracion/presupuestar/recurrentes`
- `POST /administracion/presupuestar/recurrentes/aplicar`
- `DELETE /administracion/presupuestar/recurrentes/{id}`
- `GET /administracion/presupuestarView`
- `GET /administracion/productosProveedoresView`
- `GET /administracion/productosView`
- `GET /administracion/proveedoresView`
- `GET /administracion/resumenAnualView`
- `GET /administracion/saldos-cuenta`
- `GET /administracion/saldos-cuenta/data`
- `POST /administracion/saldos-cuenta/eliminar`
- `POST /administracion/saldos-cuenta/guardar`

## COMPRAS: Todos los roles menos Colaborador/a (regla actual del menú)

- `POST /administracion/cambiar-periodo`
- `POST /administracion/compras/aprobar`
- `POST /administracion/compras/aprobar-gerente`
- `GET /administracion/compras/centros-costo/listar`
- `POST /administracion/compras/exportar-excel`
- `GET /administracion/compras/factura/{id}/descargar`
- `DELETE /administracion/compras/facturas/{id}`
- `POST /administracion/compras/guardar`
- `GET /administracion/compras/listar`
- `DELETE /administracion/compras/orden-compra/{id}`
- `PUT /administracion/compras/pedidos/{id}/actualizar`
- `POST /administracion/compras/pedidos/{id}/presupuestos`
- `DELETE /administracion/compras/presupuestos/{id}`
- `GET /administracion/compras/productos/listar`
- `GET /administracion/compras/proveedores/listar`
- `POST /administracion/compras/rechazar`
- `DELETE /administracion/compras/remitos/{id}`
- `GET /administracion/compras/ver/{id}`
- `GET /administracion/compras/{id}/adjuntos/{tipo?}`
- `POST /administracion/compras/{id}/factura`
- `GET /administracion/compras/{id}/facturas`
- `POST /administracion/compras/{id}/orden-compra`
- `POST /administracion/compras/{id}/remito`
- `GET /administracion/compras/{id}/remitos`
- `POST /administracion/copagos/caja`
- `GET /administracion/copagos/caja`
- `GET /administracion/copagos/cruce`
- `GET /administracion/copagos/index`
- `POST /administracion/copagos/liquidacion`
- `GET /administracion/copagos/liquidacion`
- `POST /administracion/copagos/notas`
- `POST /administracion/copagos/notas/resuelto`
- `POST /administracion/copagos/pacientes`
- `POST /administracion/copagos/pacientes/pdf`
- `POST /administracion/copagos/snapshot`
- `POST /administracion/nombre`
- `GET /administracion/obtenerValorDolarOficial`
- `GET /administracion/panelAdminView`
- `POST /administracion/pedidos/{pedido}/agregarObservaciones`
- `GET /administracion/pedidos/{pedido}/listarObservaciones`
- `GET /administracion/pedidosComprasView`

## LINKS: Administrador/a o área 1 (Administración), excepto Colaborador/a

- `POST /administracion/links/crearNuevoLinkImportacion`
- `POST /administracion/links/eliminarLinkImportacion`
- `GET /administracion/links/index`
- `GET /administracion/links/obtenerLinksImportacion`

## GATE: Ya protegidas

- `GET /biblioteca`
- `GET /biblioteca/administracion`
- `POST /biblioteca/administracion/asignaciones/{scope}/{id}`
- `GET /biblioteca/administracion/categorias-y-firmas`
- `GET /biblioteca/administracion/firmas`
- `GET /biblioteca/administracion/importar`
- `POST /biblioteca/administracion/importar`
- `GET /biblioteca/administracion/importar/{id}`
- `POST /biblioteca/administracion/importar/{id}`
- `GET /biblioteca/administracion/nuevo`
- `GET /biblioteca/administracion/sincronizacion`
- `POST /biblioteca/administracion/sincronizacion`
- `GET /biblioteca/administracion/visibilidad`
- `POST /biblioteca/administracion/visibilidad`
- `GET /biblioteca/administracion/visibilidad/estado`
- `GET /biblioteca/buscar`
- `GET /biblioteca/coleccion/{kind}`
- `GET /biblioteca/constancias/{acceptance}`
- `GET /biblioteca/control-documental`
- `POST /biblioteca/documentos`
- `GET /biblioteca/documentos/{document}`
- `GET /biblioteca/fuentes/{source}`
- `GET /biblioteca/fuentes/{source}/archivo`
- `GET /biblioteca/mi-descriptivo`
- `POST /biblioteca/mi-descriptivo/firmar`
- `GET /biblioteca/ver-como`
- `POST /biblioteca/ver-como`
- `POST /biblioteca/versiones/{version}/accion`
- `POST /biblioteca/versiones/{version}/aprobar-politica`
- `GET /biblioteca/versiones/{version}/editar`
- `GET /biblioteca/versiones/{version}/exportar/{format}`
- `GET /biblioteca/versiones/{version}/revision`
- `POST /biblioteca/versiones/{version}/revision`
- `POST /biblioteca/volver-a-mi-usuario`
- `POST /recepcion/consentimientos/editar-ingreso`
- `POST /recepcion/consentimientos/importar`
- `GET /recepcion/consentimientos/index`
- `GET /recepcion/consentimientos/listar`
- `POST /recepcion/consentimientos/marcar`
- `GET /recepcion/consentimientos/obtenerObrasSociales`
- `GET /rrhh/organigrama`
- `GET /rrhh/organigrama/datos`
- `POST /rrhh/organigrama/posiciones`
- `PUT /rrhh/organigrama/posiciones/{posicion}`
- `DELETE /rrhh/organigrama/posiciones/{posicion}`
- `GET /sistemas/certificados/index`
- `POST /sistemas/certificados/nuevoSistema`
- `GET /sistemas/certificados/obtenerDetalleCertificado`
- `GET /sistemas/certificados/obtenerEstadoMonitoreo`
- `GET /sistemas/certificados/obtenerMonitoreoSSL`
- `POST /sistemas/certificados/verificarCertificado`
- `POST /sistemas/certificados/verificarTodos`
- `GET /sistemas/traceo/index`
