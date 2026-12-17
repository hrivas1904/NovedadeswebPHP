@php
// Marca de página actual en el sidebar
$activo = fn (...$rutas) => request()->routeIs(...$rutas) ? 'active' : '';
$abierto = fn (...$rutas) => request()->routeIs(...$rutas) ? 'submenu-open' : '';
$expandido = fn (...$rutas) => request()->routeIs(...$rutas) ? 'true' : 'false';

// Usuario del estudio contable: sin menú ni alertas, solo consulta pedidos de compras
$esContable = Auth::user()->username === 'acontable';

// Iniciales del usuario para el avatar
$partesNombre = preg_split('/\s+/', trim(Auth::user()->name ?? ''));
$iniciales = mb_strtoupper(mb_substr($partesNombre[0] ?? '', 0, 1) . mb_substr($partesNombre[1] ?? '', 0, 1));

$rutasColaboradores = ['rrhh.miLegajo', 'rrhh.descriptivos.miDescriptivo', 'rrhh.edd.misEvaluaciones', 'rrhh.nominaPersonal',
'rrhh.descriptivos.index', 'rrhh.edd.index', 'rrhh.calendarioServicios', 'rrhh.cronogramaTrabajo', 'rrhh.zkteco',
'rrhh.medicos', 'rrhh.monotributistas', 'rrhh.votaciones.verVotaciones'];
$rutasNovedades = ['rrhh.novedades.misNovedades', 'rrhh.controlNovedades', 'rrhh.novedades.historico', 'rrhh.personal.solicitudes'];
$rutasFinanzas = ['administracion.homeViewFinance', 'administracion.operacionDiaView', 'administracion.presupuestarView',
'administracion.homeAnalisisView', 'administracion.movimientosView', 'administracion.saldosCuenta.index',
'administracion.importacionView', 'administracion.conciliacionesHomeView'];
$rutasCompras = ['administracion.pedidosComprasView', 'administracion.panelAdminView', 'administracion.productosProveedoresView'];
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <title>@yield('title', 'Sistema')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="vapid-key" content="{{ config('services.vapid.public_key') }}">

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">

    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/3.0.2/css/responsive.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/4.1.2/css/buttons.dataTables.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <link rel="stylesheet" href="{{ asset('css/paletaColores.css') }}">
    <link rel="stylesheet" href="{{ asset('css/botones.css') }}">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modales.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cronograma.css') }}">
    <link rel="stylesheet" href="{{ asset('css/calendario.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tickets.css') }}">
    <link rel="stylesheet" href="{{ asset('css/componentes/cssFiltroEcommerce.css') }}">
    <link rel="stylesheet" href="{{ asset('css/componentes/cssSideBar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/componentes/cssDivAvisos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/componentes/cssCards.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ayuda.css') }}">
    <link rel="stylesheet" href="{{ asset('css/componentes/cssDashboardCalidad.css') }}">
    <link rel="stylesheet" href="{{ asset('css/componentes/cssFormFloating.css') }}">
    <link rel="stylesheet" href="{{ asset('css/componentes/cssPerfilLegajo.css') }}">
</head>

