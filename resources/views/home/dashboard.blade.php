@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
<link rel="stylesheet" href="{{ asset('css/dashboard-rrhh.css') }}?v=4">

<div class="container-fluid dashboard-container dash">

    {{-- ============================ ENCABEZADO + FILTROS ============================ --}}
    <div class="dash-filtros mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h4 class="dash-titulo mb-1">Panel de Recursos Humanos</h4>
                <div id="lblComparacion" class="dash-subtitulo">—</div>
            </div>
            <div class="d-flex gap-2 dash-acciones">
                <button id="btnExportarPDF" class="btn btn-dash-accion" title="Exportar PDF">
                    <i class="fa-solid fa-file-pdf"></i><span class="d-none d-md-inline ms-2">PDF</span>
                </button>
                <button id="btnImprimirDashboard" class="btn btn-dash-accion" title="Imprimir">
                    <i class="fa-solid fa-print"></i><span class="d-none d-md-inline ms-2">Imprimir</span>
                </button>
            </div>
        </div>

        <div class="row g-3 align-items-end">
            <div class="col-12 col-xxl-5">
                <div class="dash-filtro-label">Período</div>
                <div id="grupoPresets" class="dash-segmentado">
                    <button type="button" class="btn-preset" data-preset="mes">Este mes</button>
                    <button type="button" class="btn-preset" data-preset="mesAnterior">Mes anterior</button>
                    <button type="button" class="btn-preset" data-preset="trimestre">Últimos 3 meses</button>
                    <button type="button" class="btn-preset" data-preset="anio">Este año</button>
                    <button type="button" class="btn-preset" data-preset="todo">Todo</button>
                </div>
            </div>

            <div class="col-12 col-md-4 col-xxl-3">
                <div class="dash-filtro-label">Área</div>
                <select id="filtroArea" class="form-select">
                    <option value="">Todas las áreas</option>
                </select>
            </div>

            <div class="col-6 col-md-4 col-xxl-2">
                <div class="dash-filtro-label">Desde</div>
                <input type="text" id="filtroDesde" class="form-control" placeholder="dd/mm/aaaa" />
            </div>

            <div class="col-6 col-md-4 col-xxl-2">
                <div class="dash-filtro-label">Hasta</div>
                <input type="text" id="filtroHasta" class="form-control" placeholder="dd/mm/aaaa" />
            </div>
        </div>
    </div>

    {{-- ============================ DOTACIÓN ============================ --}}
    <div class="dash-seccion"><i class="fa-solid fa-users"></i> Dotación</div>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-4 col-xxl">
            <div class="dash-kpi">
                <div class="dash-kpi-icono tono-azul"><i class="fa-solid fa-user-check"></i></div>
                <div class="dash-kpi-cuerpo">
                    <div class="dash-kpi-label">Activos al cierre</div>
                    <div id="kpiEmpleadosActivos" class="dash-kpi-valor">—</div>
                    <div id="deltaActivos" class="kpi-delta"></div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4 col-xxl">
            <div class="dash-kpi">
                <div class="dash-kpi-icono tono-verde"><i class="fa-solid fa-user-plus"></i></div>
                <div class="dash-kpi-cuerpo">
                    <div class="dash-kpi-label">Altas del período</div>
                    <div id="kpiAltas" class="dash-kpi-valor">—</div>
                    <div id="deltaAltas" class="kpi-delta"></div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4 col-xxl">
            <div class="dash-kpi">
                <div class="dash-kpi-icono tono-rojo"><i class="fa-solid fa-user-minus"></i></div>
                <div class="dash-kpi-cuerpo">
                    <div class="dash-kpi-label">Bajas del período</div>
                    <div id="kpiEmpleadosBaja" class="dash-kpi-valor">—</div>
                    <div id="deltaBajas" class="kpi-delta"></div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-6 col-xxl">
            <div class="dash-kpi">
                <div class="dash-kpi-icono tono-ambar"><i class="fa-solid fa-arrows-rotate"></i></div>
                <div class="dash-kpi-cuerpo">
                    <div class="dash-kpi-label">Rotación del período</div>
                    <div id="kpiTasaRotacional" class="dash-kpi-valor">—</div>
                    <div id="deltaRotacion" class="kpi-delta"></div>
                </div>
            </div>
        </div>

        <div class="col-sm-12 col-lg-6 col-xxl">
            <div class="dash-kpi">
                <div class="dash-kpi-icono tono-gris"><i class="fa-solid fa-id-card"></i></div>
                <div class="dash-kpi-cuerpo">
                    <div class="dash-kpi-label">Total histórico</div>
                    <div id="kpiEmpleadosHistoricos" class="dash-kpi-valor">—</div>
                    <div class="dash-kpi-nota">Personas con vínculo de dependencia</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================ NOVEDADES ============================ --}}
    <div class="dash-seccion"><i class="fa-solid fa-clipboard-list"></i> Novedades</div>
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="dash-kpi">
                <div class="dash-kpi-icono tono-azul"><i class="fa-solid fa-clipboard-list"></i></div>
                <div class="dash-kpi-cuerpo">
                    <div class="dash-kpi-label">Novedades del período</div>
                    <div id="kpiTotalNovedades" class="dash-kpi-valor">—</div>
                    <div id="deltaNovedades" class="kpi-delta"></div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="dash-kpi">
                <div class="dash-kpi-icono tono-celeste"><i class="fa-solid fa-calendar-day"></i></div>
                <div class="dash-kpi-cuerpo">
                    <div class="dash-kpi-label">Mes en curso</div>
                    <div id="kpiNovedadesMes" class="dash-kpi-valor">—</div>
                    <div class="dash-kpi-nota">Del 1° a hoy</div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="dash-card dash-destacados h-100">
                <div class="dash-destacado">
                    <div class="dash-destacado-label"><i class="fa-solid fa-arrow-trend-up"></i> Más frecuente</div>
                    <div id="kpiNovedadMasFrecuente" class="dash-destacado-valor">—</div>
                    <div id="kpiNovedadMasFrecuenteCantidad" class="dash-destacado-nota">—</div>
                </div>
                <div class="dash-destacado">
                    <div class="dash-destacado-label"><i class="fa-solid fa-arrow-trend-down"></i> Menos frecuente</div>
                    <div id="kpiNovedadMenosFrecuente" class="dash-destacado-valor">—</div>
                    <div id="kpiNovedadMenosFrecuenteCantidad" class="dash-destacado-nota">—</div>
                </div>
                <div class="dash-destacado">
                    <div class="dash-destacado-label"><i class="fa-solid fa-building"></i> Área con más</div>
                    <div id="kpiAreaMasNovedades" class="dash-destacado-valor">—</div>
                    <div id="kpiAreaMasNovedadesDetalle" class="dash-destacado-nota">—</div>
                </div>
                <div class="dash-destacado">
                    <div class="dash-destacado-label"><i class="fa-regular fa-building"></i> Área con menos</div>
                    <div id="kpiAreaMenosNovedades" class="dash-destacado-valor">—</div>
                    <div id="kpiAreaMenosNovedadesDetalle" class="dash-destacado-nota">—</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        {{-- Por tipo: gráfico / tabla --}}
        <div class="col-xl-6">
            <div class="dash-card h-100">
                <div class="dash-card-header">
                    <div>
                        <div class="dash-card-titulo">Novedades por tipo</div>
                        <div class="dash-card-sub">Los 10 más frecuentes · el resto en "Otros"</div>
                    </div>
                    <div class="dash-vista" data-grupo="tipo">
                        <button type="button" class="btn-vista active" data-vista="grafico" title="Gráfico"><i class="fa-solid fa-chart-bar"></i></button>
                        <button type="button" class="btn-vista" data-vista="tabla" title="Tabla"><i class="fa-solid fa-table-list"></i></button>
                    </div>
                </div>
                <div class="dash-card-body">
                    <div class="dash-panel" data-grupo="tipo" data-vista="grafico">
                        <div class="chart-wrap" style="height:340px">
                            <canvas id="chartNovedadesTipo"></canvas>
                            <div class="chart-vacio"><i class="fa-regular fa-folder-open"></i> Sin datos para el período</div>
                        </div>
                    </div>
                    <div class="dash-panel d-none" data-grupo="tipo" data-vista="tabla">
                        <div class="dash-tabla-scroll">
                            <table id="tblNovedadesTipo" class="table table-sm align-middle mb-0 w-100">
                                <thead>
                                    <tr>
                                        <th>Tipo</th>
                                        <th class="text-end">Cantidad</th>
                                        <th class="text-end">%</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Por área: gráfico / tabla --}}
        <div class="col-xl-6">
            <div class="dash-card h-100">
                <div class="dash-card-header">
                    <div>
                        <div class="dash-card-titulo">Novedades por área</div>
                        <div class="dash-card-sub">Según el puesto vigente a la fecha de cada novedad</div>
                    </div>
                    <div class="dash-vista" data-grupo="area">
                        <button type="button" class="btn-vista active" data-vista="grafico" title="Gráfico"><i class="fa-solid fa-chart-bar"></i></button>
                        <button type="button" class="btn-vista" data-vista="tabla" title="Tabla"><i class="fa-solid fa-table-list"></i></button>
                    </div>
                </div>
                <div class="dash-card-body">
                    <div class="dash-panel" data-grupo="area" data-vista="grafico">
                        <div class="chart-wrap" style="height:340px">
                            <canvas id="chartNovedadesAreas"></canvas>
                            <div class="chart-vacio"><i class="fa-regular fa-folder-open"></i> Sin datos para el período</div>
                        </div>
                    </div>
                    <div class="dash-panel d-none" data-grupo="area" data-vista="tabla">
                        <div class="dash-tabla-scroll">
                            <table id="tblNovedadesArea" class="table table-sm align-middle mb-0 w-100">
                                <thead>
                                    <tr>
                                        <th>Área</th>
                                        <th class="text-end">Cantidad</th>
                                        <th class="text-end">%</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <div class="dash-card h-100">
                <div class="dash-card-header">
                    <div>
                        <div class="dash-card-titulo">Evolución mensual</div>
                        <div class="dash-card-sub">Pico: <span id="lblMesMaxNovedades">—</span></div>
                    </div>
                </div>
                <div class="dash-card-body">
                    <div class="chart-wrap" style="height:280px">
                        <canvas id="chartNovedadesMes"></canvas>
                        <div class="chart-vacio"><i class="fa-regular fa-folder-open"></i> Sin datos para el período</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="dash-card h-100">
                <div class="dash-card-header">
                    <div>
                        <div class="dash-card-titulo">Colaboradores con más novedades</div>
                        <div class="dash-card-sub">Top 10 · primero: <span id="lblEmpleadoTop">—</span></div>
                    </div>
                </div>
                <div class="dash-card-body">
                    <div class="chart-wrap" style="height:280px">
                        <canvas id="chartTopEmpleados"></canvas>
                        <div class="chart-vacio"><i class="fa-regular fa-folder-open"></i> Sin datos para el período</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================ ADELANTOS ============================ --}}
    <div class="dash-seccion">
        <i class="fa-solid fa-hand-holding-dollar"></i> Adelantos de sueldo
        <span class="dash-seccion-nota">No aplica el filtro de área</span>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-xl-4">
            <div class="d-flex flex-column gap-3 h-100">
                <div class="dash-kpi flex-fill">
                    <div class="dash-kpi-icono tono-violeta"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                    <div class="dash-kpi-cuerpo">
                        <div class="dash-kpi-label">Solicitudes aprobadas</div>
                        <div id="kpiTotalSolicitudes" class="dash-kpi-valor">—</div>
                        <div id="deltaSolicitudes" class="kpi-delta"></div>
                    </div>
                </div>
                <div class="dash-kpi flex-fill">
                    <div class="dash-kpi-icono tono-verde"><i class="fa-solid fa-sack-dollar"></i></div>
                    <div class="dash-kpi-cuerpo">
                        <div class="dash-kpi-label">Monto otorgado</div>
                        <div id="kpiMontoAdelantos" class="dash-kpi-valor">—</div>
                        <div id="deltaMonto" class="kpi-delta"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="dash-card h-100">
                <div class="dash-card-header">
                    <div>
                        <div class="dash-card-titulo">Monto de adelantos por mes</div>
                        <div class="dash-card-sub">Mayor monto: <span id="lblMesMaxAdelantos">—</span></div>
                    </div>
                </div>
                <div class="dash-card-body">
                    <div class="chart-wrap" style="height:240px">
                        <canvas id="chartAdelantosMes"></canvas>
                        <div class="chart-vacio"><i class="fa-regular fa-folder-open"></i> Sin datos para el período</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const DASHBOARD_URLS = {
        datos: "{{ url('/rrhh/dashboard/datos') }}",
    };
</script>
<script src="{{ asset('js/dashboard/dashboard.js') }}?v=4"></script>
@endpush