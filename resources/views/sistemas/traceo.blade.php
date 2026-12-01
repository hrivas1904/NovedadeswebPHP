@extends('layouts.app')

@section('title', 'Traceo telefónico')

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
            Traceo telefónico
        </li>
    </ol>
</nav>
@endsection