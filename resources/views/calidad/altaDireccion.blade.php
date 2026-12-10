@extends('layouts.app')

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
            Calidad
        </li>
        <li class="breadcrumb-item">
            Alta dirección
        </li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center">
    <h3 class="tituloVista mb-3">Alta dirección</h3>
    @if (Auth::user()->rol === 'Administrador/a')
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAltaDescriptivo">
        Subir
    </button>
    @endif
</div>

<ul class="nav nav-tabs">
    <li class="nav-item">
        <a class="nav-link active" href="#">Planificar</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#">Hacer</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#">Verificar</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#">Actuar</a>
    </li>
</ul>

<ul class="nav nav-pills">
    <li class="nav-item">
        <a class="nav-link active" href="#">4 Contexto</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#">5 Liderazgo</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#">6 Planificación</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#">Mapa de procesos</a>
    </li>
</ul>
@endsection