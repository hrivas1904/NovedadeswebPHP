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
        <li class="breadcrumb-item active" aria-current="page">Saldos por cuenta</li>
    </ol>
</nav>

<h3 class="tituloVista mb-3">Saldos por cuenta</h3>

<div class="card p-3">
    <div class="d-flex align-items-center gap-2 mb-3">
        <label class="fw-bold" style="color:var(--color-default);">Mes:</label>
        <input type="month" id="mesSaldosCuenta" class="form-control" style="width:180px;" value="{{ $mes }}">
    </div>

    <table class="table table-bordered table-hover align-middle nowrap" id="tablaSaldosCuentaPesos">
        <thead>
            <tr>
                <th>Cuenta</th>
                <th>Saldo inicial</th>
                <th>Movimientos ejecutados</th>
                <th>Saldo actual</th>
            </tr>
        </thead>
        <tbody id="bodySaldosCuentaPesos"></tbody>
        <tfoot>
            <tr>
                <th>Total pesos</th>
                <th class="text-end" id="totalPesosInicial"></th>
                <th class="text-end" id="totalPesosMov"></th>
                <th class="text-end" id="totalPesosActual"></th>
            </tr>
        </tfoot>
    </table>

    <table class="table table-bordered table-hover align-middle nowrap" id="tablaSaldosCuentaUsd">
        <thead>
            <tr>
                <th>Cuenta</th>
                <th>Saldo mensual</th>
                <th>Movimientos ejecutados</th>
                <th>Total USD</th>
            </tr>
        </thead>
        <tbody id="bodySaldosCuentaUsd"></tbody>
        <tfoot>
            <tr>
                <th>Total USD</th>
                <th class="text-end" id="totalUsdInicial"></th>
                <th class="text-end" id="totalUsdMov"></th>
                <th class="text-end" id="totalUsdActual"></th>
            </tr>
        </tfoot>
    </table>
</div>

@endsection

@push('scripts')
<script>
    const SALDOS_CUENTA_ROUTES = {
        data: @json(route('administracion.saldosCuenta.data')),
        guardar: @json(route('administracion.saldosCuenta.guardar')),
        eliminar: @json(route('administracion.saldosCuenta.eliminar')),
    };
</script>
<script src="{{ asset('js/administracion/saldosCuentas/saldosCuentas.js') }}"></script>
@endpush