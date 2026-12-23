@extends("layouts.app")

@section('title', 'Estadísticas descriptivos')

@php
/* =====================================================================
   DATOS DE EJEMPLO, solo para validar el diseño (nombres ficticios).
   Al conectar el JS: borrar este bloque, el aviso "Vista de diseño" y el
   @foreach del tbody. Los id de las cards y de la tabla ya quedan listos.
   Una fila por PUESTO vigente (puestosxtramos).
   Orden: legajo, colaborador, área, servicio, puesto, descriptivo, versión,
          fecha de firma, estado EDD, evaluador, evaluación final
   ===================================================================== */
$filas = collect([
    [101, 'Acosta, Marina',    'Enfermería',     'Internado',   'Enfermero/a de internado',    'PUBLICADO', 1, '02/12/2026', 'CERRADA',           'Benítez, Laura',  3.40],
    [102, 'Benítez, Laura',    'Enfermería',     'Internado',   'Coordinador/a de enfermería', 'PUBLICADO', 1, '01/12/2026', 'PENDIENTE_FIRMA',   'Ríos, Gabriel',   3.80],
    [103, 'Cabrera, Tomás',    'Enfermería',     'UTI',         'Enfermero/a de UTI',          'PUBLICADO', 1, '03/12/2026', 'SUPERIOR_EN_CURSO', 'Benítez, Laura',  null],
    [104, 'Domínguez, Sofía',  'Enfermería',     'UTI',         'Enfermero/a de UTI',          'PUBLICADO', 1, null,         null,                null,              null],
    [105, 'Escobar, Julián',   'Recepción',      'Admisión',    'Recepcionista',               'PUBLICADO', 1, '04/12/2026', 'AUTO_ENVIADA',      'Ferreyra, Paula', null],
    [105, 'Escobar, Julián',   'Administración', 'Facturación', 'Auxiliar de facturación',     'PUBLICADO', 1, null,         null,                null,              null],
    [106, 'Ferreyra, Paula',   'Recepción',      'Admisión',    'Coordinador/a de recepción',  'PUBLICADO', 2, '09/12/2026', 'CERRADA',           'Ríos, Gabriel',   3.60],
    [107, 'Giménez, Andrés',   'Mantenimiento',  'General',     'Técnico/a de mantenimiento',  'BORRADOR',  1, null,         null,                null,              null],
    [108, 'Herrera, Carolina', 'Administración', 'Tesorería',   'Auxiliar de tesorería',       'PUBLICADO', 1, '02/12/2026', 'AUTO_EN_CURSO',     'Medina, Lucas',   null],
    [109, 'Ibarra, Nicolás',   'Administración', 'Facturación', 'Auxiliar de facturación',     'PUBLICADO', 1, '05/12/2026', 'PENDIENTE',         'Medina, Lucas',   null],
    [110, 'Juárez, Micaela',   'Laboratorio',    'Bioquímica',  'Técnico/a de laboratorio',    null,        null, null,      null,                null,              null],
    [111, 'Ledesma, Martín',   'Recepción',      'Admisión',    null,                          null,        null, null,      null,                null,              null],
    [112, 'Medina, Lucas',     'Administración', 'Tesorería',   'Coordinador/a de tesorería',  'PUBLICADO', 1, '01/12/2026', null,                null,              null],
    [113, 'Núñez, Valeria',    'Laboratorio',    'Bioquímica',  'Bioquímico/a',                'PUBLICADO', 1, '10/12/2026', 'PENDIENTE',         null,              null],
    [113, 'Núñez, Valeria',    'Laboratorio',    'Extracciones', 'Responsable de extracciones', 'PUBLICADO', 1, null,        null,                null,              null],
])->map(fn ($f) => (object) array_combine(
    ['legajo', 'colaborador', 'area', 'servicio', 'puesto', 'descriptivo', 'version', 'firma', 'edd', 'evaluador', 'final'], $f
));

$conPuesto  = $filas->whereNotNull('puesto');
$publicados = $conPuesto->where('descriptivo', 'PUBLICADO');
$sinEdd     = $conPuesto->whereNull('edd');

