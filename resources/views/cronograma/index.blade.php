@extends('layouts.app')

@section('title', 'Cronograma de trabajo')

{{--
    Módulo Cronograma de trabajo.
    Pantalla portada del artefacto HP3C_Cronogramas.jsx: el marcado de abajo es el del artefacto,
    sin la barra propia (se usa el encabezado y el menú del sistema) y sin exportar JSON.
    La lógica está en public/js/cronograma/cronograma.js y los estilos en public/css/cronograma/cronograma.css.
--}}

@section('content')
<link rel="stylesheet" href="{{ asset('css/cronograma/cronograma.css') }}?v={{ filemtime(public_path('css/cronograma/cronograma.css')) }}">

<div class="hp3c-root" id="cronoRoot" data-theme="light">
<header>
 <div class="hrow">
  <span class="nav"><button id="pv" title="Mes anterior">‹</button><select id="pe"></select><button id="nx" title="Mes siguiente">›</button></span>
  <span class="crumb"><select id="ar"></select><span class="sepx">›</span><select id="sb"></select></span>
  <span class="estado" id="est"></span>
  <span class="sp"></span>
  <button id="pub2" title="Se habilita en la fase 5">Publicar cronograma</button>
  <button id="ack2" title="Se habilita en la fase 5">Acuse de recibo</button>
  <button class="pri" id="env" title="Se habilita en la fase 5">Enviar novedades</button>
  <button class="bell" id="bell" title="Avisos del período">🔔<i id="bellN">0</i></button>
 </div>
 <div class="hrow tb">
  @if ($esAdmin)
  <button id="ga">Configuración</button>
  @endif
  <button id="cp" title="Copiar personas y descansos del mes anterior">Copiar mes ant.</button>
  <button id="brush" data-ac="brush" title="Elegí el pincel y arrastrá sobre la grilla"></button>
  <button id="un" title="Deshacer (Ctrl+Z)">↶ Deshacer</button>
  <span class="div"></span>
  <span class="srch"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
   <input id="bq" placeholder="Buscar persona o legajo…" autocomplete="off"><button id="bqx" title="Limpiar">✕</button></span>
  <span class="div"></span>
  <button id="xt" title="Comparar el cronograma con las marcas del reloj (se habilita en la fase 4)">Tarja</button>
  <button id="td" title="Tablero del día">Día</button>
  <button id="eq" title="Indicadores de equidad">Equidad</button>
  <button id="cz" title="Horas, puntualidad y novedades a liquidar">Cierre del mes</button>
  <span class="div"></span>
  <button id="ep">PDF / Imprimir</button>
  <span class="sp"></span>
  <button id="th" title="Modo oscuro">◐</button>
  <button id="ec" title="Exportar CSV">CSV</button>
 </div>
</header>
<main>
 <div class="ptitle"><h1 id="pth">Cronograma de trabajo</h1>
  <span class="ctx" id="ptc"></span><span class="sp"></span><span class="ctx" id="ptr"></span></div>
 <div id="bn"></div>
 <div class="tglt" id="tglt"></div>
 <div class="tiles" id="tiles"></div>
 <div class="card" id="card"><table id="t"></table></div>
 <div class="legend" id="lg"></div>
 <div class="panel" id="pn"></div>
</main>
<div id="pop"></div>
<div class="ov" id="ov"><div class="mdl" id="md">
 <div class="top"><h2 id="mdt"></h2><div class="sub" id="mds"></div>
  <div class="fl"><input id="mdq" placeholder="Buscar por nombre o legajo…" autocomplete="off">
   <select id="mda"></select>
   <label style="display:flex;align-items:center;gap:6px;font-size:11.5px;color:var(--ink2);white-space:nowrap">
    <input type="checkbox" id="mdd" style="width:15px;height:15px;padding:0;flex:none"> Sólo sin asignar</label></div></div>
 <div class="lst" id="mdl"></div>
 <div class="bot"><span class="sub" id="mdn"></span><span class="sp"></span><button id="mdx">Cancelar</button></div>
