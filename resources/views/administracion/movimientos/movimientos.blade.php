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
        <li class="breadcrumb-item active" aria-current="page">Movimientos</li>
    </ol>
</nav>

<h3 class="tituloVista">Movimientos</h3>
<div class="d-flex gap-1 mb-2">
    <div class="col-9 d-flex">
        <div class="form-control">
            <div class="d-flex justify-content-around align-items-center gap-1 flex-wrap">
                <span class="fw-semibold">CUENTAS:</span>

                @foreach($cuentas as $c)
                <div class="form-check mb-0">
                    <input class="form-check-input chkCuenta" type="checkbox" id="chkCuenta{{ $c->id }}" value="{{ $c->id }}">
                    <label class="form-check-label" for="chkCuenta{{ $c->id }}">
                        {{ $c->nombre }}
                    </label>
                </div>
                @endforeach

                <div class="form-check mb-0">
                    <input class="form-check-input chkCuenta" type="checkbox" id="chkCuentaTodos" value="" checked>
                    <label class="form-check-label" for="chkCuentaTodos">
                        Todos
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="col-1">
        <select class="form-select w-100" id="selectOperaciones">
            <option value="">Operaciones</option>
            <option value="Ingresos">Ingresos</option>
            <option value="Transferencias">Transferencias</option>
            <option value="Cheques">Cheques</option>
            <option value="Efectivo">Efectivo</option>
        </select>
    </div>

    <div class="col-2">
        <select class="form-select w-100" id="selectConceptos">
            <option value="">Conceptos</option>
            @foreach($conceptos as $c)
            <option value="{{ $c }}">{{ $c }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row g-3 mb-2">
    <div class="col-2">
        <input type="text" class="form-control" id="inputSubconcepto" placeholder="Sub-concepto...">
    </div>

    <div class="col-2">
        <input class="form-control" id="inputBuscador" placeholder="Buscar...">
    </div>

    <div class="col-auto d-flex gap-2 align-items-center">
        <label class="form-label h6 fw-bold mb-0" style="color: var(--color-default);">Desde: </label>
        <input type="date" class="form-control" id="inputFechaDesde" style="width: 150px;">
    </div>

    <div class="col-auto d-flex gap-2 align-items-center">
        <label class="form-label h6 fw-bold mb-0" style="color: var(--color-default);">Hasta: </label>
        <input type="date" class="form-control" id="inputFechaHasta" style="width: 150px;">
    </div>

    <div class="col-auto d-flex align-items-center">
        <div class="d-flex align-items-center gap-3 flex-wrap border rounded px-3" style="min-height: 38px;">
            <span class="fw-semibold">ESTADOS:</span>

            <div class="form-check mb-0">
                <input class="form-check-input chkEstado" type="checkbox" id="chkEjecutado" value="EJECUTADO">
                <label class="form-check-label" for="chkEjecutado">
                    Ejecutado
                </label>
            </div>

            <div class="form-check mb-0">
                <input class="form-check-input chkEstado" type="checkbox" id="chkPresupuesto" value="PRESUPUESTO">
                <label class="form-check-label" for="chkPresupuesto">
                    Presupuesto
                </label>
            </div>

            <div class="form-check mb-0">
                <input class="form-check-input chkEstado" type="checkbox" id="chkCumplido" value="CUMPLIDO">
                <label class="form-check-label" for="chkCumplido">
                    Cumplido
                </label>
            </div>

            <div class="form-check mb-0">
                <input class="form-check-input chkEstado" type="checkbox" id="chkTodos" value="" checked>
                <label class="form-check-label" for="chkTodos">
                    Todos
                </label>
            </div>
        </div>
    </div>

    <div class="col-auto">
        <button type="button" class="btn btn-sm btn-primary" id="btnAbrirManual" data-bs-toggle="modal" data-bs-target="#modalMovimientoManual">
            Manual
        </button>
    </div>

    <div class="col-auto">
        <button type="button" class="btn btn-sm btn-secondary" id="btnLimpiarFiltros">
            Limpiar
        </button>
    </div>
</div>

<div class="d-flex justify-content-between mb-2 align-items-center gap-3">
    <div class="d-flex gap-3 align-items-center">
        <button type="button" class="btn btn-primary" id="btnMarcarCumplido" title="Marcar cumplido">
            <i class="fs-5 fa-regular fa-square-check"></i>
        </button>

        <button type="button" class="btn btn-secondary" id="btnDuplicar" title="Duplicar">
            <i class="fs-5 fa-solid fa-copy"></i>
        </button>

        <button type="button" class="btn btn-danger" id="btnEliminar" title="Eliminar">
            <i class="fs-5 fa-regular fa-trash-can"></i>
        </button>

        <button type="button" class="btn btn-secondary " id="btnVolverPresupuesto" title="Volver a presupuesto">
            <i class="fs-5 fa-solid fa-rotate-left"></i>
        </button>

        <input class="form-control w-auto" type="date" id="inputCambioFechaMasiva">
        <button type="button" class="btn btn-primary" id="btnCambiarFechaMasiva">Cambiar fecha</button>

        <label class="fw-bold fs-6" id="labelSeleccionadosMovimientos">0 SELECCIONADOS</label>

        <button type="button" id="btnLimpiarSeleccion" class="btn btn-sm btn-outline-secondary" onclick="limpiarSeleccionMovimientos()">
            Limpiar selección
        </button>
    </div>

    <button type="button" class="btn btn-primary" id="btnExportarMovSeleccionados" title="Exportar movimientos seleccionados">
        <i class="fs-5 fa-solid fa-download"></i>
    </button>
</div>

<div class="card p-1">
    <table id="tablaMovimientos" class="table table-striped table-hover align-middle table-header-hp3c nowrap">
        <thead>
            <tr>
                <th>
                    <input type="checkbox" id="checkSeleccionarTodo">
                </th>
                <th>FECHA</th>
                <th>N°COMP</th>
                <th>ESTADO</th>
                <th>OPERACIÓN</th>
                <th>CUENTA</th>
                <th>CONCEPTO</th>
                <th>SUB-CONCEPTO</th>
                <th>DETALLE</th>
                <th>IMPORTE</th>
                <th>ACCIONES</th>
            </tr>
        </thead>
        <tbody>

        </tbody>
    </table>
</div>
@endsection

@push('modals')
<div class="modal fade" id="modalMovimientoManual" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nuevo movimiento manual</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small">Fecha</label>
                        <input type="date" class="form-control" id="manualFecha">
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Estado</label>
                        <select class="form-select" id="manualEstado">
                            <option value="EJECUTADO">Ejecutado</option>
                            <option value="PRESUPUESTO" selected>Presupuesto</option>
                            <option value="PENDIENTE">Pendiente</option>
                            <option value="CUMPLIDO">Cumplido</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Cuenta</label>
                        <select class="form-select" id="manualCuenta">
                            @foreach($cuentas as $c)
                            <option value="{{ $c->nombre }}">{{ $c->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Sección</label>
                        <select class="form-select" id="manualSeccion">
                            <option value="2 INGRESOS">2 INGRESOS</option>
                            <option value="3 EGRESOS" selected>3 EGRESOS</option>
                            <option value="4 TARJETAS D/C">4 TARJETAS D/C</option>
                            <option value="5 TRANSFERENCIAS">5 TRANSFERENCIAS</option>
                            <option value="6 SEÑAS">6 SEÑAS</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Concepto</label>
                        <select class="form-select" id="manualConcepto"></select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Sub-concepto</label>
                        <select type="text" class="form-control" id="manualSubconcepto"></select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Importe</label>
                        <input type="text" class="form-control" id="manualImporte">
                    </div>
                    <div class="col-6" id="wrapperContrapartidaManual">
                        <label class="form-label">Cuenta contrapartida (transferencia)</label>
                        <select class="form-control" id="manualCuentaContrapartida"></select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small">Detalle</label>
                        <input type="text" class="form-control" id="manualDetalle">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnGuardarManual" class="btn btn-primary">Guardar</button>
            </div>
        </div>
    </div>
</div>
@endpush

@php
$cuentasCatalogo = $cuentas->pluck('nombre');
@endphp

@push('scripts')
<script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    const MOVIMIENTOS_ROUTES = {
        data: @json(route('administracion.movimientosData')),
        manual: @json(route('administracion.movimientosGuardarManual')),
        estadoMasivo: @json(route('administracion.movimientos.estadoMasivo')),
        duplicarMasivo: @json(route('administracion.movimientos.duplicarMasivo')),
        eliminarMasivo: @json(route('administracion.movimientos.eliminarMasivo')),
        estado: @json(route('administracion.movimientos.estado', ':id')),
        fecha: @json(route('administracion.movimientos.fecha', ':id')),
        duplicar: @json(route('administracion.movimientos.duplicar', ':id')),
        eliminar: @json(route('administracion.movimientos.eliminar', ':id')),
        cuenta: @json(route('administracion.movimientos.cuenta', ':id')),
        concepto: @json(route('administracion.movimientos.concepto', ':id')),
        texto: @json(route('administracion.movimientos.texto', ':id')),
        importe: @json(route('administracion.movimientos.importe', ':id')),
        fechaMasiva: @json(route('administracion.movimientos.fechaMasiva')),
        operacion: "{{ route('administracion.movimientos.operacion', ':id') }}",
        extractoPreview: @json(route('administracion.conciliacion.extracto.preview')),
        extractoConfirmar: @json(route('administracion.conciliacion.extracto.confirmar')),
        exportarSeleccionados: @json(route('administracion.movimientos.exportarSeleccionados')),
    };

    const CUENTAS_CATALOGO = @json($cuentasCatalogo);
    const CONCEPTOS_CATALOGO = @json($conceptos);
    const SUBCONCEPTOS_POR_CONCEPTO = @json($subconceptosPorConcepto);
    const OPERACIONES_CATALOGO = ['INGRESOS', 'TRANSFERENCIAS', 'CHEQUES', 'EFECTIVO'];
</script>

<script src="{{ asset('js/administracion/movimientos/movimientos.js') }}"></script>
@endpush