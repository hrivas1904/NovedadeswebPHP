@extends("layouts.app")

@section('title', 'Estadísticas descriptivos')

@section("content")
<link rel="stylesheet" href="{{ asset('css/descriptivosEstadisticas.css') }}?v=1">

<nav aria-label="breadcrumb" class="hp3c-breadcrumb">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ url('/') }}"><i class="fa-solid fa-house me-1"></i> Inicio</a>
        </li>
        <li class="breadcrumb-item">Recursos Humanos</li>
        <li class="breadcrumb-item">Colaboradores</li>
        <li class="breadcrumb-item active" aria-current="page">Estadísticas descriptivos</li>
    </ol>
</nav>

<div class="dash desc-est is-cargando d-flex flex-column gap-3" id="tableroDescriptivos">

    {{-- ============ TÍTULO + FILTROS (afectan a las cards y a la tabla) ============ --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h3 class="tituloVista mb-0">Estadísticas descriptivos</h3>
        <div class="d-flex flex-wrap gap-2">
            <select class="form-select w-auto" id="selectorFiltroAreaEst" aria-label="Área">
                <option value="">Todas las áreas</option>
            </select>
            <select class="form-select w-auto" id="selectorFiltroServicioEst" aria-label="Servicio">
                <option value="">Todos los servicios</option>
            </select>
            <select class="form-select w-auto" id="selectorFiltroPeriodoEst" aria-label="Período de EDD"></select>
        </div>
    </div>

    {{-- ============ DESCRIPTIVOS ============ --}}
    <section>
        <div class="dash-seccion"><i class="fa-solid fa-file-lines"></i> Descriptivos de puesto</div>
        <div class="row g-3">
            <div class="col-sm-6 col-lg-4 col-xl">
                <button type="button" class="dash-kpi desc-kpi active" data-filtro="" aria-pressed="true">
                    <span class="dash-kpi-icono tono-azul"><i class="fa-solid fa-users"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Colaboradores</span>
                        <span class="dash-kpi-valor" id="kpiColaboradores">-</span>
                        <span class="dash-kpi-nota" id="notaColaboradores">-</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-lg-4 col-xl">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="FIRMADO" aria-pressed="false">
                    <span class="dash-kpi-icono tono-verde"><i class="fa-solid fa-file-signature"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Firmados</span>
                        <span class="dash-kpi-valor"><span id="kpiFirmados">-</span> <small id="pctFirmados"></small></span>
                        <span class="desc-barra"><span id="barraFirmados" style="width: 0"></span></span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-lg-4 col-xl">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="PENDIENTE" aria-pressed="false">
                    <span class="dash-kpi-icono tono-ambar"><i class="fa-solid fa-pen-nib"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Pendientes de firma</span>
                        <span class="dash-kpi-valor" id="kpiPendientesFirma">-</span>
                        <span class="dash-kpi-nota">Publicados, sin firmar</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-lg-6 col-xl">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="SIN_DESCRIPTIVO" aria-pressed="false">
                    <span class="dash-kpi-icono tono-rojo"><i class="fa-solid fa-file-circle-xmark"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Sin descriptivo</span>
                        <span class="dash-kpi-valor" id="kpiSinDescriptivo">-</span>
                        <span class="dash-kpi-nota">No existe o no se publicó</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-lg-6 col-xl">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="SIN_PUESTO" aria-pressed="false">
                    <span class="dash-kpi-icono tono-gris"><i class="fa-solid fa-user-tag"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Sin puesto</span>
                        <span class="dash-kpi-valor" id="kpiSinPuesto">-</span>
                        <span class="dash-kpi-nota">Falta asignarlo en el legajo</span>
                    </span>
                </button>
            </div>
        </div>
    </section>

    {{-- ============ EDD ============ --}}
    <section>
        <div class="dash-seccion">
            <i class="fa-solid fa-chart-line"></i> Evaluaciones de desempeño
            <span class="dash-seccion-nota" id="lblPeriodoEdd"></span>
        </div>
        <div class="row g-3">
            <div class="col-sm-6 col-xl-3">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="EDD_CERRADA" aria-pressed="false">
                    <span class="dash-kpi-icono tono-verde"><i class="fa-solid fa-circle-check"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Cerradas</span>
                        <span class="dash-kpi-valor"><span id="kpiEddCerradas">-</span> <small id="pctEddCerradas"></small></span>
                        <span class="desc-barra"><span id="barraEddCerradas" style="width: 0"></span></span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-xl-3">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="EDD_FIRMA" aria-pressed="false">
                    <span class="dash-kpi-icono tono-ambar"><i class="fa-solid fa-pen-nib"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Pendientes de firma</span>
                        <span class="dash-kpi-valor" id="kpiEddFirma">-</span>
                        <span class="dash-kpi-nota">Falta que firme el evaluado</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-xl-3">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="EDD_EN_CURSO" aria-pressed="false">
                    <span class="dash-kpi-icono tono-celeste"><i class="fa-solid fa-hourglass-half"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">En proceso</span>
                        <span class="dash-kpi-valor" id="kpiEddEnCurso">-</span>
                        <span class="dash-kpi-nota">Generadas, sin terminar</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-xl-3">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="EDD_SIN_GENERAR" aria-pressed="false">
                    <span class="dash-kpi-icono tono-gris"><i class="fa-solid fa-ban"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Sin generar</span>
                        <span class="dash-kpi-valor" id="kpiEddSinGenerar">-</span>
                        <span class="dash-kpi-nota" id="notaEddSinGenerar">-</span>
                    </span>
                </button>
            </div>
        </div>
    </section>

    {{-- ============ DETALLE ============ --}}
    <div class="card p-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="input-group desc-buscador">
                <span class="input-group-text"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" id="inputBuscarEst" class="form-control" placeholder="Buscar colaborador, legajo o puesto" aria-label="Buscar">
            </div>
            <button type="button" class="btn btn-outline-primary" id="btnExportarEst">
                <i class="fa-solid fa-file-excel"></i> Exportar
            </button>
        </div>

        <div class="table-responsive table-card">
            <table class="table table-striped table-hover align-middle w-100" id="tbEstadisticasDescriptivos">
                <thead>
                    <tr>
                        <th>COLABORADOR</th>
                        <th>PUESTO</th>
                        <th>DESCRIPTIVO</th>
                        <th>FIRMA</th>
                        <th>EDD</th>
                        <th>EVALUADOR</th>
                        <th class="text-center">EVAL. FINAL</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
            </table>
        </div>
        <small class="text-muted px-2 pt-1">Quien tiene dos puestos aparece una vez por cada uno.</small>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const DESC_TABLERO = {
        estadosEdd: @json(config('edd.estados')),
        routes: {
            listar:     @json(route('rrhh.descriptivos.tablero.listar')),
            exportar:   @json(route('rrhh.descriptivos.tablero.exportar')),
            pdf:        @json(url('/rrhh/descriptivos/:id/pdf')),
            formulario: @json(route('rrhh.edd.formularioEvaluacion', ':id')),
        },
    };
</script>
<script src="{{ asset('js/descriptivos/estadisticas.js') }}?v=1"></script>
@endpush