</div></div>
<div class="ov" id="ova"><div class="mdl" id="ma">
 <div class="top"><h2>Configuración</h2><div class="sub" id="masub"></div>
  <div class="fl" id="matabs"></div></div>
 <div class="two" id="mados"><div class="l" id="mal"></div><div class="r" id="mar"></div></div>
 <div class="r" id="macat" style="display:none;overflow:auto;padding:14px 16px"></div>
 <div class="r" id="mafer" style="display:none;overflow:auto;padding:14px 16px"></div>
 <div class="r" id="maper" style="display:none;overflow:auto;padding:14px 16px"></div>
 <div class="bot"><span class="sub" id="man"></span><span class="sp"></span><button class="pri" id="max">Listo</button></div>
</div></div>
<div class="ov" id="ovp"><div class="mdl" id="mp">
 <div class="top"><h2 id="mpt"></h2><div class="sub" id="mps"></div></div>
 <div class="r" style="overflow:auto;padding:14px 16px" id="mpc"></div>
 <div class="bot"><span class="sp"></span><button class="pri" id="mpx">Cerrar</button></div>
</div></div>
<div class="ov" id="ovd"><div class="mdl" id="mdp" style="max-width:560px">
 <div class="top"><h2>Exportar el cronograma a PDF</h2>
  <div class="sub">Se abre el diálogo de impresión del navegador. Elegí “Guardar como PDF”, orientación horizontal y tamaño A4.</div></div>
 <div style="padding:14px 16px;overflow:auto" id="dpc"></div>
 <div class="bot"><span class="sp"></span><button id="dpx">Cancelar</button><button class="pri" id="dpg">Generar PDF</button></div>
</div></div>
<div class="ov" id="ovt"><div class="mdl" id="mt">
 <div class="top"><h2 id="mtt"></h2><div class="sub" id="mts"></div></div>
 <div style="overflow:auto;padding:14px 16px" id="mtc"></div>
 <div class="bot"><span class="sp"></span><button class="pri" id="mtx">Cerrar</button></div></div></div>
<div class="ov" id="ove"><div class="mdl" id="me">
 <div class="top"><h2 id="met"></h2><div class="sub" id="mes"></div></div>
 <div style="overflow:auto;padding:10px 16px" id="mec"></div>
 <div class="bot"><span class="sp"></span><button class="pri" id="mex">Cerrar</button></div></div></div>
<div class="ov" id="ovc"><div class="mdl" id="mc">
 <div class="top"><h2 id="mct">Cruce con la tarja del reloj</h2><div class="sub" id="mcs"></div></div>
 <div style="overflow:auto;padding:14px 16px" id="mcc"></div>
 <div class="bot"><span class="sp"></span><button id="mcx">Cerrar</button></div></div></div>
<div class="ov" id="ovv"><div class="mdl" id="mv">
 <div class="top"><h2 id="mvt"></h2><div class="sub" id="mvs"></div></div>
 <div style="overflow:auto;padding:14px 16px" id="mvc"></div>
 <div class="bot"><span class="sp"></span><button id="mvc2">Cancelar</button><button class="pri" id="mvg">Aplicar</button></div></div></div>
<div class="ov" id="ovz"><div class="mdl" id="mz" style="max-width:1240px">
 <div class="top"><h2 id="mzt"></h2><div class="sub" id="mzs"></div>
  <div class="fl" id="mzn"></div></div>
 <div style="overflow:auto;padding:14px 16px" id="mzc"></div>
 <div class="bot"><span class="sub" id="mzf"></span><span class="sp"></span>
  <button id="mzx">Cerrar</button><button class="pri" id="mzd">Exportar CSV</button></div></div></div>
<div id="print"></div>
<div id="toast"></div>
<footer>Atajos: Ctrl+Z deshace el último cambio de la grilla, Ctrl+P exporta a PDF, Alt+← y Alt+→ cambian de mes, y se puede arrastrar sobre la grilla para pintar varios días con el pincel. Cada cambio se guarda en el momento.</footer>
</div>

<script>
    window.CRONOGRAMA = {
        esAdmin: @json($esAdmin),
        usuario: @json($usuario),
        csrf: @json(csrf_token()),
        rutas: {
            base: @json(url('rrhh/cronograma')),
            parametrizacion: @json(url('rrhh/ajustes/parametrización')),
        },
    };
</script>
@endsection

@push('scripts')
<script src="{{ asset('js/cronograma/cronograma.js') }}?v={{ filemtime(public_path('js/cronograma/cronograma.js')) }}"></script>
@endpush
