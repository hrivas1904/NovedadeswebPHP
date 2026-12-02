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
            <span id="badgeMonitAut" class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2 fs-6">
                <i id="iconMonitAut" class="fa-solid fa-clock me-2"></i>
                <span id="lblMonitAut">
                    Consultando monitoreo...
                </span>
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
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Dominio/subdominio..." id="inputBuscador">
                    <span class="input-group-text">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                </div>
            </div>
            <div class="col-12 col-md-4 col-xl-3">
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
                <button type="button" class="btn btn-secondary w-100" id="btnVerificarMonitoreoAhora">
                    Verificar ahora
                </button>
            </div>
            <div class="col-4 col-md-4 col-xl-1">
                <button type="button" class="btn btn-primary w-100" id="btnNuevoSistema">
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

@push('modals')
<div class="modal fade" id="modalNuevoSistema" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-server text-primary me-2"></i>
                    Nuevo sistema
                </h5>

                <button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>

            <form id="formNuevoSistema">

                <div class="modal-body">

                    <div class="row g-3">

                        <div class="col-12">
                            <label class="form-label" for="nombreSistema">
                                Nombre del sistema
                            </label>
                            <input type="text" class="form-control"
                                id="nombreSistema"
                                maxlength="255"
                                placeholder="Nombre del sistema"
                                required>
                        </div>

                        <div class="col-12 col-md-9">
                            <label class="form-label" for="dominioSistema">
                                Dominio / Subdominio
                            </label>
                            <input type="text" class="form-control"
                                id="dominioSistema"
                                maxlength="255"
                                placeholder="sistema.hp3c.com.ar"
                                required>
                            <small class="text-muted">
                                Ingresar solo el dominio, sin https://
                            </small>
                        </div>

                        <div class="col-12 col-md-3">
                            <label class="form-label" for="puertoSistema">
                                Puerto
                            </label>
                            <input type="number" class="form-control"
                                id="puertoSistema"
                                min="1"
                                max="65535"
                                value="443"
                                required>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-info mb-0">
                                <i class="fa-solid fa-circle-info me-2"></i>
                                Al registrar el sistema, se realizará
                                su primera verificación SSL/TLS.
                            </div>
                        </div>

                        <div class="col-12">
                            <div id="errorNuevoSistema"
                                class="alert alert-danger d-none mb-0"
                                role="alert"></div>
                        </div>

                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Cancelar
                    </button>

                    <button type="submit" class="btn btn-primary"
                        id="btnGuardarSistema">
                        <i class="fa-solid fa-floppy-disk me-1"></i>
                        Registrar sistema
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<div class="modal fade" id="modalDetalleCertificado" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-shield-halved text-primary me-2"></i>
                        Detalle del certificado SSL/TLS
                    </h5>
                    <small class="text-muted">
                        Información del sistema y certificado detectado
                    </small>
                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <!-- BODY -->
            <div class="modal-body">

                <!-- SISTEMA -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-1" id="detSistema">-</h5>
                        <span class="text-muted" id="detDominio">-</span>
                    </div>

                    <span id="detEstado" class="badge bg-secondary px-3 py-2">
                        Sin verificar
                    </span>
                </div>

                <hr>

                <!-- CERTIFICADO -->
                <h6 class="fw-bold mb-3">
                    <i class="fa-solid fa-certificate me-2"></i>
                    Información del certificado
                </h6>

                <div class="row g-3 mb-4">

                    <div class="col-12 col-md-6">
                        <label class="text-muted small">Emisor</label>
                        <div class="fw-semibold" id="detEmisor">-</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="text-muted small">Titular</label>
                        <div class="fw-semibold" id="detTitular">-</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="text-muted small">Fecha de emisión</label>
                        <div class="fw-semibold" id="detFechaEmision">-</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="text-muted small">Fecha de vencimiento</label>
                        <div class="fw-semibold" id="detFechaVencimiento">-</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="text-muted small">Días restantes</label>
                        <div class="fw-semibold" id="detDiasRestantes">-</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="text-muted small">Última verificación</label>
                        <div class="fw-semibold" id="detUltimaVerificacion">-</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="text-muted small">Origen del registro</label>
                        <div class="fw-semibold" id="detOrigen">-</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="text-muted small">Primera detección</label>
                        <div class="fw-semibold" id="detFechaDeteccion">-</div>
                    </div>

                    <div class="col-12">
                        <label class="text-muted small">Número de serie</label>
                        <div class="font-monospace small text-break" id="detNumeroSerie">-</div>
                    </div>

                    <div class="col-12">
                        <label class="text-muted small">Huella SHA-256</label>
                        <div class="font-monospace small text-break" id="detHuella">-</div>
                    </div>

                </div>

                <!-- MENSAJE DE ERROR -->
                <div id="divDetalleError" class="alert alert-warning d-none" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    <span id="detMensajeError"></span>
                </div>

                <hr>

                <!-- HISTORIAL -->
                <h6 class="fw-bold mb-3">
                    <i class="fa-solid fa-clock-rotate-left me-2"></i>
                    Últimas verificaciones
                </h6>

                <div class="table-responsive">
                    <table class="table table-sm table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Fecha y hora</th>
                                <th>Resultado</th>
                                <th>Días restantes</th>
                                <th>Observación</th>
                            </tr>
                        </thead>

                        <tbody id="tbHistorialSSL">
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    Sin registros
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>

            <!-- FOOTER -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Cerrar
                </button>
            </div>

        </div>
    </div>
</div>
@endpush

@push('scripts')
<script src="{{ asset('js/sistemas/certificados/alta.js') }}"></script>
<script src="{{ asset('js/sistemas/certificados/visualizacion.js') }}"></script>
<script src="{{ asset('js/sistemas/certificados/verificacion.js') }}"></script>
<script src="{{ asset('js/sistemas/certificados/index.js') }}"></script>
@endpush