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
        <li class="breadcrumb-item active" aria-current="page">Importación</li>
    </ol>
</nav>

<h3 class="tituloVista mb-3">Importación</h3>
<ul class="nav nav-tabs tabs-analisis" role="tablist">
    <li class="nav-item" role="presentation">
        <button type="button" id="btnIrComparativo6Meses" class="nav-link btn-analisis active" role="tab"
            data-url="{{ route('administracion.importMovCajaView') }}">
            <i class="fa-solid fa-cash-register"></i> Caja
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" id="btnIrPresupuestoEjecutado" class="nav-link btn-analisis" role="tab"
            data-url="{{ route('administracion.importTsvView') }}">
            <i class="fa-solid fa-file-circle-plus"></i> TSV
        </button>
    </li>
</ul>

<div class="renderBodyImportacion card tab-body-analisis">
</div>
@endsection

@push('scripts')
<script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    const IMPORTACION_ROUTES = {
        bancosPreview: @json(route('administracion.importacion.bancos.preview')),
        bancosConfirmar: @json(route('administracion.importacion.bancos.confirmar')),
        cajaPreview: @json(route('administracion.importacion.caja.preview')),
        cajaConfirmar: @json(route('administracion.importacion.caja.confirmar')),
        tsvPreview: @json(route('administracion.importacion.tsv.preview')),
        tsvConfirmar: @json(route('administracion.importacion.tsv.confirmar')),
    };
    const CONCEPTOS_CATALOGO = @json($conceptos);
    const SUBCONCEPTOS_POR_CONCEPTO = @json($subconceptosPorConcepto);
</script>
<script src="{{ asset('js/administracion/importacion/importacion.js') }}"></script>
<script src="{{ asset('js/administracion/importacion/importacionBancos.js') }}"></script>
<script src="{{ asset('js/administracion/importacion/importacionCaja.js') }}"></script>
<script src="{{ asset('js/administracion/importacion/importacionTsv.js') }}"></script>
@endpush