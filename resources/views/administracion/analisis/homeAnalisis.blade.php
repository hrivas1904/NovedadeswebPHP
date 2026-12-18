@extends('layouts.app')

@section('title', 'Gestión Financiera')

@section('content')
<nav aria-label="breadcrumb" class="hp3c-breadcrumb">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ url('/') }}">
                <i class="fa-solid fa-house me-1"></i>
                Inicio
            </a>
        </li>
        <li class="breadcrumb-item">
            Administración
        </li>
        <li class="breadcrumb-item">
            Gestión financiera
        </li>
        <li class="breadcrumb-item active" aria-current="page">
            Análisis
        </li>
    </ol>
</nav>

<div class="container-fluid">
    <h3 class="tituloVista mb-3">Análisis</h3>
    <ul class="nav nav-tabs tabs-analisis" role="tablist">
        <li class="nav-item" role="presentation">
            <button type="button" id="btnIrFlujoFondos" class="nav-link btn-analisis active" role="tab"
                data-url="{{ route('administracion.flujoFondosView') }}">
                <i class="fa-solid fa-money-bill-transfer"></i> Flujo de Fondos
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button type="button" id="btnIrComparativo6Meses" class="nav-link btn-analisis" role="tab"
                data-url="{{ route('administracion.comparativaView') }}">
                <i class="fa-solid fa-chart-line"></i> Comparativo 6 meses
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button type="button" id="btnIrComparativoPresupuesto" class="nav-link btn-analisis" role="tab"
                data-url="{{ route('administracion.comparativaPresupuestoView') }}">
                <i class="fa-solid fa-file-invoice-dollar"></i> Comparativo Presupuesto
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button type="button" id="btnIrComparativoDiario" class="nav-link btn-analisis" role="tab"
                data-url="{{ route('administracion.comparativaDiarioView') }}">
                <i class="fa-solid fa-calendar-day"></i> Flujo de Fondos Diario
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button type="button" id="btnIrPresupuestoEjecutado" class="nav-link btn-analisis" role="tab"
                data-url="{{ route('administracion.presupuestadoView') }}">
                <i class="fa-solid fa-scale-balanced"></i> Presup vs. Ejecutado
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button type="button" id="btnIrResumenAnual" class="nav-link btn-analisis" role="tab"
                data-url="{{ route('administracion.resumenAnualView') }}">
                <i class="fa-regular fa-calendar-days"></i> Resumen anual
            </button>
        </li>
    </ul>

    <div class="renderBodyAnalisis card tab-body-analisis">
    </div>
</div>
@endsection

@push('scripts')
<script>
    const FLUJO_FONDOS_ROUTES = {
        view: @json(route('administracion.flujoFondosView')),
        detalle: @json(route('administracion.flujoFondos.detalle')),
    };
</script>
<script src="{{ asset('js/administracion/analisis/flujoFondos.js') }}"></script>

<script>
    const PRESUP_EJECUTADO_ROUTES = {
        view: @json(route('administracion.presupuestadoView'))
    };
</script>
<script src="{{ asset('js/administracion/analisis/presupEjecutado.js') }}"></script>

<script>
    const RESUMEN_ANUAL_ROUTES = {
        view: @json(route('administracion.resumenAnualView'))
    };
</script>
<script src="{{ asset('js/administracion/analisis/resumenAnual.js') }}"></script>

<script>
    const COMPARATIVO_ROUTES = {
        detalle: @json(route('administracion.comparativoSeis.detalle'))
    };
</script>

<script src="{{ asset('js/administracion/analisis/comparativoSeis.js') }}"></script>

<script>
    const COMPARATIVO_DIARIO_ROUTES = {
        detalle: @json(route('administracion.comparativoDiario.detalle'))
    };
</script>
<script src="{{ asset('js/administracion/analisis/comparativoDiario.js') }}"></script>

<script src="/js/administracion/analisis/homeAnalisis.js"></script>
@endpush