$kpi = [
    'colaboradores'  => $filas->unique('legajo')->count(),
    'puestos'        => $conPuesto->count(),
    'firmados'       => $publicados->whereNotNull('firma')->count(),
    'pendientes'     => $publicados->whereNull('firma')->count(),
    'sinDescriptivo' => $conPuesto->count() - $publicados->count(),
    'sinPuesto'      => $filas->whereNull('puesto')->count(),
    'eddCerradas'    => $filas->where('edd', 'CERRADA')->count(),
    'eddEnCurso'     => $filas->whereIn('edd', ['PENDIENTE', 'AUTO_EN_CURSO', 'AUTO_ENVIADA', 'SUPERIOR_EN_CURSO'])->count(),
    'eddFirma'       => $filas->where('edd', 'PENDIENTE_FIRMA')->count(),
    'eddSinGenerar'  => $sinEdd->count(),
    'eddBloqueadas'  => $sinEdd->whereNull('firma')->count(),
];
$pctFirmados = round($kpi['firmados'] * 100 / $kpi['puestos']);
$pctCerradas = round($kpi['eddCerradas'] * 100 / $kpi['puestos']);
$estadosEdd  = config('edd.estados');
@endphp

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

<div class="dash desc-est d-flex flex-column gap-3">

    {{-- ============ TÍTULO + FILTROS (afectan a las cards y a la tabla) ============ --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <h3 class="tituloVista mb-0">Estadísticas descriptivos</h3>
            <span class="badge text-bg-warning">Vista de diseño · datos de ejemplo</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <select class="form-select w-auto" id="selectorFiltroAreaEst" aria-label="Área">
                <option value="">Todas las áreas</option>
            </select>
            <select class="form-select w-auto" id="selectorFiltroServicioEst" aria-label="Servicio">
                <option value="">Todos los servicios</option>
            </select>
            <select class="form-select w-auto" id="selectorFiltroPeriodoEst" aria-label="Período de EDD">
                <option value="2026">EDD 2026</option>
            </select>
        </div>
    </div>

    {{-- ============ DESCRIPTIVOS ============ --}}
    <section>
        <div class="dash-seccion"><i class="fa-solid fa-file-lines"></i> Descriptivos de puesto</div>
        <div class="row g-3">
            <div class="col-sm-6 col-lg-4 col-xl">
                <button type="button" class="dash-kpi desc-kpi active" data-filtro="">
                    <span class="dash-kpi-icono tono-azul"><i class="fa-solid fa-users"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Colaboradores</span>
                        <span class="dash-kpi-valor" id="kpiColaboradores">{{ $kpi['colaboradores'] }}</span>
                        <span class="dash-kpi-nota" id="notaColaboradores">{{ $kpi['puestos'] }} puestos asignados</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-lg-4 col-xl">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="FIRMADO">
                    <span class="dash-kpi-icono tono-verde"><i class="fa-solid fa-file-signature"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Firmados</span>
                        <span class="dash-kpi-valor"><span id="kpiFirmados">{{ $kpi['firmados'] }}</span> <small id="pctFirmados">{{ $pctFirmados }}%</small></span>
                        <span class="desc-barra"><span id="barraFirmados" style="width: {{ $pctFirmados }}%"></span></span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-lg-4 col-xl">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="PENDIENTE">
                    <span class="dash-kpi-icono tono-ambar"><i class="fa-solid fa-pen-nib"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Pendientes de firma</span>
                        <span class="dash-kpi-valor" id="kpiPendientesFirma">{{ $kpi['pendientes'] }}</span>
                        <span class="dash-kpi-nota">Publicados, sin firmar</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-lg-6 col-xl">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="SIN_DESCRIPTIVO">
                    <span class="dash-kpi-icono tono-rojo"><i class="fa-solid fa-file-circle-xmark"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Sin descriptivo</span>
                        <span class="dash-kpi-valor" id="kpiSinDescriptivo">{{ $kpi['sinDescriptivo'] }}</span>
                        <span class="dash-kpi-nota">No existe o no se publicó</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-lg-6 col-xl">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="SIN_PUESTO">
                    <span class="dash-kpi-icono tono-gris"><i class="fa-solid fa-user-tag"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Sin puesto</span>
                        <span class="dash-kpi-valor" id="kpiSinPuesto">{{ $kpi['sinPuesto'] }}</span>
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
            <span class="dash-seccion-nota" id="lblPeriodoEdd">Período 2026</span>
        </div>
        <div class="row g-3">
            <div class="col-sm-6 col-xl-3">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="EDD_CERRADA">
                    <span class="dash-kpi-icono tono-verde"><i class="fa-solid fa-circle-check"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Cerradas</span>
                        <span class="dash-kpi-valor"><span id="kpiEddCerradas">{{ $kpi['eddCerradas'] }}</span> <small id="pctEddCerradas">{{ $pctCerradas }}%</small></span>
                        <span class="desc-barra"><span id="barraEddCerradas" style="width: {{ $pctCerradas }}%"></span></span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-xl-3">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="EDD_FIRMA">
                    <span class="dash-kpi-icono tono-ambar"><i class="fa-solid fa-pen-nib"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Pendientes de firma</span>
                        <span class="dash-kpi-valor" id="kpiEddFirma">{{ $kpi['eddFirma'] }}</span>
                        <span class="dash-kpi-nota">Falta que firme el evaluado</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-xl-3">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="EDD_EN_CURSO">
                    <span class="dash-kpi-icono tono-celeste"><i class="fa-solid fa-hourglass-half"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">En proceso</span>
                        <span class="dash-kpi-valor" id="kpiEddEnCurso">{{ $kpi['eddEnCurso'] }}</span>
                        <span class="dash-kpi-nota">Generadas, sin terminar</span>
                    </span>
                </button>
            </div>
            <div class="col-sm-6 col-xl-3">
                <button type="button" class="dash-kpi desc-kpi" data-filtro="EDD_SIN_GENERAR">
                    <span class="dash-kpi-icono tono-gris"><i class="fa-solid fa-ban"></i></span>
                    <span class="dash-kpi-cuerpo">
                        <span class="dash-kpi-label">Sin generar</span>
                        <span class="dash-kpi-valor" id="kpiEddSinGenerar">{{ $kpi['eddSinGenerar'] }}</span>
                        <span class="dash-kpi-nota" id="notaEddSinGenerar">{{ $kpi['eddBloqueadas'] }} sin descriptivo firmado</span>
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
            <table class="table table-striped table-hover align-middle w-100 mb-0" id="tbEstadisticasDescriptivos">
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
                <tbody>
                    @foreach ($filas as $f)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $f->colaborador }}</div>
                            <small class="text-muted">Leg. {{ $f->legajo }}</small>
                        </td>
                        <td>
                            @if ($f->puesto)
                            <div>{{ $f->puesto }}</div>
                            @else
                            <div class="desc-falta">Sin puesto asignado</div>
                            @endif
                            <small class="text-muted">{{ $f->area }} · {{ $f->servicio }}</small>
                        </td>
                        <td class="text-nowrap">
                            @if ($f->descriptivo === 'PUBLICADO')
                            Publicado <small class="text-muted">v{{ $f->version }}</small>
                            @elseif ($f->descriptivo)
                            <span class="desc-pendiente">En borrador</span>
                            @elseif ($f->puesto)
                            <span class="desc-falta">Sin descriptivo</span>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if ($f->firma)
                            <span class="desc-ok"><i class="fa-solid fa-circle-check"></i> Firmado</span>
                            <small class="text-muted d-block">{{ $f->firma }}</small>
                            @elseif ($f->descriptivo === 'PUBLICADO')
                            <span class="desc-pendiente"><i class="fa-regular fa-clock"></i> Sin firmar</span>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if ($f->edd)
                            <span class="badge {{ $estadosEdd[$f->edd]['class'] }}">{{ $estadosEdd[$f->edd]['label'] }}</span>
                            @else
                            <span class="text-muted">Sin generar</span>
                            @endif
                        </td>
                        <td>
                            @if ($f->evaluador)
                            {{ $f->evaluador }}
                            @elseif ($f->edd)
                            <span class="desc-falta">A definir</span>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($f->final)
                            <span class="fw-bold">{{ number_format($f->final, 2, ',', '.') }}</span>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary" title="Ver descriptivo" @disabled(!$f->descriptivo)><i class="fa-solid fa-file-lines"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" title="Ver EDD" @disabled(!$f->edd)><i class="fa-solid fa-chart-line"></i></button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <small class="text-muted px-2 pt-2">Mostrando {{ $filas->count() }} registros. Quien tiene dos puestos aparece una vez por cada uno.</small>
    </div>
</div>
@endsection