<body>
    <div class="wrapper">

        <header class="topbar">
            @if (!$esContable)
            <div class="topbar-actions-group">
                <button type="button" class="topbar-action" id="mobileSidebarToggle" aria-label="Abrir menú" title="Abrir menú">
                    <i class="fa-solid fa-bars fw-bold fs-3"></i>
                </button>
            </div>
            @endif

            <div id="divBtnHome" class="mx-2 d-none d-lg-block text-white" style="cursor: pointer;">
                <div class="d-flex align-items-center gap-2">
                    <div>
                        <img src="{{ asset('img/logo-hp3c-white.png') }}" class="logo-icon" alt="HP3C" style="height: 36px; width: auto;">
                    </div>
                </div>
            </div>

            <div class="topbar-right">
                {{-- ACCIONES --}}
                @if (!$esContable)
                <div class="topbar-actions-group">

                    {{-- ALERTAS --}}
                    <div class="alertas-wrapper">
                        <button type="button" class="topbar-icon-btn position-relative" id="btnAlertas" title="Alertas" aria-label="Alertas">
                            <i class="fa-regular fa-bell"></i>
                            <span id="contadorAlertas" class="topbar-badge">0</span>
                        </button>

                        <div id="dropdownAlertas" class="dropdown-alertas">
                            <div class="card">

                                <div class="card-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold">
                                            Notificaciones
                                        </span>

                                        <button id="btnLimpiarAlertas"
                                            class="btn btn-sm text-danger p-0">
                                            Limpiar
                                        </button>
                                    </div>
                                </div>

                                <div class="card-body">
                                    <ul id="listaAlertas"
                                        class="list-unstyled mb-0">
                                    </ul>
                                </div>

                                <div class="card-footer d-flex justify-content-center">
                                    <a href="{{ route('notificaciones.panel') }}"
                                        class="btn btn-sm btn-primary w-100">
                                        Panel de Notificaciones
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div>

                    {{-- LOG --}}
                    @if (Auth::user()->rol == 'Administrador/a')
                    <a class="topbar-icon-btn" id="btnVerLog" title="Ver Log" aria-label="Ver log de transacciones" href="{{ route('logTransactView') }}">
                        <i class="fa-solid fa-table-list"></i>
                    </a>
                    @endif

                </div>
                @endif

                {{-- SEPARADOR --}}
                <div class="topbar-divider"></div>


                {{-- USUARIO --}}
                <div class="dropdown">
                    <button type="button" class="user-chip" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="user-avatar">{{ $iniciales }}</span>
                        <span class="user-info text-start">
                            <strong class="d-block">{{ Auth::user()->name }}</strong>
                            <small class="user-role d-block">{{ Auth::user()->rol ?? 'Sin rol asignado' }}</small>
                        </span>
                        <i class="fa-solid fa-chevron-down small opacity-75"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><span class="dropdown-item-text small text-muted">{{ Auth::user()->email }}</span></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            {{-- Usa el mismo formulario del pie del sidebar --}}
                            <button type="submit" form="logout-form" class="dropdown-item text-danger">
                                <i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar sesión
                            </button>
                        </li>
                    </ul>
                </div>

            </div>

        </header>

        <div class="app-body">
            <aside class="sidebar {{ $esContable ? 'd-none' : '' }}" id="sidebar">
                <div class="sidebar-body">
                    <ul class="sidebar-nav">

                        <li class="nav-section-title section-rrhh"><span class="section-dot"></span>Recursos Humanos</li>

                        @if (Auth::user()->rol === 'Administrador/a')
                        <li class="nav-item">
                            <a class="nav-link {{ $activo('rrhh.dashboard') }}" href="{{ route('rrhh.dashboard') }}">
                                <i class="fa-solid fa-chart-column"></i>
                                <span class="link-text">Dashboard</span>
                            </a>
                        </li>
                        @endif

                        <li class="nav-item has-submenu {{ $abierto(...$rutasColaboradores) }}">
                            <a class="nav-link" href="#" role="button" aria-expanded="{{ $expandido(...$rutasColaboradores) }}">
                                <i class="fa-solid fa-users"></i>
                                <span class="link-text">Colaboradores</span>
                            </a>
                            <ul class="submenu">
                                {{-- Oculto hasta corregir verMiLegajo (pasa el legajo a un SP que espera id_personal)
                                <li><a class="submenu-link {{ $activo('rrhh.miLegajo') }}" href="{{ route('rrhh.miLegajo') }}">Mi legajo</a></li>
                                --}}
                                <li><a class="submenu-link {{ $activo('rrhh.descriptivos.miDescriptivo') }}" href="{{ route('rrhh.descriptivos.miDescriptivo') }}">Mi descriptivo</a></li>
                                <li><a class="submenu-link {{ $activo('rrhh.edd.misEvaluaciones') }}" href="{{ route('rrhh.edd.misEvaluaciones') }}">Mis evaluaciones</a></li>
                                @if (Auth::user()->rol === 'Coordinador/a L2' ||
                                Auth::user()->rol === 'Administrador/a' ||
                                Auth::user()->rol === 'Coordinador/a')
                                <li><a class="submenu-link {{ $activo('rrhh.nominaPersonal') }}" href="{{ route('rrhh.nominaPersonal') }}">Colaboradores</a></li>
                                <li><a class="submenu-link {{ $activo('rrhh.descriptivos.index') }}" href="{{ route('rrhh.descriptivos.index') }}">Descriptivos</a></li>
                                <li><a class="submenu-link {{ $activo('rrhh.edd.index') }}" href="{{ route('rrhh.edd.index') }}">Evaluaciones de desempeño</a></li>
                                @endif
                                @if (Auth::user()->rol === 'Coordinador/a L2' || Auth::user()->rol === 'Administrador/a')
                                <li><a class="submenu-link {{ $activo('rrhh.calendarioServicios') }}" href="{{ route('rrhh.calendarioServicios') }}">Calendario recepción</a></li>
                                @endif
                                @if (Auth::user()->rol === 'Administrador/a')
                                <li><a class="submenu-link {{ $activo('rrhh.cronogramaTrabajo') }}" href="{{ route('rrhh.cronogramaTrabajo') }}">Cronograma de trabajo</a></li>
                                <li><a class="submenu-link {{ $activo('rrhh.monotributistas') }}" href="{{ route('rrhh.monotributistas') }}">Monotributistas</a></li>
                                @endif
                                @can('marcaciones')
                                <li><a class="submenu-link {{ $activo('rrhh.zkteco') }}" href="{{ route('rrhh.zkteco') }}">Marcaciones</a></li>
                                <li><a class="submenu-link {{ $activo('rrhh.medicos') }}" href="{{ route('rrhh.medicos') }}">Médicos</a></li>
                                @endcan
                                @if (Gate::allows('ver-votaciones'))
                                <li><a class="submenu-link {{ $activo('rrhh.votaciones.verVotaciones') }}" href="{{ route('rrhh.votaciones.verVotaciones') }}">Votaciones</a></li>
                                @endif
                            </ul>
                        </li>

                        <li class="nav-item has-submenu {{ $abierto(...$rutasNovedades) }}">
                            <a class="nav-link" href="#" role="button" aria-expanded="{{ $expandido(...$rutasNovedades) }}">
                                <i class="fa-solid fa-folder-closed"></i>
                                <span class="link-text">Novedades</span>
                            </a>
                            <ul class="submenu">
                                <li><a class="submenu-link {{ $activo('rrhh.novedades.misNovedades') }}" href="{{ route('rrhh.novedades.misNovedades') }}">Mis novedades</a></li>
                                @if (in_array(Auth::user()->rol, ['Administrador/a', 'Coordinador/a', 'Coordinador/a L2']))
                                <li><a class="submenu-link {{ $activo('rrhh.controlNovedades') }}" href="{{ route('rrhh.controlNovedades') }}">Registro de novedades</a></li>
                                <li><a class="submenu-link {{ $activo('rrhh.novedades.historico') }}" href="{{ route('rrhh.novedades.historico') }}">Histórico novedades</a></li>
                                @endif
                                <li><a class="submenu-link {{ $activo('rrhh.personal.solicitudes') }}" href="{{ route('rrhh.personal.solicitudes') }}">Solicitud adelanto sueldo</a></li>
                            </ul>
                        </li>

                        @if (Auth::user()->rol === 'Administrador/a')
                        <li class="nav-item has-submenu {{ $abierto('rrhh.parametrizacionesGenerales') }}">
                            <a class="nav-link" href="#" role="button" aria-expanded="{{ $expandido('rrhh.parametrizacionesGenerales') }}">
                                <i class="fa-solid fa-gear"></i>
                                <span class="link-text">Configuraciones</span>
                            </a>
                            <ul class="submenu">
                                <li><a class="submenu-link {{ $activo('rrhh.parametrizacionesGenerales') }}" href="{{ route('rrhh.parametrizacionesGenerales') }}">Parámetros generales</a></li>
                            </ul>
                        </li>
                        @endif

                        <!-- ===== SECCIÓN: CALIDAD ===== -->
                        @if (in_array(Auth::user()->rol, ['Administrador/a', 'Supervisor/a Calidad']))
                        <li class="nav-section-title section-calidad"><span class="section-dot"></span>Calidad</li>

                        <li class="nav-item has-submenu {{ $abierto('calidad.encuestasCalidad', 'calidad.dashboardCalidad') }}">
                            <a class="nav-link" href="#" role="button" aria-expanded="{{ $expandido('calidad.encuestasCalidad', 'calidad.dashboardCalidad') }}">
                                <i class="fa-solid fa-medal"></i>
                                <span class="link-text">Encuestas</span>
                            </a>
                            <ul class="submenu">
                                <li><a class="submenu-link {{ $activo('calidad.encuestasCalidad') }}" href="{{ route('calidad.encuestasCalidad') }}">Importar encuestas</a></li>
                                <li><a class="submenu-link {{ $activo('calidad.dashboardCalidad') }}" href="{{ route('calidad.dashboardCalidad') }}">Dashboard</a></li>
                            </ul>
                        </li>
                        @endif

                        <!-- ===== SECCIÓN: ADMINISTRACIÓN ===== -->
                        @if (Auth::user()->rol != 'Colaborador/a')
                        <li class="nav-section-title section-administracion"><span class="section-dot"></span>Administración</li>

                        @if (Gate::allows('links'))
                        <li class="nav-item">
                            <a class="nav-link {{ $activo('administracion.links.*') }}" href="{{ route('administracion.links.index') }}">
                                <i class="fa-solid fa-link" aria-hidden="true"></i>
                                <span class="link-text">Links de importación</span>
                            </a>
                        </li>
                        @endif

                        @if (Gate::any(['finanzas', 'movimientos', 'conciliaciones']))
                        <li class="nav-item has-submenu {{ $abierto(...$rutasFinanzas) }}">
                            <a class="nav-link" href="#" role="button" aria-expanded="{{ $expandido(...$rutasFinanzas) }}">
                                <i class="fa-solid fa-chart-pie"></i>
                                <span class="link-text">Gestión financiera</span>
                            </a>
                            <ul class="submenu">
                                @can('finanzas')
                                <li><a class="submenu-link {{ $activo('administracion.homeViewFinance') }}" href="{{ route('administracion.homeViewFinance') }}">Posición</a></li>
                                <li><a class="submenu-link {{ $activo('administracion.operacionDiaView') }}" href="{{ route('administracion.operacionDiaView') }}">Hoy</a></li>
                                <li><a class="submenu-link {{ $activo('administracion.presupuestarView') }}" href="{{ route('administracion.presupuestarView') }}">Presupuestar</a></li>
                                <li><a class="submenu-link {{ $activo('administracion.homeAnalisisView') }}" href="{{ route('administracion.homeAnalisisView') }}">Análisis</a></li>
                                @endcan
                                @can('movimientos')
                                <li><a class="submenu-link {{ $activo('administracion.movimientosView') }}" href="{{ route('administracion.movimientosView') }}">Movimientos</a></li>
                                @endcan
                                @can('finanzas')
                                <li><a class="submenu-link {{ $activo('administracion.saldosCuenta.index') }}" href="{{ route('administracion.saldosCuenta.index') }}">Saldos por cuenta</a></li>
                                <li><a class="submenu-link {{ $activo('administracion.importacionView') }}" href="{{ route('administracion.importacionView') }}">Importar</a></li>
                                @endcan
                                @can('conciliaciones')
                                <li><a class="submenu-link {{ $activo('administracion.conciliacionesHomeView') }}" href="{{ route('administracion.conciliacionesHomeView') }}">Conciliaciones</a></li>
                                @endcan
                            </ul>
                        </li>
                        @endif

                        <li class="nav-item has-submenu {{ $abierto(...$rutasCompras) }}">
                            <a class="nav-link" href="#" role="button" aria-expanded="{{ $expandido(...$rutasCompras) }}">
                                <i class="fa-solid fa-cart-plus"></i>
                                <span class="link-text">Gestión de compras</span>
                            </a>
                            <ul class="submenu">
                                {{-- Oculto: el pedido se carga desde "Pedidos de compras"
                                <li><a class="submenu-link {{ $activo('administracion.pedidosComprasView') }}" href="{{ route('administracion.pedidosComprasView') }}">Cargar pedido de compras</a></li>
                                --}}
                                <li><a class="submenu-link {{ $activo('administracion.panelAdminView') }}" href="{{ route('administracion.panelAdminView') }}">Pedidos de compras</a></li>
                                @if (Gate::allows('compras-catalogo'))
                                <li><a class="submenu-link {{ $activo('administracion.productosProveedoresView') }}" href="{{ route('administracion.productosProveedoresView') }}">Productos y Proveedores</a></li>
                                @endif
                            </ul>
                        </li>

                        @can('cobranzas')
                        <li class="nav-item has-submenu {{ $abierto('administracion.copagos.*') }}">
                            <a class="nav-link" href="#" role="button" aria-expanded="{{ $expandido('administracion.copagos.*') }}">
                                <i class="fa-solid fa-wallet"></i>
                                <span class="link-text">Gestión de cobranzas</span>
                            </a>
                            <ul class="submenu">
                                <li><a class="submenu-link {{ $activo('administracion.copagos.*') }}" href="{{ route('administracion.copagos.index') }}">Cobranzas IPS</a></li>
                            </ul>
                        </li>
                        @endcan
                        @endif

                        <!-- ===== SECCIÓN: RECECPIÓN ===== -->
                        @can('acceder-recepcion')
                        <li class="nav-section-title section-administracion"><span class="section-dot"></span>Recepción</li>
                        <li class="nav-item">
                            <a class="nav-link {{ $activo('recepcion.consentimientos.*') }}" href="{{ route('recepcion.consentimientos.index') }}">
                                <i class="fa-solid fa-file-circle-check"></i>
                                <span class="link-text">Consentimiento pacientes</span>
                            </a>
                        </li>
                        @endcan

                        @can('acceder-sistemas')
                        <li class="nav-section-title section-administracion"><span class="section-dot"></span>Sistemas</li>
                        <li class="nav-item">
                            <a class="nav-link {{ $activo('sistemas.certificados.*') }}" href="{{ route('sistemas.certificados.index') }}">
                                <i class="fa-brands fa-expeditedssl"></i>
                                <span class="link-text">Certificados SSL</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $activo('sistemas.traceo.*') }}" href="{{ route('sistemas.traceo.index') }}">
                                <i class="fa-solid fa-shuffle"></i>
                                <span class="link-text">Traceo telefónico</span>
                            </a>
                        </li>
                        @endcan

                        <!-- ===== SECCIÓN: AJUSTES ===== -->
                        @if (Auth::user()->rol === 'Administrador/a')
                        <li class="nav-section-title section-ajustes"><span class="section-dot"></span>USUARIOS Y PERMISOS</li>

                        <li class="nav-item">
                            <a class="nav-link {{ $activo('rrhh.administrarUsuarios') }}" href="{{ route('rrhh.administrarUsuarios') }}">
                                <i class="fa-solid fa-users-gear"></i>
                                <span class="link-text">Administrar usuarios</span>
                            </a>
                        </li>
                        @endif

                        <li class="nav-section-title section-general"><span class="section-dot"></span>General</li>

                        @if (Gate::allows('administrar') && Gate::allows('organigrama.ver'))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('rrhh.organigrama.*') ? 'active' : '' }}" href="{{ route('rrhh.organigrama.index') }}" @if(request()->routeIs('rrhh.organigrama.*')) aria-current="page" @endif>
                                <i class="fa-solid fa-sitemap" aria-hidden="true"></i>
                                <span class="link-text">Organigrama</span>
                            </a>
                        </li>
                        @endif

                        <li class="nav-item">
                            <a class="nav-link" href="https://capacitacion.hp3c.com.ar/login/index.php" target="_blank">
                                <i class="fa-solid fa-book-atlas"></i>
                                <span class="link-text">Capacitaciones</span>
                            </a>
                        </li>
                        {{-- Biblioteca: oculta en el menú, igual que en producción
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('biblioteca.*') ? 'active' : '' }}" href="{{ route('biblioteca.index') }}" @if(request()->routeIs('biblioteca.*')) aria-current="page" @endif>
                                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                                <span class="link-text">Biblioteca Organizacional</span>
                            </a>
                        </li>
                        --}}

                        <li class="nav-item">
                            <a class="nav-link {{ $activo('rrhh.ayuda') }}" href="{{ route('rrhh.ayuda') }}">
                                <i class="fa-regular fa-circle-question"></i>
                                <span class="link-text">Ayuda</span>
                            </a>
                        </li>

                    </ul>
                </div>

                <div class="sidebar-footer p-2">
                    <form id="logout-form" action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="nav-link btn-logout w-100 d-flex align-content-center">
                            <i class="bx bx-log-out fs-5 me-2"></i>
                            <span class="link-text fs-6">Cerrar sesión</span>
                        </button>
                    </form>
                </div>

            </aside>

            <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

            <main class="container-fluid content-area">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script src="https://cdn.datatables.net/2.3.5/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.5/js/dataTables.bootstrap5.min.js"></script>

    <script src="https://cdn.datatables.net/responsive/3.0.2/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/3.0.2/js/responsive.bootstrap5.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

    <script src="https://cdn.datatables.net/buttons/3.0.0/js/dataTables.buttons.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.0/js/buttons.bootstrap5.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

    <script src="https://cdn.datatables.net/buttons/3.0.0/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.0/js/buttons.print.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>

    <script src="{{ asset('js/home/alertas.js') }}"></script>
    <script src="{{ asset('js/home/darkMode.js') }}"></script>
    <script src="{{ asset('js/sideBar.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.forEach(function(tooltipTriggerEl) {
                new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>

    <script>
        const VAPID_PUBLIC_KEY = $('meta[name="vapid-key"]').attr('content');
    </script>

    <script src="/js/push.js"></script>

    @stack('modals')
    @stack('scripts')

</body>

</html>