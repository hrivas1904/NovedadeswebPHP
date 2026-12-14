{{-- resources/views/descriptivos/pdf.blade.php — detalle de un descriptivo para PDF (dompdf) --}}
@php
// un renglón por ítem, sin viñetas previas
$lineas = function ($texto) {
return array_values(array_filter(array_map(
fn ($t) => trim(preg_replace('/^[•\-\*]\s*/u', '', $t)),
explode("\n", (string) $texto)
)));
};
$genericas = array_values(array_filter($competencias, fn ($c) => $c->tipo === 'ORGANIZACIONAL'));
$especificas = array_values(array_filter($competencias, fn ($c) => $c->tipo === 'FUNCIONAL'));
$fecha = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : null;
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Descriptivo de puesto · {{ $d->nombre_puesto }}</title>
    <style>
        @page {
            margin: 2cm 1.8cm 2.2cm 1.8cm;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10pt;
            color: #222;
            line-height: 1.35;
        }

        .encabezado {
            border-bottom: 2px solid #1f3b57;
            padding-bottom: 6px;
            margin-bottom: 14px;
        }

        .encabezado h1 {
            font-size: 16pt;
            margin: 2px 0 0;
            color: #1f3b57;
        }

        .encabezado .puesto {
            font-size: 12pt;
            font-weight: bold;
            margin-top: 2px;
        }

        .encabezado .meta {
            font-size: 9pt;
            color: #555;
            margin-top: 2px;
        }

        h2 {
            font-size: 11pt;
            color: #1f3b57;
            border-bottom: 1px solid #c9d3dd;
            padding-bottom: 2px;
            margin: 14px 0 6px;
            text-transform: uppercase;
        }

        h3 {
            font-size: 10pt;
            margin: 8px 0 3px;
        }

        table.datos {
            width: 100%;
            border-collapse: collapse;
        }

        table.datos td {
            padding: 3px 6px;
            vertical-align: top;
            border-bottom: 1px solid #eee;
        }

        table.datos td.etiqueta {
            width: 32%;
            color: #555;
        }

        ul {
            margin: 2px 0 4px 16px;
            padding: 0;
        }

        li {
            margin-bottom: 2px;
        }

        p {
            margin: 2px 0 4px;
        }

        .vacio {
            color: #999;
            font-style: italic;
        }

        .competencia {
            margin-bottom: 5px;
            page-break-inside: avoid;
        }

        .competencia .nombre {
            font-weight: bold;
        }

        .competencia .desc {
            color: #444;
        }

        .bloque {
            page-break-inside: avoid;
        }

        .subtitulo {
            font-weight: bold;
            margin: 8px 0 2px;
        }
    </style>
</head>

