@extends('layouts.app')

@section('title', 'Certificados SSL')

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
            Sistemas
        </li>
        <li class="breadcrumb-item">
            Certificados SSL
        </li>
    </ol>
</nav>

<div class="d-flex flex-column gap-2">
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="tituloVista">Monitoreo certificados SSL/TLS</h3>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge bg-light text-dark border px-3 py-2 fw-normal fs-6">
                <i class="fa-regular fa-calendar-check me-2"></i>
                Última verificación: <span id="lblUltVerif"> - </span>
            </span>
            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2 fs-6">
                <i class="fa-solid fa-circle-check me-2"></i>
                <span id="lblMonitAut"> Monitoreo automático activo </span>
            </span>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card p-3 text-center">
                <h6 class="text-muted">Vigentes</h6>
                <h1 class="fw-bold" style="color: var(--color-default);" id="lblTotalVigentes"> - </h1>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card p-3 text-center">
                <h6 class="text-muted">Próximos a vencer</h6>
                <h1 class="fw-bold" style="color: var(--color-default);" id="lblTotalProxVenc"> - </h1>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card p-3 text-center">
                <h6 class="text-muted">Críticos</h6>
                <h1 class="fw-bold" style="color: var(--color-default);" id="lblTotalCriticos"> - </h1>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card p-3 text-center">
                <h6 class="text-muted">Vencidos</h6>
                <h1 class="fw-bold" style="color: var(--color-default);" id="lblTotalVencidos"> - </h1>
            </div>
        </div>
    </div>

    <div class="card p-3">
        <div class="row align-items-end g-1 mb-2">
            <div class="col-12 col-md-8 col-xl-6">
                <label class="label-control text-muted" for="inputBuscador">Buscar dominio/subdominio</label>
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Dominio/subdominio..." id="inputBuscador">
                    <span class="input-group-text">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                </div>
            </div>
            <div class="col-12 col-md-4 col-xl-3">
                <label class="label-control text-muted" for="selectorEstado">Estado</label>
                <select class="form-select" id="selectorEstado">
                    <option value="">Seleccionar estado</option>
                </select>
            </div>
            <div class="col-4 col-md-4 col-xl-1">
                <button type="button" class="btn btn-outline-secondary w-100">
                    Limpiar filtros
                </button>
            </div>
            <div class="col-4 col-md-4 col-xl-1">
                <button type="button" class="btn btn-secondary w-100">
                    Verificar ahora
                </button>
            </div>
            <div class="col-4 col-md-4 col-xl-1">
                <button type="button" class="btn btn-primary w-100">
                    Nuevo
                </button>
            </div>
        </div>

        <div class="table-card">
            <table id="tbCertificados" class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Sistema</th>
                        <th>Dominio</th>
                        <th>Puerto</th>
                        <th>Emisor</th>
                        <th>Vencimiento</th>
                        <th>Restan</th>
                        <th>Estado</th>
                        <th>Últ verif</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/sistemas/certificados/verificacion.js') }}"></script>
<script src="{{ asset('js/sistemas/certificados/index.js') }}"></script>
@endpush