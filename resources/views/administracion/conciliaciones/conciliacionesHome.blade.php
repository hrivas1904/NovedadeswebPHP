@extends('layouts.app')

@section('title', 'Gestión Financiera')

@section('content')
<nav aria-label="breadcrumb" class="hp3c-breadcrumb">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ url('/') }}">
                <i class="fa-solid fa-house me-1"></i>Inicio
            </a>
        </li>
        <li class="breadcrumb-item">Administración</li>
        <li class="breadcrumb-item">Gestión financiera</li>
        <li class="breadcrumb-item active" aria-current="page">Conciliaciones</li>
    </ol>
</nav>

<h3 class="tituloVista mb-3">Conciliaciones</h3>
<ul class="nav nav-tabs tabs-analisis" role="tablist">
    <li class="nav-item" role="presentation">
        <button type="button" id="btnIrFlujoFondos" class="nav-link btn-analisis active" role="tab"
            data-url="{{ route('administracion.conciliacionesMacroView') }}">
            <i class="fa-solid fa-building-columns"></i> MACRO
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" id="btnIrComparativo6Meses" class="nav-link btn-analisis" role="tab"
            data-url="{{ route('administracion.conciliacionesNacionView') }}">
            <i class="fa-solid fa-building-columns"></i> NACIÓN
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" id="btnIrPresupuestoEjecutado" class="nav-link btn-analisis" role="tab"
            data-url="{{ route('administracion.conciliacionesFrances986View') }}">
            <i class="fa-solid fa-building-columns"></i> FRANCÉS (986)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" id="btnIrResumenAnual" class="nav-link btn-analisis" role="tab"
            data-url="{{ route('administracion.conciliacionesFrances1001View') }}">
            <i class="fa-solid fa-building-columns"></i> FRANCÉS (1001)
        </button>
    </li>
</ul>

<div class="renderBodyAnalisis card tab-body-analisis">
</div>
@endsection

@push('scripts')
<script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    const CONCILIACION_ROUTES = {
        data: @json(route('administracion.conciliacion.data')),
        estado: @json(route('administracion.conciliacion.estado', ':id')),
        estadoMasivo: @json(route('administracion.conciliacion.estadoMasivo')),
        comprobante: @json(route('administracion.conciliacion.comprobante', ':id')),
        extractoPreview: @json(route('administracion.importacion.bancos.preview')),
        extractoConfirmar: @json(route('administracion.importacion.bancos.confirmar')),
        pagosPreview: @json(route('administracion.conciliacion.pagos.preview')),
        pagosConfirmar: @json(route('administracion.conciliacion.pagos.confirmar')),
        pagosHonorariosPreview: @json(route('administracion.conciliacion.pagosHonorarios.preview')),
        pagosHonorariosConfirmar: @json(route('administracion.conciliacion.pagosHonorarios.confirmar')),
        comentario: @json(route('administracion.conciliacion.comentario', ':id')),
    };
    const CONCEPTOS_CATALOGO = @json($conceptos);
    const SUBCONCEPTOS_POR_CONCEPTO = @json($subconceptosPorConcepto);
</script>

<script src="/js/administracion/conciliaciones/conciliacionesHome.js"></script>
<script src="{{ asset('js/administracion/conciliaciones/conciliacionMacro.js') }}"></script>
<script src="{{ asset('js/administracion/conciliaciones/conciliacionNacion.js') }}"></script>
<script src="{{ asset('js/administracion/conciliaciones/conciliacionFrances986.js') }}"></script>
<script src="{{ asset('js/administracion/conciliaciones/conciliacionFrances1001.js') }}"></script>
@endpush