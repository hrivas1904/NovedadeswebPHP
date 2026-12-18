@extends('layouts.app')

@section('title', 'Configuraciones Recursos Humanos')

@section('content')
<nav aria-label="breadcrumb" class="hp3c-breadcrumb">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ url('/') }}">
                <i class="fa-solid fa-house me-1"></i>Inicio
            </a>
        </li>
        <li class="breadcrumb-item">Recursos Humanos</li>
        <li class="breadcrumb-item">Configuraciones</li>
        <li class="breadcrumb-item active" aria-current="page">Parámetros</li>
    </ol>
</nav>

<h3 class="tituloVista mb-3">Configuraciones Recursos Humanos</h3>

<ul class="nav nav-tabs tabs-analisis" role="tablist">
    <li class="nav-item" role="presentation">
        <button type="button" class="nav-link btn-analisis btnParametro active" role="tab"
            data-url="{{ route('rrhh.configAreasView') }}" data-vista="areasServicios">
            Áreas y Servicios
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" class="nav-link btn-analisis btnParametro" role="tab"
            data-url="{{ route('rrhh.configCategoriasView') }}" data-vista="categorias">
            Categorías, Regímenes y Contratos
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" class="nav-link btn-analisis btnParametro" role="tab"
            data-url="{{ route('rrhh.configNovedades') }}" data-vista="novedades">
            Catálogo novedades
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" class="nav-link btn-analisis btnParametro" role="tab"
            data-url="{{ route('rrhh.obraSocial.administrarObraSociales') }}" data-vista="obrasSociales">
            Obras Sociales
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" class="nav-link btn-analisis btnParametro" role="tab"
            data-url="{{ route('rrhh.configPuestosView') }}" data-vista="puestosTrabajo">
            Puestos de Trabajo
        </button>
    </li>
</ul>
<div class="renderDivParametros card tab-body-analisis">
</div>
@endsection

@push('scripts')
<script src=" {{ asset('js/personal/selectores.js') }}">
</script>
<script src="{{ asset('js/ajustes/parametrizacionAreas.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionServ.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionTurnos.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionFuncAdic.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionCateg.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionRegimenes.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionNovedades.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionContratos.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionPuestos.js') }}"></script>
<script src="{{ asset('js/ajustes/obraSociales.js') }}"></script>
<script src="{{ asset('js/ajustes/parametrizacionHome.js') }}"></script>
@endpush