<body>

    <div class="encabezado">
        <h1>Descriptivo de puesto</h1>
        <div class="puesto">{{ $d->nombre_puesto }}</div>
        <div class="meta">
            Versión {{ $d->version }} · {{ $d->estado }}
            @if ($d->published_at) · Publicado el {{ $fecha($d->published_at) }} @endif
        </div>
    </div>

    {{-- Identificación --}}
    <div class="bloque">
        <h2>Identificación del puesto</h2>
        <table class="datos">
            <tr>
                <td class="etiqueta">Área</td>
                <td>{{ $d->area ?: '—' }}</td>
            </tr>
            <tr>
                <td class="etiqueta">Sector / servicio</td>
                <td>{{ $d->servicio ?: '—' }}</td>
            </tr>
            <tr>
                <td class="etiqueta">Reporta a</td>
                <td>{{ $d->reporta_a ?: '—' }}</td>
            </tr>
            <tr>
                <td class="etiqueta">Supervisor directo</td>
                <td>{{ $d->supervisor_directo ?: '—' }}</td>
            </tr>
            <tr>
                <td class="etiqueta">Supervisa / personal a cargo</td>
                <td>{{ $d->supervisa_a ?: '—' }}</td>
            </tr>
        </table>
    </div>

    {{-- Propósito --}}
    <div class="bloque">
        <h2>Propósito del puesto</h2>
        @if ($d->proposito_puesto)
        @foreach ($lineas($d->proposito_puesto) as $l) <p>{{ $l }}</p> @endforeach
        @else
        <p class="vacio">Sin completar</p>
        @endif
    </div>

    {{-- Tareas --}}
    <h2>Principales tareas y responsabilidades</h2>
    @if ($items = $lineas($d->tareas))
    <ul>
        @foreach ($items as $l)
        @if (preg_match('/:\s*$/u', $l) || preg_match('/^alcance de las responsabilidades/iu', $l))
    </ul>
    <p class="subtitulo">{{ $l }}</p>
    <ul>
        @else
        <li>{{ $l }}</li>
        @endif
        @endforeach
    </ul>
    @else
    <p class="vacio">Sin completar</p>
    @endif

    {{-- Contexto --}}
    <div class="bloque">
        <h2>Contexto del puesto</h2>
        <h3>Relaciones internas</h3>
        @if ($items = $lineas($d->relaciones_internas))
        <ul>@foreach ($items as $l)<li>{{ $l }}</li>@endforeach</ul>
        @else <p class="vacio">Sin completar</p> @endif

        <h3>Relaciones externas</h3>
        @if ($items = $lineas($d->relaciones_externas))
        <ul>@foreach ($items as $l)<li>{{ $l }}</li>@endforeach</ul>
        @else <p class="vacio">Sin completar</p> @endif
    </div>

    {{-- Perfil --}}
    <div class="bloque">
        <h2>Perfil del puesto</h2>
        @foreach (['Formación' => $d->formacion, 'Experiencia' => $d->experiencia, 'Conocimientos' => $d->conocimientos] as $titulo => $texto)
        <h3>{{ $titulo }}</h3>
        @if ($items = $lineas($texto))
        <ul>@foreach ($items as $l)<li>{{ $l }}</li>@endforeach</ul>
        @else <p class="vacio">Sin completar</p> @endif
        @endforeach
    </div>

    {{-- Competencias --}}
    <h2>Competencias requeridas</h2>
    <h3>Competencias genéricas</h3>
    @forelse ($genericas as $c)
    <div class="competencia">
        <div class="nombre">{{ $c->nombre }}</div>
        @if ($c->descripcion && $c->descripcion !== 'A definir.')<div class="desc">{{ $c->descripcion }}</div>@endif
    </div>
    @empty
    <p class="vacio">Sin competencias</p>
    @endforelse

    <h3>Competencias específicas</h3>
    @forelse ($especificas as $c)
    <div class="competencia">
        <div class="nombre">{{ $c->nombre }}</div>
        @if ($c->descripcion && $c->descripcion !== 'A definir.')<div class="desc">{{ $c->descripcion }}</div>@endif
    </div>
    @empty
    <p class="vacio">Sin competencias</p>
    @endforelse

    {{-- Compromiso --}}
    <h2>Compromiso</h2>
    @foreach ([
    'Capacitación continua' => $d->capacitacion_continua,
    'Normas de calidad (ISO 9001)' => $d->normas_calidad,
    'Compromiso ambiental' => $d->compromiso_ambiental,
    'Seguridad y salud ocupacional' => $d->seguridad_salud_ocupacional,
    'Ética y confidencialidad' => $d->etica_confidencialidad,
    ] as $titulo => $texto)
    <div class="bloque">
        <h3>{{ $titulo }}</h3>
        @if ($items = $lineas($texto))
        <ul>@foreach ($items as $l)<li>{{ $l }}</li>@endforeach</ul>
        @else <p class="vacio">Sin completar</p> @endif
    </div>
    @endforeach

    {{-- Contribución --}}
    <div class="bloque">
        <h2>Contribución al Hospital</h2>
        @if ($items = $lineas($d->contribucion))
        @foreach ($items as $l) <p>{{ $l }}</p> @endforeach
        @else <p class="vacio">Sin completar</p> @endif
    </div>

</body>

</html>