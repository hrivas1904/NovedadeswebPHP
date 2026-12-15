/*
 * Módulo Cronograma de trabajo — pantalla principal.
 *
 * La lógica de la pantalla es la del artefacto HP3C_Cronogramas.jsx (función
 * createCronogramas), portada casi sin cambios. Este archivo le agrega:
 *  - CronogramaApi: llamadas a /rrhh/cronograma/* (cada acción se guarda en el momento).
 *  - CronogramaDatos: traduce las filas de los SP_CRONOG_* al objeto DATA del artefacto.
 *  - Dentro de createCronogramas, cada cambio respecto del artefacto está marcado con "[BD]".
 *
 * Identificadores en DATA (el artefacto usa claves de texto):
 *  áreas 'A'+ID_AREA · servicios 'S'+ID_SERVICIOS ('S0' = General, área sin servicios)
 *  turnos 'T'+id · funciones 'F'+id · personas String(legajo)
 *  conceptos: código propio (T, DES, LIB, SIND) o la abreviatura de la novedad.
 */
(function () {
'use strict';

const CFG = window.CRONOGRAMA || { rutas: {} };

// ---------------------------------------------------------------------
// API
// ---------------------------------------------------------------------
const CronogramaApi = {
  async pedir(metodo, ruta, cuerpo) {
    const r = await fetch(CFG.rutas.base + ruta, {
      method: metodo,
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CFG.csrf,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: cuerpo === undefined ? undefined : JSON.stringify(cuerpo),
    });
    let j = null;
    try { j = await r.json(); } catch (e) { /* respuesta sin JSON */ }
    if (!r.ok || !j || j.ok === false) {
      let msg = j && (j.message || (j.errors && Object.values(j.errors)[0] && Object.values(j.errors)[0][0]));
      if (r.status === 419) msg = 'La sesión venció: recargá la página.';
      throw new Error(msg || ('No se pudo guardar (error ' + r.status + ').'));
    }
    return j.data;
  },
  get(r) { return this.pedir('GET', r); },
  post(r, b) { return this.pedir('POST', r, b || {}); },
  patch(r, b) { return this.pedir('PATCH', r, b || {}); },
  del(r) { return this.pedir('DELETE', r); },
};

// ---------------------------------------------------------------------
// Traducción base de datos -> DATA del artefacto
// ---------------------------------------------------------------------
const CronogramaDatos = {
  idArea: aid => +String(aid).slice(1),
  idServ: sid => (sid === 'S0' ? null : +String(sid).slice(1)),
  idTurno: t => +String(t).slice(1),
  idFun: f => +String(f).slice(1),
  uni(tv) {
    const t = String(tv || '').toLowerCase();
    return t.startsWith('hora') ? 'horas' : t.startsWith('unid') ? 'unidades' : t.startsWith('peso') ? 'pesos' : 'días';
  },
  hm(x) { const [a, b] = String(x).split(':').map(Number); return a * 60 + b; },
  edad(f) {
    if (!f) return null;
    const n = new Date(f + 'T00:00:00'), h = new Date();
    let e = h.getFullYear() - n.getFullYear();
    if (h.getMonth() < n.getMonth() || (h.getMonth() === n.getMonth() && h.getDate() < n.getDate())) e--;
    return e;
  },
  antig(f) {
    if (!f) return '';
    const i = new Date(f + 'T00:00:00'), h = new Date();
    let m = (h.getFullYear() - i.getFullYear()) * 12 + (h.getMonth() - i.getMonth());
    if (h.getDate() < i.getDate()) m--;
    if (m < 0) return '';
    const a = Math.floor(m / 12), r = m % 12;
    return (a ? a + (a === 1 ? ' año' : ' años') : '') + (a && r ? ' ' : '') + (r || !a ? r + (r === 1 ? ' mes' : ' meses') : '');
  },

  construir(raw) {
    const DATA = {
      areas: [], personal: [], novedades: [], feriados: [], periodos: {}, ordenPeriodos: [],
      cronograma: {}, puestosMax: 12, plantillasTurno: {}, ingresos: {},
    };

    // conceptos (CRONOG_CONCEPTOS + novedades)
    const usados = new Set();
    DATA.__cid = {};
    raw.conceptos.forEach(c => {
      if (+c.activo !== 1) return;
      let cod = c.codigo || String(c.sigla || '').toUpperCase().replace(/[^A-Z0-9_]/g, '') || ('N' + c.id_novedad);
      if (cod === 'FER') cod = 'FERT'; // el artefacto llama FERT al feriado trabajado
      if (usados.has(cod)) cod = cod + '_' + c.id_concepto;
      usados.add(cod);
      const x = {
        idc: +c.id_concepto, idNov: c.id_novedad == null ? null : +c.id_novedad, cod,
        desc: c.descripcion, ab: c.sigla || cod, fam: c.familia, uso: c.uso,
        trab: +c.cuenta_trabajado, desc_: +c.cuenta_descanso, prorr: +c.descuenta_regimen,
        gen: +c.genera_novedad, codLiq: c.cod_liq || '', uni: c.id_novedad ? this.uni(c.tipo_valor) : '',
        resp: +c.requiere_respaldo, frec: +c.frecuente, lim: c.limite == null ? null : +c.limite,
      };
      DATA.novedades.push(x);
      DATA.__cid[x.idc] = x;
    });

    // áreas, servicios (subáreas), turnos y funciones
    const por = (arr, k) => arr.reduce((o, x) => ((o[x[k]] = o[x[k]] || []).push(x), o), {});
    const servA = por(raw.servicios, 'id_area'), turA = por(raw.turnos, 'id_area'), funA = por(raw.funciones, 'id_area');
    raw.areas.forEach(a => {
      const subareas = (servA[a.id_area] || []).map(s => ({ id: 'S' + s.id_servicio, nombre: s.nombre, idDb: +s.id_servicio }));
      if (!subareas.length) subareas.push({ id: 'S0', nombre: 'General', idDb: null });
      const turnos = {};
      let tol = null;
      (turA[a.id_area] || []).forEach(t => {
        const ini = t.ini || '', fin = t.fin || '';
        const o = { nombre: t.nombre, ini, fin, cruza: +t.cruza === 1 || !!(ini && fin && fin <= ini), idDb: +t.id_turno, activo: +t.activo };
        let dow = null;
        try { dow = t.dow_json ? JSON.parse(t.dow_json) : null; } catch (e) { dow = null; }
        if (Array.isArray(dow) && dow.length && dow.length < 7) o.dow = dow.map(Number).sort((x, y) => x - y);
        if (ini && fin && t.horas_computadas != null) {
          const real = (this.hm(fin) + (o.cruza ? 1440 : 0) - this.hm(ini)) / 60;
          if (Math.abs(+t.horas_computadas - real) > 0.01) o.hsComp = +t.horas_computadas;
        }
        if (tol === null && t.tolerancia_ingreso != null) tol = +t.tolerancia_ingreso;
        turnos['T' + t.id_turno] = o;
      });
      const funciones = (funA[a.id_area] || []).map(f => ({
        cod: 'F' + f.id_funcion, lab: f.nombre, ini: String(f.codigo || f.nombre || '?').charAt(0).toUpperCase(),
        codLiq: f.cod_liq || '', uni: this.uni(f.tipo_valor) === 'horas' ? 'horas' : 'días', idDb: +f.id_funcion, activo: +f.activo,
      }));
      DATA.areas.push({
        id: 'A' + a.id_area, idDb: +a.id_area, nombre: a.nombre, subareas, turnos, funciones,
        tolIn: tol ?? 10, tolOut: tol ?? 10, puestosDefault: 3,
      });
    });
    DATA.__areasEditables = (raw.areasEditables || []).map(id => 'A' + id);

    // personal
    raw.personal.forEach(p => {
      const g = String(p.genero || '').toUpperCase();
      DATA.personal.push({
        id: String(p.legajo), legajo: +p.legajo, nombre: p.nombre, area: p.area || 'Sin área', idArea: p.id_area,
        categoria: p.categoria || '', servicio: p.servicio || '', regimen: +p.regimen || 0,
        noche: +p.noche ? 1 : 0, uti: +p.uti ? 1 : 0, enMaestro: +p.activo === 1,
        nac: p.nac, edad: this.edad(p.nac), genero: g.startsWith('F') ? 'F' : (g.startsWith('M') ? 'M' : ''),
        titulo: p.titulo === 'SI' ? 1 : 0, conv: p.convenio || '', coord: p.coordinador === 'SI' ? 1 : 0,
        ingreso: p.ingreso, prueba: p.prueba, egreso: p.egreso, antig: this.antig(p.ingreso), idTramo: p.id_tramo,
      });
      if (p.ingreso) DATA.ingresos[String(p.legajo)] = p.ingreso;
    });

    // feriados (eventos_programados). En el artefacto verif = 1 significa "falta verificar".
    raw.feriados.forEach(f => {
      DATA.feriados.push({
        id: +f.id_evento, f: f.fecha, n: f.titulo,
        tipo: String(f.tipo || '').replace(/^Feriado\s*/i, '').toLowerCase() || 'nacional',
        clase: f.caracter || 'inamovible', verif: +f.verificado === 1 ? 0 : 1,
      });
    });

    this.cargarPeriodos(DATA, raw.periodos);
    return DATA;
  },

  cargarPeriodos(DATA, filas) {
    const viejos = DATA.periodos;
    DATA.periodos = {};
    filas.forEach(p => {
      DATA.periodos[p.periodo] = {
        dias: +p.dias, primerDia: +p.primer_dia, vis: +p.visible,
        asign: +p.asignaciones, pubs: +p.publicaciones,
      };
    });
    DATA.ordenPeriodos = Object.keys(DATA.periodos).sort();
    Object.keys(DATA.cronograma).forEach(k => { if (!DATA.periodos[k]) delete DATA.cronograma[k]; });
    DATA.ordenPeriodos.forEach(k => { if (!DATA.cronograma[k]) DATA.cronograma[k] = {}; });
    return viejos;
  },

  cargarGrilla(DATA, per, filas) {
    const C = {};
    const json = v => (v == null ? {} : (typeof v === 'string' ? JSON.parse(v) : v));
    filas.forEach(r => {
      const A = C['A' + r.id_area] = C['A' + r.id_area] || {};
      const S = A['S' + (r.id_servicio || 0)] = A['S' + (r.id_servicio || 0)] || {};
      const k = 'T' + r.id_turno;
      const g = S[k] = S[k] || { puestos: +r.puestos, dotacionMinima: +r.dotacion_minima, slots: [] };
      if (r.id_slot == null) return;
      const novedades = {}, funciones = {};
      Object.entries(json(r.novedades)).forEach(([d, idc]) => {
        const x = DATA.__cid[idc];
        if (x) novedades[String(d)] = x.cod;
      });
      Object.entries(json(r.funciones)).forEach(([d, ids]) => {
        funciones[String(d)] = (ids || []).map(i => 'F' + i);
      });
      g.slots.push({ id: +r.id_slot, personaId: String(r.legajo), rol: r.rol, novedades, funciones });
    });
    DATA.cronograma[per] = C;
    DATA.__cargados.add(per);
  },
};

function createCronogramas(ROOT, DATA, TARJA) {
  const ON = [];        // listeners de document/window, para sacarlos después
  const PORTALES = [];  // limpiadores de los nodos de impresión
  const W = {};         // lo que en el prototipo vivía en window.__ctx / __csv

DATA.feriados=DATA.feriados||[];
let FERIADOS={};
function reFER(){FERIADOS={};DATA.feriados.forEach(x=>{const p=FERIADOS[x.f];
 if(!p||(p.clase==='nolab'&&x.clase!=='nolab'))FERIADOS[x.f]=x;});}
reFER();
DATA.novedades.forEach(x=>{if(x.frec===undefined)x.frec=0;if(!x.uso)x.uso='crono';});
let NV={}; function reNV(){NV={};DATA.novedades.forEach(x=>NV[x.cod]=x);}
reNV();
const FAM={trab:'Trabajo',tesp:'Trabajo especial',desc:'Descanso',vac:'Vacaciones',sal:'Salud',per:'Permisos y licencias',neg:'Sin justificar / disciplina',esp:'Guardia pasiva',lib:'Sin asignar',sind:'Sin definir',adic:'Adicionales'};
const USOS={crono:'Se asigna en el cronograma',auto:'La calcula el sistema',manual:'Se carga a mano en Novedades'};
const USOSC={crono:'Cronograma',auto:'Sistema',manual:'Manual'};
const sv=p=>`<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${p}</svg>`;
const ICO={
 ocupados:sv('<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'),
 sinasignar:sv('<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/>'),
 descansos:sv('<path d="M20 14a8 8 0 1 1-8.5-8 6.2 6.2 0 0 0 8.5 8z"/>'),
 funciones:sv('<path d="M12 3l2.3 5 5.5.6-4.1 3.7 1.2 5.4L12 15l-4.9 2.7 1.2-5.4L4.2 8.6 9.7 8z"/>'),
 dot:sv('<path d="M10.3 3.6 1.9 18a2 2 0 0 0 1.7 3h16.8a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>'),
 sindesc:sv('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'),
 sindefinir:sv('<circle cx="12" cy="12" r="9"/><path d="M9.2 9.2a3 3 0 0 1 5.6 1.3c0 2-2.8 2.5-2.8 4M12 17h.01"/>'),
 doble:sv('<rect x="3" y="3" width="12" height="12" rx="2"/><path d="M9 21h10a2 2 0 0 0 2-2V9"/>')};
const DOW=['D','L','M','M','J','V','S'];
const MES={'01':'enero','02':'febrero','03':'marzo','04':'abril','05':'mayo','06':'junio','07':'julio',
 '08':'agosto','09':'septiembre','10':'octubre','11':'noviembre','12':'diciembre'};
const P={}; DATA.personal.forEach(p=>P[p.id]=p);
DATA.areas.forEach(a=>{if(a.tolIn===undefined)a.tolIn=10;if(a.tolOut===undefined)a.tolOut=10;});
// [BD] período y área iniciales según la base y los permisos del usuario
const API=CronogramaApi, CD=CronogramaDatos;
const AREAS_ED=DATA.__areasEditables.length?DATA.__areasEditables:DATA.areas.map(a=>a.id);
const FASE5='Publicar, acuse de recibo y envío de novedades se habilitan en la fase 5.';
const areaIni=DATA.areas.find(a=>AREAS_ED.includes(a.id)&&Object.keys(a.turnos).length)
 ||DATA.areas.find(a=>AREAS_ED.includes(a.id))||DATA.areas[0];
let PER=DATA.__per, AR=areaIni.id, SB=areaIni.subareas[0].id, MD=null, MA=areaIni.id, CONF=null;
// [BD] ---- sincronización con la base ----
function ubi(sid){return {periodo:PER,id_area:CD.idArea(AR),id_servicio:CD.idServ(sid)};}
async function recargar(per){per=per||PER;
 try{CD.cargarGrilla(DATA,per,await API.get('/grilla/'+per));}
 catch(e){toast('No se pudo recargar el cronograma: '+e.message);}
 invCache();render();}
function fallo(e){toast((e&&e.message)||'No se pudo guardar el cambio.');recargar();}
function diasPayload(sl,ds){return ds.map(d=>{const k=String(d),e=sl.novedades[k],nv=e?NV[e]:null;
 return {d:+d,c:nv&&e!==baseEst(sl)?nv.idc:null,f:(sl.funciones[k]||[]).map(CD.idFun)};});}
function guardarDias(sl,ds,op,det){
 if(!sl||!ds||!ds.length)return Promise.resolve();
 if(sl._pend)return sl._pend.then(()=>guardarDias(sl,ds,op,det));
 if(!sl.id){fallo(new Error('El puesto todavía no se guardó.'));return Promise.resolve();}
 return API.post('/slots/'+sl.id+'/dias',{dias:diasPayload(sl,ds),operacion:op,detalle:det||null}).catch(fallo);}
let BRUSH={p:'DES',f:[]}, UNDO=[], DRAG=null, VERCRUCE=false, CICLO=null;
let HL=new Set(), TILES=true, BARRA=true, FLASH=null, BQ='';
const HLon=k=>HL.has(k);
function HLtoggle(k){if(HL.has(k))HL.delete(k);else HL.add(k);}
const ALL='__ALL__';
const subsVis=()=>SB===ALL?area().subareas.map(s=>s.id):[SB];
const sbDe=b=>b&&b.dataset&&b.dataset.s?b.dataset.s:(SB===ALL?area().subareas[0].id:SB);
function cerrado(){const k=PER+'|'+AR+'|'+(SB===ALL?area().subareas[0].id:SB);return !!(PUB[k]&&PUB[k].cerrado);}
function bloqueado(){let c=false;subsVis().forEach(s=>{const k=PER+'|'+AR+'|'+s;if(PUB[k]&&PUB[k].cerrado)c=true;});return c;}
function irA_dia(d,t,i,s){if(s&&s!==SB&&SB!==ALL){SB=s;}
 FLASH={d,t,i:i===undefined?null:i,s:s||null};render();
 setTimeout(()=>{const el=ROOT.querySelector('.flash');
  if(el)el.scrollIntoView({behavior:'smooth',block:'center',inline:'center'});},60);
 setTimeout(()=>{FLASH=null;render();},4200);}
const PUB={};
const fechaISO=d=>PER+'-'+String(d).padStart(2,'0');
const esFeriado=d=>{const x=FERIADOS[fechaISO(d)];return x?x.n:null;};
const ferObj=d=>FERIADOS[fechaISO(d)]||null;
const esFerPago=d=>{const x=FERIADOS[fechaISO(d)];return !!(x&&x.clase!=='nolab');};
const mmdd=s=>s?String(s).slice(5,10):'';
const cumpleDia=(p,d)=>!!(p.nac&&mmdd(p.nac)===fechaISO(d).slice(5,10));
const pruebaDia=(p,d)=>!!(p.prueba&&p.prueba===fechaISO(d));
function cumplesMes(){const c=cur(),out=[];const vis=new Set();
 DATA.areas.forEach(x=>x.subareas.forEach(s=>codes(x).forEach(tt=>
  cel(PER,x.id,s.id,tt).slots.forEach(sl=>{const p=P[sl.personaId];
   if(!p||!p.nac||vis.has(p.id))return; vis.add(p.id);
   const md=mmdd(p.nac); if(md.slice(0,2)!==PER.slice(5))return;
   out.push({p,d:+md.slice(3,5),area:x.nombre,sub:s.nombre});}))));
 return out.filter(x=>x.d>=1&&x.d<=c.dias).sort((a,b)=>a.d-b.d);}
function pruebasMes(){const c=cur(),out=[],vis=new Set();
 DATA.areas.forEach(x=>x.subareas.forEach(s=>codes(x).forEach(tt=>
  cel(PER,x.id,s.id,tt).slots.forEach(sl=>{const p=P[sl.personaId];
   if(!p||!p.prueba||vis.has(p.id))return; vis.add(p.id);
   if(p.prueba.slice(0,7)!==PER)return;
   out.push({p,d:+p.prueba.slice(8,10),area:x.nombre,sub:s.nombre});}))));
 return out.sort((a,b)=>a.d-b.d);}
const hm=x=>{const[a,b]=x.split(':').map(Number);return a*60+b;};
function marcasDe(leg,d){const T=TARJA[PER];if(!T||leg==null)return null;
 const m=T.marcas[String(leg)];if(!m)return null;return m[String(d)]||[];}
function hayTarja(){return !!TARJA[PER];}
function cruce(sl,d,tn){const p=P[sl.personaId];
 if(!hayTarja()||p.legajo==null)return null;
 const T=TARJA[PER].marcas[String(p.legajo)];
 if(!T)return {e:'SIN_LEGAJO_EN_TARJA'};
 const pts=[];[d-1,d,d+1].forEach(x=>{(T[String(x)]||[]).forEach(h=>pts.push(x*1440+hm(h)));});
 const e=est(sl,d),trabaja=TRAB(e);
 if(!tn.ini||e==='SIND')return null;
 const rg=TARJA[PER];
 if((rg.desde&&d<rg.desde)||(rg.hasta&&d>rg.hasta))return {e:'FUERA_DE_TARJA'};
 const t0=d*1440+hm(tn.ini), t1=d*1440+hm(tn.fin)+(tn.cruza?1440:0);
 const near=(t,tol)=>{let b=null;pts.forEach(x=>{const g=Math.abs(x-t);if(g<=tol&&(b===null||g<Math.abs(b-t)))b=x;});return b;};
 const ent=near(t0,75), sal=near(t1,105);
 const fmt=x=>x===null?'':String(Math.floor((x%1440)/60)).padStart(2,'0')+':'+String(x%60).padStart(2,'0');
 const a0=DATA.areas.find(x=>Object.values(x.turnos).includes(tn))||area();
 const tolI=a0.tolIn??10, tolO=a0.tolOut??10;
 const tarde=ent!==null?Math.max(0,Math.round(ent-t0-tolI)):0;
 const antes=sal!==null?Math.max(0,Math.round(t1-sal-tolO)):0;
 if(trabaja){
  if(ent!==null&&sal!==null)return {e:'OK',ent:fmt(ent),sal:fmt(sal),hs:Math.round((sal-ent)/6)/10,tarde,antes};
  if(ent!==null)return {e:'FALTA_SALIDA',ent:fmt(ent),tarde};
  if(sal!==null)return {e:'FALTA_ENTRADA',sal:fmt(sal),antes};
  return {e:'SIN_MARCA'};}
 const propias=(T[String(d)]||[]);
 if(propias.length&&e==='DES')return {e:'MARCO_EN_FRANCO',ent:propias[0]};
 return {e:'SIN_MARCA_OK'};}
let _TQ=null,_TQP=null;
function invCache(){_TQ=null;}
function turnosDe(pid){
 if(!_TQ||_TQP!==PER){_TQ={};_TQP=PER;
  DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>{const tn=a.turnos[t];if(!tn.ini)return;
   cel(PER,a.id,s.id,t).slots.forEach(sl=>{(_TQ[sl.personaId]=_TQ[sl.personaId]||[]).push({a,s,t,tn,sl});});})));}
 return _TQ[pid]||[];}
function realDia(pid,d){let hs=0,tarde=0,antes=0,ok=0,inc=0,sin=0;
 turnosDe(pid).forEach(x=>{const z=cruce(x.sl,d,x.tn);if(!z||z.e==='FUERA_DE_TARJA')return;
  if(z.e==='OK'){const dc=durComp(x.tn),dr=durTurno(x.tn);hs+=(dc!==dr?dc:z.hs);ok++;tarde+=z.tarde||0;antes+=z.antes||0;}
  else if(z.e==='FALTA_SALIDA'||z.e==='FALTA_ENTRADA'){inc++;tarde+=z.tarde||0;antes+=z.antes||0;}
  else if(z.e==='SIN_MARCA')sin++;});
 return {hs,tarde,antes,ok,inc,sin};}
function trabajaDia(pid,d){return turnosDe(pid).some(x=>TRAB(est(x.sl,d)));}
function sinDescanso(pid){const c=cur(),ts=turnosDe(pid),W=[];
 for(let d=1;d<=c.dias;d++)W.push(ts.some(x=>TRAB(est(x.sl,d))));
 for(let d=1;d<=c.dias-6;d++){let libre=false;
  for(let k=d;k<d+7;k++)if(!W[k-1]){libre=true;break;}
  if(!libre)return {d1:d,d2:d+6};}
 return null;}
function progDia(pid,d){let hs=0;turnosDe(pid).forEach(x=>{if(!TRAB(est(x.sl,d)))return;hs+=durComp(x.tn);});return hs;}
function noDisp(pid,d){return turnosDe(pid).some(x=>NODISP(est(x.sl,d)));}
function semanas(){const c=cur(),out=[];let ini=1;
 for(let d=1;d<=c.dias;d++){const dw=(c.primerDia+d-1)%7;
  if(dw===1&&d>ini){out.push([ini,d-1]);ini=d;}}
 out.push([ini,c.dias]);return out;}
function extrasPersona(pid){const p=P[pid],reg=+p.regimen||0,c=cur(),out=[];
 semanas().forEach(([a1,b1])=>{const n=b1-a1+1;let disp=0,real=0,prog=0,over48=0;
  for(let d=a1;d<=b1;d++){if(!noDisp(pid,d))disp++;real+=realDia(pid,d).hs;prog+=progDia(pid,d);}
  const base=Math.round(reg*disp/7*10)/10;
  const usa=hayTarja()?real:prog;
  const ex=Math.round(Math.max(0,usa-base)*10)/10;
  over48=Math.round(Math.max(0,usa-48)*10)/10;
  if(usa>0||ex>0)out.push({d1:a1,d2:b1,dias:n,disp,base,real:Math.round(real*10)/10,
   prog:Math.round(prog*10)/10,usa:Math.round(usa*10)/10,ex,over48,parcial:n<7});});
 return out;}
function tramos(ds){const s=ds.slice().sort((a,b)=>a-b),r=[];let i=0;
 while(i<s.length){let j=i;while(j+1<s.length&&s[j+1]===s[j]+1)j++;r.push([s[i],s[j]]);i=j+1;}return r;}
function novedadesMes(){const c=cur(),out=[];
 const pids=[...new Set(DATA.areas.flatMap(a=>a.subareas.flatMap(s=>codes(a).flatMap(t=>
   cel(PER,a.id,s.id,t).slots.map(sl=>sl.personaId)))))];
 pids.forEach(pid=>{const p=P[pid];
  const tsAll=[];DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>
   cel(PER,a.id,s.id,t).slots.forEach(sl=>{if(sl.personaId===pid)tsAll.push({a,s,t,tn:a.turnos[t],sl});}))));
  const porCod={},funD={},extra={UTI:[],NOCHE:[]};
  for(let d=1;d<=c.dias;d++){
   tsAll.forEach(x=>{const e=est(x.sl,d),nv=NV[e];
    if(nv&&nv.gen&&!nv.trab){(porCod[e]=porCod[e]||[]).includes(d)||porCod[e].push(d);}
    if(!TRAB(e)||!x.tn.ini)return;
    if(nv&&nv.gen&&nv.trab){
     if(e==='FERT'){const z=cruce(x.sl,d,x.tn);
      if(hayTarja()&&z&&['SIN_MARCA','MARCO_EN_FRANCO'].includes(z.e))return;}
     (porCod[e]=porCod[e]||[]).includes(d)||porCod[e].push(d);}
    if(esFerPago(d)&&NV.FERT&&NV.FERT.gen&&e!=='FERT'){const z=cruce(x.sl,d,x.tn);
     if(!hayTarja()||!z||!['SIN_MARCA','MARCO_EN_FRANCO'].includes(z.e))
      {(porCod.FERT=porCod.FERT||[]).includes(d)||porCod.FERT.push(d);}}
    if(/UTI/i.test(x.s.nombre)&&!p.uti&&!extra.UTI.includes(d))extra.UTI.push(d);
    if(x.tn.cruza&&!p.noche&&!extra.NOCHE.includes(d))extra.NOCHE.push(d);
    fun(x.sl,d).forEach(f=>{const fd=x.a.funciones.find(y=>y.cod===f)||{cod:f,lab:f};
     const nvf=NV[fd.cod]||{};
     const o=funD[fd.cod]=funD[fd.cod]||{lab:fd.lab,codLiq:fd.codLiq||nvf.codLiq||'',
       uni:fd.uni||nvf.uni||'días',dias:[],hs:0,hsReal:0};
     o.hs+=durComp(x.tn);o.hsReal+=durTurno(x.tn);
     if(!o.dias.includes(d))o.dias.push(d);});});}
  const push=(concepto,cod,uni,resp,ds,det)=>tramos([...new Set(ds)]).forEach(([a1,b1])=>
   out.push({pid,legajo:p.legajo,persona:p.nombre,concepto,codigo:cod||'A DEFINIR',unidad:uni||'días',
    resp:!!resp,desde:fechaISO(a1),hasta:fechaISO(b1),cantidad:b1-a1+1,detalle:det||''}));
  Object.entries(porCod).forEach(([cod,ds])=>{const nv=NV[cod];if(!nv)return;
   push(nv.desc,nv.codLiq,nv.uni,nv.resp,ds,cod==='FERT'?(hayTarja()?'confirmado con el reloj':'ESTIMADO: sin tarja'):'');});
  push('Adicional UTI (cobertura temporal)',(NV.UTI||{}).codLiq,'días',0,extra.UTI,'el legajo no tiene la marca UTI del mes; sale del servicio programado');
  push('Adicional nocturnidad (cobertura temporal)',(NV.ADNO||{}).codLiq,'días',0,extra.NOCHE,'el legajo no tiene la marca Noche del mes; sale del turno programado');
  Object.values(funD).forEach(o=>{
   if(o.uni==='horas'){if(o.hs<=0)return;
    const dif=Math.abs(o.hs-o.hsReal)>0.01;
    out.push({pid,legajo:p.legajo,persona:p.nombre,concepto:'Adicional por función: '+o.lab,
     codigo:o.codLiq||'A DEFINIR',unidad:'horas',resp:false,
     desde:fechaISO(Math.min.apply(null,o.dias)),hasta:fechaISO(Math.max.apply(null,o.dias)),
     cantidad:Math.round(o.hs*10)/10,
     detalle:o.dias.length+' día(s) con la función'+(dif?' · '+Math.round(o.hsReal*10)/10+' h reales, '+Math.round(o.hs*10)/10+' h computadas por política':'')});}
   else push('Adicional por función: '+o.lab,o.codLiq,'días',0,o.dias,o.dias.length+' día(s) con la función');});
  const W=extrasPersona(pid);
  const ex=W.filter(w=>!w.parcial).reduce((s2,w)=>s2+w.ex,0);
  const wp=W.filter(w=>w.parcial&&w.ex>0);
  if(ex>0)out.push({pid,legajo:p.legajo,persona:p.nombre,concepto:'Horas adicionales al régimen',
   codigo:(NV.HEXT||{}).codLiq||'A DEFINIR',unidad:'horas',resp:false,desde:fechaISO(1),hasta:fechaISO(c.dias),
   cantidad:Math.round(ex*10)/10,
   detalle:(hayTarja()?'sobre marcas del reloj':'ESTIMADO sobre lo programado')
    +(wp.length?' · '+wp.length+' semana(s) parcial(es) del borde del mes no se incluyen: se liquidan en el mes en que la semana termina':'')});});
 return out.sort((a,b)=>(a.legajo||9999)-(b.legajo||9999)||a.concepto.localeCompare(b.concepto));}
function snapCruce(){const a=area(),c=cur(),r={OK:0,FALTA_SALIDA:0,FALTA_ENTRADA:0,SIN_MARCA:0,MARCO_EN_FRANCO:0,SIN_LEGAJO_EN_TARJA:0,tot:0};
 DATA.areas.forEach(x=>x.subareas.forEach(s=>codes(x).forEach(tt=>{const tn=x.turnos[tt];if(!tn.ini)return;
  cel(PER,x.id,s.id,tt).slots.forEach(sl=>{for(let d=1;d<=c.dias;d++){const z=cruce(sl,d,tn);
   if(!z||z.e==='SIN_MARCA_OK'||z.e==='FUERA_DE_TARJA')continue;
   r[z.e]=(r[z.e]||0)+1;if(z.e!=='SIN_LEGAJO_EN_TARJA')r.tot++;}});})));
 return r;}
// [BD] Deshacer: guarda cómo estaba el turno (o todos los turnos del servicio) antes del cambio.
// snap() sin argumentos no hace nada: la configuración se guarda en la base y no entra en el deshacer.
function snap(t,sid,todos){if(t===undefined)return;
 sid=sid||(SB===ALL?area().subareas[0].id:SB);
 const ts=todos?codes(area()):[t],cells={};
 ts.forEach(x=>{cells[x]=JSON.parse(JSON.stringify(cel(PER,AR,sid,x),(k,v)=>k==='_pend'?undefined:v));});
 UNDO.push({per:PER,aid:AR,sid,cells});if(UNDO.length>40)UNDO.shift();}
function deshacer(){if(!UNDO.length){toast('No hay nada para deshacer.');return;}
 const s=UNDO.pop();
 if(!DATA.cronograma[s.per]||!DATA.cronograma[s.per][s.aid]){toast('Ese cambio ya no se puede deshacer.');return;}
 const estado=[];
 Object.entries(s.cells).forEach(([t,g])=>{DATA.cronograma[s.per][s.aid][s.sid][t]=g;
  estado.push({turno:CD.idTurno(t),puestos:g.puestos,dotacionMinima:g.dotacionMinima||0,
   slots:g.slots.map(sl=>({legajo:+sl.personaId,rol:sl.rol,
    novedades:Object.entries(sl.novedades||{}).map(([d,c])=>[+d,NV[c]?NV[c].idc:null]).filter(x=>x[1]),
    funciones:Object.entries(sl.funciones||{}).flatMap(([d,fs])=>(fs||[]).map(f=>[+d,CD.idFun(f)]))}))});});
 invCache();render();
 API.post('/restaurar',{periodo:s.per,id_area:CD.idArea(s.aid),id_servicio:CD.idServ(s.sid),estado})
  .then(()=>{toast('Último cambio deshecho.');return recargar(s.per);}).catch(fallo);}
const $=s=>ROOT.querySelector(s);
const area=()=>DATA.areas.find(a=>a.id===AR)||DATA.areas[0];
const cur=()=>DATA.periodos[PER];
const codes=a=>Object.keys(a.turnos);
const tdef=(a,t)=>a.turnos[t];
const sinHora=(a,t)=>!a.turnos[t].ini;
const durTurno=tn=>{if(!tn.ini)return 0;const r=(hm(tn.fin)+(tn.cruza?1440:0)-hm(tn.ini))/60;return r;};
const opera=(tn,d)=>!tn.dow||!tn.dow.length||tn.dow.indexOf((cur().primerDia+d-1)%7)>=0;
const DOWL=['dom','lun','mar','mié','jue','vie','sáb'];
const durComp=tn=>{if(!tn.ini)return 0;return (tn.hsComp!==undefined&&tn.hsComp!==null&&tn.hsComp!=='')?+tn.hsComp:durTurno(tn);};
const cel=(per,aid,sid,t)=>DATA.cronograma[per][aid][sid][t];
const grid=()=>{const a=area();const o={};codes(a).forEach(t=>o[t]=cel(PER,AR,SB,t));return o;};
const mesLab=k=>MES[k.slice(5)]+' '+k.slice(0,4);
const dow=d=>DOW[(cur().primerDia+d-1)%7];
const finde=d=>{const x=(cur().primerDia+d-1)%7;return x===0||x===6};
const baseEst=sl=>sl.rol==='apoyo'?'LIB':'T';
const est=(sl,d)=>sl.novedades[String(d)]||baseEst(sl);
const fun=(sl,d)=>sl.funciones[String(d)]||[];
const TRAB=e=>!!(NV[e]&&NV[e].trab);
const ESDESC=e=>!!(NV[e]&&NV[e].desc_);
const NODISP=e=>!!(NV[e]&&NV[e].prorr);
function toast(m){const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(t._h);t._h=setTimeout(()=>t.classList.remove('on'),3200);}
function sanear(){DATA.ordenPeriodos.forEach(k=>{const C=DATA.cronograma[k]=DATA.cronograma[k]||{};
 DATA.areas.forEach(a=>{const A=C[a.id]=C[a.id]||{};
  a.subareas.forEach(s=>{const S=A[s.id]=A[s.id]||{};
   codes(a).forEach(t=>{if(!S[t])S[t]={puestos:a.puestosDefault||3,dotacionMinima:0,slots:[]};});
   Object.keys(S).forEach(t=>{if(!a.turnos[t])delete S[t];});});
  Object.keys(A).forEach(s=>{if(!a.subareas.some(x=>x.id===s))delete A[s];});});
 Object.keys(C).forEach(a=>{if(!DATA.areas.some(x=>x.id===a))delete C[a];});});}
function ubic(){if(!DATA.periodos[PER]){const V=visP();PER=V[0]||DATA.ordenPeriodos[0];}
 if(!DATA.areas.some(a=>a.id===AR))AR=DATA.areas[0].id;
 if(SB!=='__ALL__'&&!area().subareas.some(s=>s.id===SB))SB=area().subareas[0].id;}
// ---------- asignaciones / conflictos ----------
function asigDe(pid){const r=[];
 DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>
  cel(PER,a.id,s.id,t).slots.forEach((sl,i)=>{if(sl.personaId===pid)
    r.push({aid:a.id,sid:s.id,t,i,area:a.nombre,sub:s.nombre});}))));return r;}
function jornadas(pid){const out=[];
 DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>{const tn=a.turnos[t];
  if(!tn.ini)return;
  cel(PER,a.id,s.id,t).slots.forEach((sl,i)=>{if(sl.personaId!==pid)return;
   for(let d=1;d<=cur().dias;d++){if(!TRAB(est(sl,d)))continue;
    const h=x=>{const [H,M]=x.split(':').map(Number);return H+M/60;};
    const ini=d*24+h(tn.ini), fin=d*24+h(tn.fin)+(tn.cruza?24:0);
    out.push({d,ini,fin,area:a.nombre,sub:s.nombre,turno:tn.nombre,aid:a.id,sid:s.id,t,i});}});})));
 return out.sort((x,y)=>x.ini-y.ini);}
function descansoCorto(pid){const j=jornadas(pid),r=[];
 for(let k=1;k<j.length;k++){const g=j[k].ini-j[k-1].fin;
  if(g>=0&&g<12)r.push({dia:j[k].d,horas:Math.round(g*10)/10,de:j[k-1],a:j[k]});}
 return r;}
function conflictos(){const map={};
 DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>{if(sinHora(a,t))return;
  cel(PER,a.id,s.id,t).slots.forEach(sl=>{for(let d=1;d<=cur().dias;d++){if(!TRAB(est(sl,d)))continue;
   const k=sl.personaId+'|'+d;(map[k]=map[k]||[]).push({a:a.nombre,s:s.nombre,t:tdef(a,t).nombre});}});})));
 return Object.entries(map).filter(([,v])=>v.length>1).map(([k,v])=>({pid:k.split('|')[0],dia:+k.split('|')[1],en:v}));}
// ---------- acciones de grilla ----------
// [BD] cada acción actualiza la pantalla y guarda en la base; si falla, se recarga el período
function mover(t,i,dir,sid){const sl=cel(PER,AR,sid||SB,t).slots,j=i+dir;
 if(j<0||j>=sl.length)return;snap(t,sid);const x=sl[i];[sl[i],sl[j]]=[sl[j],sl[i]];render();
 API.patch('/slots/'+x.id+'/mover',{direccion:dir}).catch(fallo);}
function rolT(t,i,sid){snap(t,sid);const s=cel(PER,AR,sid||SB,t).slots[i];s.rol=s.rol==='titular'?'apoyo':'titular';
 toast(s.rol==='titular'?'Titular del puesto: trabaja todos los días que no tengan novedad.'
  :'Apoyo: sólo trabaja los días marcados como "Trabaja el turno".');render();
 API.patch('/slots/'+s.id+'/rol',{rol:s.rol}).catch(fallo);}
function quitar(t,i,sid){snap(t,sid);const tg=cel(PER,AR,sid||SB,t),sl=tg.slots[i],n=P[sl.personaId].nombre;
 tg.slots.splice(i,1);toast(n+' quitada del turno. El puesto queda vacante.');render();
 API.del('/slots/'+sl.id).catch(fallo);}
function limpiar(t,i,sid){snap(t,sid);const s=cel(PER,AR,sid||SB,t).slots[i];s.novedades={};s.funciones={};
 toast('Francos, novedades y funciones del puesto borrados.');render();
 API.del('/slots/'+s.id+'/dias').catch(fallo);}
function guardarDot(t,sid,tg){
 return API.post('/dotacion',Object.assign(ubi(sid||SB),{id_turno:CD.idTurno(t),puestos:tg.puestos,dotacion_minima:tg.dotacionMinima||0})).catch(fallo);}
function puestos(t,dl,sid){const tg=cel(PER,AR,sid||SB,t),n=tg.puestos+dl;
 if(n<1||n>DATA.puestosMax)return;
 if(n<tg.slots.length){toast('Primero hay que quitar una persona: hay '+tg.slots.length+' asignadas.');return;}
 snap(t,sid);tg.puestos=n;if((tg.dotacionMinima||0)>n)tg.dotacionMinima=n;render();guardarDot(t,sid,tg);}
function dotacion(t,dl,sid){const tg=cel(PER,AR,sid||SB,t),n=(tg.dotacionMinima||0)+dl;
 if(n<0||n>tg.puestos)return;snap(t,sid);tg.dotacionMinima=n;render();guardarDot(t,sid,tg);}
const visP=()=>DATA.ordenPeriodos.filter(k=>DATA.periodos[k]&&DATA.periodos[k].vis!==0);
const idxPer=()=>DATA.ordenPeriodos.indexOf(PER);
const idxVis=()=>visP().indexOf(PER);
// [BD] cada cambio de mes trae la grilla actualizada de la base
function irA(k){if(!DATA.periodos[k])return;
 API.get('/grilla/'+k).then(f=>{CD.cargarGrilla(DATA,k,f);PER=k;invCache();render();window.scrollTo(0,0);})
  .catch(e=>toast('No se pudo cargar '+mesLab(k)+': '+e.message));}
// [BD] la copia la hace SP_CRONOG_COPIAR_MES; después se recarga la grilla
function copiarMes(conFr){const i=idxPer();if(i<=0){toast('No hay un mes anterior.');return;}
 if(SB===ALL){toast('Elegí un servicio para copiar el mes anterior.');return;}
 const a=area(),sid=SB,nomS=a.subareas.find(s=>s.id===sid).nombre;
 if(!codes(a).length){toast(a.nombre+' no tiene turnos cargados en Parametrización.');return;}
 snap(codes(a)[0],sid,true);
 API.post('/copiar-mes',Object.assign(ubi(sid),{con_francos:!!conFr}))
  .then(r=>{toast(r.copiadas+' asignaciones copiadas de '+mesLab(r.periodo_origen)+' en '+a.nombre+' › '+nomS+
    (conFr?'. Revisá los francos: el mes arranca otro día de la semana.':'. Los francos quedaron sin cargar.'));
   return recargar();})
  .catch(fallo);}
// ---------- picker de personas ----------
function abrirPicker(t,i,modo,sid){sid=sid||(SB===ALL?area().subareas[0].id:SB);MD={t,i,modo,sid};const a=area(),sb=a.subareas.find(s=>s.id===sid);
 const sl=cel(PER,AR,sid,t).slots[i],tn=tdef(a,t);
 $('#mdt').textContent=modo==='add'?'Asignar persona al turno':'Cambiar la persona del puesto';
 $('#mds').textContent=mesLab(PER)+' · '+a.nombre+' › '+sb.nombre+' · '+tn.nombre+(tn.ini?' '+tn.ini+'–'+tn.fin:'')+
  ' · puesto '+(i+1)+(sl&&sl.personaId?' · actualmente '+P[sl.personaId].nombre:'');
 const areas=[...new Set(DATA.personal.map(p=>p.area))].sort();
 $('#mda').innerHTML=`<option value="${a.nombre}">Sólo ${a.nombre}</option><option value="">Todas las áreas</option>`+
  areas.filter(x=>x!==a.nombre).map(x=>`<option value="${x}">${x}</option>`).join('');
 $('#mdq').value='';$('#mdd').checked=false;pintarPicker();$('#ov').classList.add('on');$('#mdq').focus();}
function pintarPicker(){const q=$('#mdq').value.trim().toLowerCase(),ar=$('#mda').value,libres=$('#mdd').checked;
 const slots=cel(PER,AR,MD.sid,MD.t).slots;
 const yaAca=new Set(slots.map((x,ix)=>ix===MD.i?null:x.personaId).filter(Boolean));
 const mismo=x=>x.aid===AR&&x.sid===MD.sid&&x.t===MD.t&&x.i===MD.i;
 const oc={};DATA.personal.forEach(p=>{oc[p.id]=asigDe(p.id).filter(x=>!mismo(x)).length;});
 let list=DATA.personal.filter(p=>(!ar||p.area===ar)&&
  (!q||p.nombre.toLowerCase().includes(q)||String(p.legajo||'').includes(q))&&(!libres||oc[p.id]===0));
 list=list.slice().sort((x,y)=>(oc[x.id]?1:0)-(oc[y.id]?1:0)||x.nombre.localeCompare(y.nombre));
 $('#mdn').textContent=list.length+' persona(s) · '+list.filter(p=>!oc[p.id]).length+' sin asignación en '+mesLab(PER);
 $('#mdl').innerHTML=list.map(p=>{const otras=asigDe(p.id).filter(x=>!mismo(x)),dup=yaAca.has(p.id);
  const tags=[p.noche?'<span class="badge b-noc">NOC</span>':'',p.uti?'<span class="badge b-uti">UTI</span>':'',
   !p.enMaestro?'<span class="badge b-crit">SIN LEGAJO</span>':''].join('');
  const av=otras.length?`<span class="badge b-crit">ya en ${otras.map(o=>o.sub+'/'+o.t).slice(0,2).join(', ')}</span>`:'';
  return `<div class="pr ${dup||otras.length?'busy':''}" data-id="${p.id}" ${dup?'data-dup="1"':''}>
   <span class="leg">${p.legajo??'—'}</span><span class="n">${p.nombre}${tags}${av}</span>
   <span class="c">${p.area} · ${p.categoria}${p.regimen?' · '+p.regimen+'h':''}</span></div>`;}).join('')
  ||'<div class="note" style="padding:14px">Sin resultados.</div>';}
function asignar(pid){const tg=cel(PER,AR,MD.sid,MD.t);
 if(tg.slots.some((x,ix)=>ix!==MD.i&&x.personaId===pid)){toast('Esa persona ya ocupa otro puesto de este mismo turno.');return;}
 const M=MD;snap(M.t,M.sid); // [BD]
 if(M.modo==='add'){const rol=asigDe(pid).length?'apoyo':'titular',sl={personaId:pid,rol,novedades:{},funciones:{}};
  tg.slots.splice(M.i,0,sl);
  if(tg.slots.length>tg.puestos)tg.puestos=tg.slots.length;
  sl._pend=API.post('/slots',Object.assign(ubi(M.sid),{id_turno:CD.idTurno(M.t),posicion:M.i+1,legajo:+pid,rol}))
   .then(r=>{sl.id=+r.id_slot;delete sl._pend;})
   .catch(e=>{delete sl._pend;fallo(e);});
  toast('Asignada. El puesto arranca sin descansos: hay que cargarlos.');}
 else{const sl=tg.slots[M.i],ant=P[sl.personaId].nombre;sl.personaId=pid;
  API.patch('/slots/'+sl.id+'/persona',{legajo:+pid}).catch(fallo);
  toast('Reemplazo: '+ant+' → '+P[pid].nombre+'. El patrón de descansos del puesto se mantuvo.');}
 $('#ov').classList.remove('on');MD=null;render();}
// ---------- modulo de areas ----------
function slug(s){return (s||'').normalize('NFD').replace(/[̀-ͯ]/g,'').toUpperCase()
 .replace(/[^A-Z0-9]+/g,'_').replace(/^_|_$/g,'').slice(0,28)||'X';}
function idLibre(base,usados){let x=base||'X',n=1;while(usados.includes(x)){x=(base+'_'+(++n)).slice(0,28);}return x;}
function cuenta(aid){let n=0;DATA.ordenPeriodos.forEach(k=>{const A=DATA.cronograma[k][aid]||{};
 Object.values(A).forEach(S=>Object.values(S).forEach(g=>n+=g.slots.length));});return n;}
function cuentaSub(aid,sid){let n=0;DATA.ordenPeriodos.forEach(k=>{const S=(DATA.cronograma[k][aid]||{})[sid]||{};
 Object.values(S).forEach(g=>n+=g.slots.length);});return n;}
function nuevaArea(){snap();const nom=($('#naNom').value||'').trim();if(!nom){toast('Poné un nombre para el área.');return;}
 if(DATA.areas.some(a=>a.nombre.toLowerCase()===nom.toLowerCase())){toast('Ya existe un área con ese nombre.');return;}
 const pl=DATA.plantillasTurno[$('#naPl').value];
 const a={id:idLibre(slug(nom),DATA.areas.map(x=>x.id)),nombre:nom,
  turnos:JSON.parse(JSON.stringify(pl.turnos)),funciones:[],
  subareas:[{id:'GENERAL',nombre:'General'}],puestosDefault:3,tolIn:10,tolOut:10};
 DATA.areas.push(a);sanear();MA=a.id;AR=a.id;SB='GENERAL';
 toast('Área "'+nom+'" creada con la plantilla '+pl.lab.toLowerCase()+'.');pintarAreas();render();}
function borrarArea(aid){snap();if(DATA.areas.length<=1){toast('Tiene que quedar al menos un área.');return;}
 const a=DATA.areas.find(x=>x.id===aid);DATA.areas=DATA.areas.filter(x=>x.id!==aid);
 sanear();ubic();MA=DATA.areas[0].id;toast('Área "'+a.nombre+'" eliminada.');CONF=null;pintarAreas();render();}
function nuevaSub(aid){snap();const a=DATA.areas.find(x=>x.id===aid);const nom=($('#nsNom').value||'').trim();
 if(!nom){toast('Poné un nombre para la subárea.');return;}
 if(a.subareas.some(s=>s.nombre.toLowerCase()===nom.toLowerCase())){toast('Ya existe esa subárea.');return;}
 a.subareas.push({id:idLibre(slug(nom),a.subareas.map(s=>s.id)),nombre:nom});
 sanear();toast('Subárea "'+nom+'" creada en '+a.nombre+'.');pintarAreas();render();}
function borrarSub(aid,sid){snap();const a=DATA.areas.find(x=>x.id===aid);
 if(a.subareas.length<=1){toast('El área tiene que tener al menos una subárea.');return;}
 const s=a.subareas.find(x=>x.id===sid);a.subareas=a.subareas.filter(x=>x.id!==sid);
 sanear();ubic();toast('Subárea "'+s.nombre+'" eliminada.');CONF=null;pintarAreas();render();}
function moverSub(aid,sid,dir){const a=DATA.areas.find(x=>x.id===aid),i=a.subareas.findIndex(s=>s.id===sid),j=i+dir;
 if(j<0||j>=a.subareas.length)return;[a.subareas[i],a.subareas[j]]=[a.subareas[j],a.subareas[i]];pintarAreas();render();}
function nuevoTurno(aid){snap();const a=DATA.areas.find(x=>x.id===aid);const nom=($('#ntNom').value||'').trim()||'Turno';
 const cod=idLibre(slug(nom).slice(0,1)||'T',Object.keys(a.turnos));
 a.turnos[cod]={nombre:nom,ini:$('#ntIni').value||'08:00',fin:$('#ntFin').value||'16:00',cruza:false};
 a.turnos[cod].cruza=a.turnos[cod].fin<=a.turnos[cod].ini;
 sanear();toast('Turno "'+nom+'" agregado a '+a.nombre+'.');pintarAreas();render();}
function borrarTurno(aid,cod){snap();const a=DATA.areas.find(x=>x.id===aid);
 if(Object.keys(a.turnos).length<=1){toast('El área tiene que tener al menos un turno.');return;}
 const n=a.turnos[cod].nombre;delete a.turnos[cod];sanear();
 toast('Turno "'+n+'" eliminado de '+a.nombre+'.');CONF=null;pintarAreas();render();}
function nuevaFun(aid){snap();const a=DATA.areas.find(x=>x.id===aid);const nom=($('#nfNom').value||'').trim();
 if(!nom){toast('Poné un nombre para la función.');return;}
 const cod=idLibre(slug(nom),a.funciones.map(f=>f.cod));
 a.funciones.push({cod,lab:nom,ini:nom.trim()[0].toUpperCase()});
 toast('Función "'+nom+'" agregada a '+a.nombre+'.');pintarAreas();render();}
function borrarFun(aid,cod){snap();const a=DATA.areas.find(x=>x.id===aid);
 const f=a.funciones.find(x=>x.cod===cod);a.funciones=a.funciones.filter(x=>x.cod!==cod);
 DATA.ordenPeriodos.forEach(k=>{const A=DATA.cronograma[k][aid]||{};
  Object.values(A).forEach(S=>Object.values(S).forEach(g=>g.slots.forEach(sl=>{
   Object.keys(sl.funciones).forEach(d=>{sl.funciones[d]=sl.funciones[d].filter(x=>x!==cod);
    if(!sl.funciones[d].length)delete sl.funciones[d];});})));});
 toast('Función "'+f.lab+'" eliminada.');pintarAreas();render();}
function cf(key,txt,onSi){return CONF===key
 ? `<span style="font-size:11px;color:var(--crit)">${txt} <button class="mini dgr" data-ac="cfsi" data-k="${key}">Sí</button>
    <button class="mini" data-ac="cfno">No</button></span>`
 : `<button class="mini dgr" data-ac="cfask" data-k="${key}" title="Eliminar">✕</button>`;}
let CFTAB='areas';
function usosCod(cod){let n=0;
 DATA.ordenPeriodos.forEach(k=>{const C=DATA.cronograma[k]||{};
  Object.values(C).forEach(A=>Object.values(A).forEach(S=>Object.values(S).forEach(g=>{
   g.slots.forEach(sl=>{Object.values(sl.novedades).forEach(v=>{if(v===cod)n++;});});})));});
 return n;}
// [BD] Catálogo de novedades: sale de la tabla novedades (nombre, código, sigla, tope) y de CRONOG_CONCEPTOS
// (comportamiento en la grilla). Acá se edita solo el comportamiento; el resto se edita en Parametrización.
function pintarCat(){
 const esc=v=>String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');
 const rows=DATA.novedades.map((x,i)=>{const fija=['T','LIB'].includes(x.cod),propio=!x.idNov;
  const ck=(f,tit,dis)=>`<button class="tgl2 ${x[f]?'on':''}" data-ac="cfg" data-i="${i}" data-f="${f}" title="${tit}" ${dis?'disabled style="opacity:.3;cursor:not-allowed"':''}></button>`;
  return `<tr>
   <td style="font-weight:700;font-family:monospace">${esc(x.cod)}</td>
   <td style="text-align:left" title="${esc(x.desc)}">${esc(x.desc)}${propio?' <span class="sub">(estado del cronograma)</span>':''}</td>
   <td style="text-align:center;font-weight:700">${esc(x.ab)}</td>
   <td><select data-ac="cfs" data-i="${i}" data-f="fam" style="padding:3px 5px;font-size:11.5px" ${fija?'disabled':''}>${Object.entries(FAM).map(([k,l])=>`<option value="${k}" ${x.fam===k?'selected':''}>${l}</option>`).join('')}</select></td>
   <td><select data-ac="cfs" data-i="${i}" data-f="uso" title="${USOS[x.uso]||''}" style="${x.uso==='auto'?'color:var(--acc-d);font-weight:600':(x.uso==='manual'?'color:var(--muted)':'')}" ${fija?'disabled':''}>${Object.entries(USOSC).map(([k,l])=>`<option value="${k}" ${x.uso===k?'selected':''}>${l}</option>`).join('')}</select></td>
   <td>${ck('trab','Cuenta como turno trabajado: suma a la dotación y a las horas',fija)}</td>
   <td>${ck('desc_','Cuenta como descanso o ausencia para el control de descanso semanal')}</td>
   <td>${ck('prorr','Descuenta del régimen semanal para el cálculo de horas adicionales')}</td>
   <td>${ck('gen','Genera novedad en el módulo de sueldos')}</td>
   <td style="font-family:monospace;font-size:11px;${x.gen&&!x.codLiq?'color:var(--crit);font-weight:700':''}">${x.codLiq?esc(x.codLiq):(x.gen?'A DEFINIR':'—')}</td>
   <td class="sub">${x.uni||'—'}</td>
   <td>${ck('resp','Requiere certificado o comprobante')}</td>
   <td>${ck('frec','Aparece en la lista corta del desplegable',x.uso!=='crono')}</td>
   <td class="sub" style="text-align:center">${x.lim==null?'—':x.lim}</td></tr>`;}).join('');
 const sinCod=DATA.novedades.filter(x=>x.gen&&!x.codLiq).length;
 $('#macat').innerHTML=`
  <div class="pk"><div><div class="l">Conceptos</div><div class="v">${DATA.novedades.length}</div></div>
   <div><div class="l">Generan novedad</div><div class="v">${DATA.novedades.filter(x=>x.gen).length}</div></div>
   <div><div class="l">Se asignan en el cronograma</div><div class="v">${DATA.novedades.filter(x=>x.uso==='crono').length}</div></div>
   <div><div class="l">Las calcula el sistema</div><div class="v">${DATA.novedades.filter(x=>x.uso==='auto').length}</div></div>
   <div><div class="l">Sin código de liquidación</div><div class="v" style="${sinCod?'color:var(--crit)':''}">${sinCod}</div></div></div>
  <table class="tt" style="font-size:12px"><thead><tr>
   <th>Código</th><th style="width:24%">Descripción</th><th>Sigla</th><th>Familia</th>
   <th title="Quién lo carga y cómo">Uso</th>
   <th title="Cuenta como trabajado">Trab.</th><th title="Cuenta como descanso">Desc.</th>
   <th title="Descuenta del régimen">Prorr.</th><th title="Genera novedad de sueldo">Nov.</th>
   <th>Código liquidación</th><th>Unidad</th><th title="Requiere respaldo">Resp.</th><th title="Aparece en la lista corta al asignar">Frec.</th><th title="Tope de días">Tope</th></tr></thead>
   <tbody>${rows}</tbody></table>
  <div class="inl" style="margin-top:12px;flex-wrap:wrap">
   <a href="${CFG.rutas.parametrizacion}" target="_blank" rel="noopener"><button class="az" type="button">Editar novedades en Parametrización</button></a>
   <span class="sub">El alta de novedades, el nombre, el código de liquidación, la abreviatura (sigla) y el tope se editan en Parametrización › Catálogo novedades.</span></div>
  <p class="note"><b>Uso</b> define de dónde sale el dato. <i>Se asigna en el cronograma</i>: el coordinador lo marca en la grilla y es lo único que aparece en el desplegable. <i>La calcula el sistema</i>: sale del turno programado, del servicio, de la función o del cruce con el reloj, y no se carga a mano — horas extras, nocturnidad, UTI, caja. <i>Se carga a mano en Novedades</i>: no tiene relación con el cronograma (anticipo de sueldo, atención sanatorial, título, préstamo). <b>Tope</b> es el máximo de días que el concepto admite por año o por evento; sirve para que el sistema avise, no para bloquear.</p>
  <p class="note"><b>Trab.</b> suma a la dotación del turno y a las horas trabajadas. <b>Desc.</b> cuenta como descanso o ausencia justificada para el control de los 7 días. <b>Prorr.</b> descuenta del régimen semanal al calcular horas adicionales. <b>Nov.</b> genera el registro en el módulo de sueldos con el código y la unidad de esta fila. <b>Frec.</b> hace que el concepto aparezca en la lista corta al asignar una novedad en el cronograma.</p>
  <p class="note">Trabaja (<b>T</b>), Descanso semanal (<b>DES</b>), Libre (<b>LIB</b>) y Sin definir (<b>SIND</b>) son estados propios del cronograma: no son novedades de sueldo. <b>T</b> y <b>LIB</b> son los estados base (titular y apoyo) y no se pueden cambiar de familia ni de uso.</p>`;
 $('#man').textContent=DATA.novedades.length+' conceptos · '+DATA.novedades.filter(x=>x.gen).length+' generan novedad de sueldo';}
const ALC={nacional:'Nacional',provincial:'Provincial (Salta)',municipal:'Municipal (Salta capital)',hospital:'Propio del hospital'};
const CLS={inamovible:'Inamovible',trasladable:'Trasladable',puente:'Puente turístico',nolab:'No laborable'};
function dowISO(f){const p=f.split('-').map(Number);return DOW[new Date(p[0],p[1]-1,p[2]).getDay()];}
function dowLargo(f){const p=f.split('-').map(Number);
 return ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'][new Date(p[0],p[1]-1,p[2]).getDay()];}
// [BD] Feriados: salen de eventos_programados (tipo "Feriado ..."). Acá se editan el carácter y si está verificado.
function pintarFer(){
 const esc=v=>String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;');
 const L=DATA.feriados.slice().sort((a,b)=>a.f.localeCompare(b.f));
 const anios=[...new Set(L.map(x=>x.f.slice(0,4)))].sort();
 const anioPer=PER.slice(0,4);
 const delPer=L.filter(x=>x.f.slice(0,7)===PER);
 const sinVer=L.filter(x=>x.verif).length, verOK=L.length-sinVer;
 const findes=L.filter(x=>{const d=dowISO(x.f);return d==='S'||d==='D';}).length;
 const filas=anios.map(y=>{
  const ff=L.filter(x=>x.f.slice(0,4)===y);
  return `<tr class="grp"><td colspan="6"><div class="gh"><span class="t">${y}</span>
    <span class="note" style="margin:0">${ff.length} feriados cargados</span></div></td></tr>`+
   ff.map(x=>{const i=DATA.feriados.indexOf(x),dw=dowISO(x.f),fw=(dw==='S'||dw==='D');
    return `<tr>
    <td>${x.f.split('-').reverse().join('/')}</td>
    <td class="sub" style="text-align:center;${fw?'color:var(--muted)':''}">${dowLargo(x.f)}${fw?' ⚠':''}</td>
    <td style="text-align:left">${esc(x.n)}</td>
    <td class="sub">${ALC[x.tipo]||esc(x.tipo)}</td>
    <td><select data-ac="fes" data-i="${i}" data-f="clase" style="padding:3px 5px;font-size:11.5px">${Object.entries(CLS).map(([k,l])=>`<option value="${k}" ${x.clase===k?'selected':''}>${l}</option>`).join('')}</select></td>
    <td style="text-align:center"><button class="tgl2 ${x.verif?'':'on'}" data-ac="feg" data-i="${i}" data-f="verif" title="${x.verif?'Todavía no se verificó contra el calendario oficial':'Verificado contra el calendario oficial'}"></button></td></tr>`;}).join('');
 }).join('');
 $('#mafer').innerHTML=`
  <div class="pk"><div><div class="l">Feriados cargados</div><div class="v">${L.length}</div></div>
   <div><div class="l">En ${mesLab(PER)}</div><div class="v" style="${delPer.length?'color:var(--acc-d)':''}">${delPer.length}</div></div>
   <div><div class="l">Caen sábado o domingo</div><div class="v">${findes}</div></div>
   <div><div class="l">Verificados</div><div class="v" style="${sinVer?'color:var(--crit)':'color:var(--good)'}">${verOK} de ${L.length}</div></div></div>
  ${L.filter(x=>x.f.slice(0,4)===anioPer).length?'':`<div class="al alert" style="margin:0 0 10px">No hay ningún feriado cargado para ${anioPer}. El cronograma de ese año no va a pintar feriados ni generar el concepto Feriado trabajado.</div>`}
  <table class="tt" style="font-size:12px"><thead><tr>
   <th style="width:110px">Fecha</th><th style="width:100px">Día</th><th style="width:34%">Denominación</th>
   <th>Alcance</th><th>Carácter</th><th title="Marcado = ya se contrastó contra el Boletín Oficial">Verificado</th></tr></thead>
   <tbody>${filas||'<tr><td colspan="6" class="sub" style="text-align:center;padding:18px">Sin feriados cargados.</td></tr>'}</tbody></table>
  <p class="note">Los feriados se dan de alta, se renombran y se eliminan en los <b>eventos programados</b> del sistema. Acá se define el <b>carácter</b> de cada uno y si ya se <b>verificó</b> contra el calendario oficial.</p>
  <p class="note">El cronograma pinta estos días con color propio y, cuando alguien trabaja un día marcado acá, genera <b>Feriado trabajado</b> en el envío a sueldos. Los marcados como <b>no laborable</b> se pintan igual pero no lo generan: el día no laborable no se paga como feriado, la decisión de otorgarlo es del empleador y en salud prácticamente no se otorga.</p>
  <p class="note">Las fechas trasladables de la Ley 27.399 y los puentes turísticos se fijan por decreto cada año, así que la única fuente válida es el Boletín Oficial de la Nación para los nacionales y el Boletín Oficial de Salta para los provinciales y municipales. Cargar mal un feriado tiene efecto directo sobre el recibo.</p>
  <p class="note">Un feriado que cae sábado o domingo aparece señalado con ⚠ porque casi siempre convive con francos y suele ser el que más reclamos genera: revisá con Recursos Humanos cómo se liquida en ese caso antes de publicar el mes.</p>`;
 $('#man').textContent=L.length+' feriados cargados · '+delPer.length+' en '+mesLab(PER)+(sinVer?' · '+sinVer+' sin verificar contra el Boletín Oficial':' · todos verificados');}
function metaMes(k){const y=+k.slice(0,4),m=+k.slice(5,7);
 const dias=new Date(y,m,0).getDate();
 const primerDia=new Date(y,m-1,1).getDay();   // 0 = domingo, igual que el payload
 return {dias,primerDia};}
function asigPer(k){let n=0;const C=DATA.cronograma[k]||{};
 if(!DATA.__cargados.has(k))return (DATA.periodos[k]||{}).asign||0; // [BD] período no cargado: cantidad informada por la base
 Object.values(C).forEach(A=>Object.values(A).forEach(S=>Object.values(S).forEach(g=>{n+=g.slots.length;})));
 return n;}
function estadoPer(k){let pub=0,cer=0,tot=0;
 DATA.areas.forEach(a=>a.subareas.forEach(s=>{tot++;const x=PUB[k+'|'+a.id+'|'+s.id];
  if(x){pub++;if(x.cerrado)cer++;}}));
 return {pub,cer,tot};}
// [BD] el período se abre con SP_CRONOG_PERIODO_ABRIR (copia personas y puestos, no los francos)
async function abrirPeriodo(k,copiar,avisar){
 if(DATA.periodos[k]){if(avisar)toast('El período '+mesLab(k)+' ya estaba abierto.');return;}
 try{const r=await API.post('/periodos',{periodo:k,copiar:!!copiar});
  CD.cargarPeriodos(DATA,await API.get('/periodos'));
  if(avisar)toast('Período '+mesLab(k)+' abierto'+(r&&r.copiadas?' con '+r.copiadas+' asignación(es) copiadas del mes anterior. Los francos hay que rearmarlos.':' en blanco.'));}
 catch(e){toast(e.message);}
 pintarPer();render();
 return true;}
function pintarPer(){
 const L=DATA.ordenPeriodos.slice().sort();
 const vis=visP().length;
 const filas=L.map(k=>{const m=DATA.periodos[k],a=asigPer(k),e=estadoPer(k),v=m.vis!==0;
  const est=e.cer?`<span class="estado cer">${e.cer} cerrado(s)</span>`
   :(e.pub?`<span class="estado pub">${e.pub} publicado(s)</span>`:'<span class="sub">borrador</span>');
  return `<tr>
   <td style="text-align:left"><b>${mesLab(k)}</b> <span class="sub">${k}</span>${k===PER?' <span class="badge b-coo">EN PANTALLA</span>':''}</td>
   <td>${m.dias}</td>
   <td class="sub">${['domingo','lunes','martes','miércoles','jueves','viernes','sábado'][m.primerDia]}</td>
   <td>${a||'<span class="sub">—</span>'}</td>
   <td>${est}</td>
   <td style="text-align:center"><button class="tgl2 ${v?'on':''}" data-ac="pev" data-k="${k}" title="${v?'Se ve en el selector':'Oculto en el selector'}"></button></td>
   <td style="text-align:right">${a||e.pub
     ?`<span class="sub" title="Tiene cronograma cargado o publicado: no se puede eliminar">con datos</span>`
     :`<button class="mini dgr" data-ac="pedel" data-k="${k}">✕</button>`}</td></tr>`;}).join('');
 const y0=+PER.slice(0,4);
 const anios=[y0-1,y0,y0+1,y0+2];
 $('#maper').innerHTML=`
  <div class="pk"><div><div class="l">Períodos abiertos</div><div class="v">${L.length}</div></div>
   <div><div class="l">Visibles en el selector</div><div class="v" style="${vis?'':'color:var(--crit)'}">${vis}</div></div>
   <div><div class="l">Con cronograma cargado</div><div class="v">${L.filter(k=>asigPer(k)).length}</div></div>
   <div><div class="l">Con algún servicio cerrado</div><div class="v">${L.filter(k=>estadoPer(k).cer).length}</div></div></div>
  <table class="tt" style="font-size:12px"><thead><tr>
   <th style="width:30%">Período</th><th>Días</th><th>Empieza</th><th>Asignaciones</th><th>Estado</th>
   <th title="Se muestra en el selector de la pantalla principal">Visible</th><th></th></tr></thead>
   <tbody>${filas||'<tr><td colspan="7" class="sub" style="text-align:center;padding:18px">Sin períodos abiertos.</td></tr>'}</tbody></table>
  <div class="inl" style="margin-top:12px;flex-wrap:wrap">
   <span class="sub">Abrir un mes:</span>
   <select id="npMes">${Object.entries(MES).map(([k,v])=>`<option value="${k}" ${k===PER.slice(5)?'selected':''}>${v}</option>`).join('')}</select>
   <select id="npAnio">${anios.map(y=>`<option value="${y}" ${y===y0?'selected':''}>${y}</option>`).join('')}</select>
   <label style="display:flex;align-items:center;gap:6px;font-size:11.5px;color:var(--ink2)">
    <input type="checkbox" id="npCop" checked style="width:15px;height:15px;padding:0;flex:none"> Copiar personas y puestos del mes anterior</label>
   <button class="pri" data-ac="peadd">Abrir período</button>
   <span class="div"></span>
   <button data-ac="peadd12">Abrir los 12 meses del año elegido</button></div>
  <p class="note"><b>Abrir un período</b> crea el mes vacío en todas las áreas y servicios, con la cantidad de días y el día de la semana en que empieza. Si tildás la copia, arrastra las personas y los puestos del mes anterior —no los francos, que se rearman con el generador de ciclos o con el pincel—. Es el arranque más rápido y el que menos errores mete: el 90% de la dotación no cambia de un mes al otro.</p>
  <p class="note"><b>Visible</b> controla qué ve el coordinador en el selector de la pantalla principal. Sirve para dos cosas concretas: que nadie cargue por error un mes que todavía no se habilitó, y sacar de la vista los meses ya cerrados y liquidados sin borrarlos. <b>Ocultar no borra nada</b>: el período sigue existiendo, se sigue viendo en los reportes y en la trazabilidad, y se vuelve a mostrar tildando la casilla.</p>
  <p class="note">Un período con cronograma cargado o publicado no se puede eliminar. Es a propósito: un cronograma publicado es un hecho histórico, se usó para cubrir turnos reales y para liquidar, y borrarlo deja sin respaldo lo que se pagó. Si un mes se abrió por error y todavía está vacío, el botón de eliminar está disponible.</p>
  <p class="note">Criterio sugerido para el hospital: tener siempre visibles <b>el mes en curso y los dos siguientes</b>. El mes en curso para resolver excepciones, el siguiente porque es el que se está armando, y el subsiguiente para cargar vacaciones con anticipación. Los cerrados se ocultan después de la liquidación.</p>`;
 $('#man').textContent=L.length+' períodos · '+vis+' visibles en el selector';}
// [BD] Áreas y subáreas: solo lectura. Salen de areas, servicios, turnos_areas y funciones_adicionales_area,
// y se editan en Parametrización (un único lugar de edición para esos datos).
function pintarAreas(){
 const esc=v=>String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;');
 const LA=DATA.areas.filter(a=>AREAS_ED.includes(a.id));
 $('#mal').innerHTML=LA.map(a=>{const n=DATA.personal.filter(p=>p.area===a.nombre&&p.enMaestro).length;
  return `<div class="arow ${a.id===MA?'on':''}" data-ac="selA" data-a="${a.id}">
   <span class="an">${esc(a.nombre)}</span><span class="ac">${a.subareas.length} sub · ${n} pers.</span></div>`;}).join('')
  +`<div style="border-top:1px solid var(--grid);margin:8px 0 6px"></div>
   <div style="padding:0 4px 6px"><a href="${CFG.rutas.parametrizacion}" target="_blank" rel="noopener" style="text-decoration:none">
    <button class="pri" type="button" style="width:100%">Editar en Parametrización</button></a></div>`;
 const a=LA.find(x=>x.id===MA)||LA[0];if(!a)return;MA=a.id;
 const tns=Object.entries(a.turnos);
 $('#mar').innerHTML=`
  <div class="fld"><h4>Nombre del área</h4>
   <div class="inl" style="margin:0"><b style="font-size:14px">${esc(a.nombre)}</b>
    <span class="sub">${cuentaPer(a.id)} asignaciones en ${mesLab(PER)}</span></div></div>
  <div class="fld"><h4>Turnos del área</h4>
   ${tns.length?`<table class="tt"><thead><tr><th style="width:30%">Nombre</th><th>Desde</th><th>Hasta</th><th title="Cruza medianoche">Cruza</th>
     <th title="Duración real del turno">Horas reales</th><th title="Horas que el hospital contabiliza por ese turno">Horas que computa</th>
     <th title="Días de la semana en los que el turno opera">Días que opera</th></tr></thead><tbody>
   ${tns.map(([c,t])=>{const dr=durTurno(t),dc=durComp(t);return `<tr>
     <td style="text-align:left"><b>${esc(t.nombre)}</b>${t.activo===0?' <span class="sub">(inactivo)</span>':''}</td>
     <td style="text-align:center">${t.ini||'—'}</td>
     <td style="text-align:center">${t.fin||'—'}</td>
     <td style="text-align:center">${!t.ini?'<span class="sub">sin horario</span>':(t.cruza?'sí':'no')}</td>
     <td style="text-align:center" class="sub">${t.ini?Math.round(dr*10)/10+' h':'—'}</td>
     <td style="text-align:center;${dc!==dr?'color:var(--crit);font-weight:700':''}">${t.ini?Math.round(dc*10)/10+' h':'—'}</td>
     <td style="text-align:center;white-space:nowrap">${[1,2,3,4,5,6,0].map(w=>`<button class="dw ${(!t.dow||!t.dow.length||t.dow.indexOf(w)>=0)?'on':''}" title="${DOWL[w]}" disabled style="opacity:1;cursor:default">${['D','L','M','M','J','V','S'][w]}</button>`).join('')}</td></tr>`;}).join('')}
   </tbody></table>`:`<div class="al alert" style="margin:0 0 6px">${esc(a.nombre)} no tiene turnos cargados: el cronograma no se puede armar hasta que se carguen en Parametrización › Áreas y Servicios.</div>`}
   <div class="inl"><span class="sub">Tolerancia de ingreso: <b>${a.tolIn??10} min</b> · Tolerancia de egreso: <b>${a.tolOut??10} min</b> (por ahora se usa la de ingreso)</span></div>
   <p class="note">Un turno sin horario funciona como rotador o apoyo: no cuenta para la dotación mínima. El cruce de medianoche se detecta solo por el horario. La tolerancia define a partir de qué minuto una marca se considera fuera de horario.</p>
   <p class="note"><b>Días que opera</b> marca en qué días de la semana existe el turno. Los días que no opera quedan fuera del control de cobertura, del tablero del día y del PDF.</p>
   <p class="note"><b>Horas que computa</b> difiere de la duración real solo cuando el hospital contabiliza algo distinto por política (por ejemplo, Recepción los fines de semana). Es una decisión de política salarial: cualquier cambio modifica lo que se liquida y debe validarse con Recursos Humanos.</p></div>
  <div class="fld"><h4>Funciones adicionales del área</h4>
   ${a.funciones.length?`<table class="tt"><thead><tr><th style="width:34%">Función</th><th>Marca</th><th>Código de liquidación</th><th>Unidad</th></tr></thead><tbody>
   ${a.funciones.map(f=>`<tr>
     <td style="text-align:left">${esc(f.lab)}${f.activo===0?' <span class="sub">(inactiva)</span>':''}</td>
     <td style="text-align:center;font-weight:700">${esc(f.ini)}</td>
     <td style="font-family:monospace;font-size:11px;${f.codLiq?'':'color:var(--crit)'}">${f.codLiq?esc(f.codLiq):'A DEFINIR'}</td>
     <td class="sub">${f.uni||'días'}</td></tr>`).join('')}
   </tbody></table>`:'<div class="note" style="margin:0 0 6px">Sin funciones definidas.</div>'}
   <p class="note">Una función es una tarea que se suma al turno y se paga aparte. Se marca en la misma celda del cronograma, junto con la presencia. El código de liquidación y la unidad salen de la novedad vinculada a la función en Parametrización.</p></div>
  <div class="fld"><h4>Subáreas (servicios)</h4>
   <table class="tt"><thead><tr><th style="width:62%">Nombre</th><th>Asignaciones en ${mesLab(PER)}</th></tr></thead><tbody>
   ${a.subareas.map(s=>`<tr><td style="text-align:left">${esc(s.nombre)}</td>
     <td style="text-align:center" class="sub">${cuentaSubPer(a.id,s.id)}</td></tr>`).join('')}
   </tbody></table>
   <p class="note">Las subáreas del cronograma son los servicios del área. Si el área no tiene servicios cargados, el cronograma usa una sola subárea "General".</p></div>`;
 $('#man').textContent=LA.length+' áreas · '+LA.reduce((n,x)=>n+x.subareas.length,0)+' subáreas · '+DATA.personal.filter(p=>p.enMaestro).length+' personas activas en el maestro';}
function cuentaPer(aid){let n=0;const A=(DATA.cronograma[PER]||{})[aid]||{};
 Object.values(A).forEach(S=>Object.values(S).forEach(g=>n+=g.slots.length));return n;}
function cuentaSubPer(aid,sid){let n=0;const S=((DATA.cronograma[PER]||{})[aid]||{})[sid]||{};
 Object.values(S).forEach(g=>n+=g.slots.length);return n;}
function hFer(el){const i=+el.dataset.i,f=el.dataset.f,x=DATA.feriados[i];if(!x)return;
 if(f==='f'&&!el.value)return;
 x[f]=f==='n'?el.value:el.value;reFER();pintarFer();render();}
function hFun(el){const a=DATA.areas.find(y=>y.id===el.dataset.a);if(!a)return;
 const f=a.funciones.find(y=>y.cod===el.dataset.c);if(!f)return;
 const ac=el.dataset.ac;
 if(ac==='renF')f.lab=el.value;
 else if(ac==='iniF')f.ini=(el.value||'?').toUpperCase().slice(0,2);
 else if(ac==='liqF')f.codLiq=el.value.trim();
 else if(ac==='uniF')f.uni=el.value;
 pintarAreas();render();}
function pintarCfg(){
 $('#matabs').innerHTML=[['areas','Áreas y subáreas'],['cat','Catálogo de novedades'],['fer','Feriados'],['per','Períodos']]
  .map(([k,l])=>`<button class="${k===CFTAB?'pri':''}" data-ac="cft" data-k="${k}">${l}</button>`).join('');
 $('#masub').textContent=CFTAB==='areas'
  ?'Cada área tiene su propio cronograma, sus turnos, su catálogo de funciones y sus subáreas. Los cambios afectan a todos los períodos.'
  :CFTAB==='cat'
  ?'Los tipos de novedad son comunes a todo el hospital. Definen qué significa cada día del cronograma y qué se le informa a liquidación.'
  :CFTAB==='fer'
  ?'El calendario de feriados es común a todo el hospital. De acá salen el color del cronograma y el concepto Feriado trabajado.'
  :'Los períodos son los meses con los que trabaja el módulo. Acá se abren los meses nuevos y se define cuáles ve el coordinador en el selector.';
 $('#ma').classList.toggle('ancho',CFTAB==='cat');
 $('#mados').style.display=CFTAB==='areas'?'grid':'none';
 $('#macat').style.display=CFTAB==='cat'?'block':'none';
 $('#mafer').style.display=CFTAB==='fer'?'block':'none';
 $('#maper').style.display=CFTAB==='per'?'block':'none';
 if(CFTAB==='areas')pintarAreas();
 else if(CFTAB==='cat')pintarCat();
 else if(CFTAB==='fer')pintarFer();
 else pintarPer();}
// ---------- render ----------
function render(){
 invCache();sanear();ubic();
 const a=area(),c=cur(),ORD=codes(a);
 const SUBS=subsVis(), unaSub=SUBS.length===1;
 const bq=BQ.trim().toLowerCase();
 const hitP=pid=>{if(!bq)return true;const p=P[pid];
  return p.nombre.toLowerCase().indexOf(bq)>=0||String(p.legajo==null?'':p.legajo).indexOf(bq)>=0;};
 let nHit=0;
 if(bq){const vis=new Set();
  SUBS.forEach(sid=>codes(a).forEach(t=>cel(PER,AR,sid,t).slots.forEach(sl=>{
   if(hitP(sl.personaId))vis.add(sl.personaId+'|'+sid+'|'+t);})));
  nHit=vis.size;}
 const sbObj=id=>a.subareas.find(s=>s.id===id);
 const FNm={};a.funciones.forEach(f=>FNm[f.cod]=f);
 const VP=visP();
 $('#pe').innerHTML=VP.map(k=>`<option value="${k}" ${k===PER?'selected':''}>${mesLab(k)}</option>`).join('')
  +(VP.indexOf(PER)<0?`<option value="${PER}" selected>${mesLab(PER)} (oculto)</option>`:'');
 $('#pv').disabled=idxVis()<=0;$('#nx').disabled=idxVis()<0||idxVis()>=VP.length-1;
 $('#cp').disabled=idxPer()<=0||SB===ALL;
 $('#ar').innerHTML=DATA.areas.filter(x=>AREAS_ED.includes(x.id)).map( // [BD] solo áreas permitidas
 x=>`<option value="${x.id}" ${x.id===AR?'selected':''}>${x.nombre}</option>`).join('');
 $('#sb').innerHTML=`<option value="${ALL}" ${SB===ALL?'selected':''}>▾ Todos los servicios de ${a.nombre}</option>`+
  a.subareas.map(x=>{const n=ORD.reduce((v,t)=>v+cel(PER,AR,x.id,t).slots.length,0);
   return `<option value="${x.id}" ${x.id===SB?'selected':''}>${x.nombre} (${n})</option>`;}).join('');
 // ---- estado de publicación ----
 const kpub=PER+'|'+AR+'|'+(SB===ALL?a.subareas[0].id:SB), pb=PUB[kpub];
 const cer=bloqueado();
 $('#est').className='estado'+(cer?' cer':(pb?' pub':''));
 $('#est').textContent=cer?'Período cerrado':(pb?('Publicado · versión '+pb.version):'Borrador — no visible para el personal');
 $('#pub2').textContent=(pb?'Publicar nueva versión':'Publicar cronograma')+(SB===ALL?' (toda el área)':'');
 $('#pub2').disabled=cer; $('#ack2').disabled=!pb; $('#env').disabled=cer;
 $('#pub2').className=cer?'':'az';
 $('#env').textContent=cer?'Novedades enviadas':(confirmarCierre?'Confirmar envío y bloqueo':'Enviar novedades');
 $('#env').className=confirmarCierre&&!cer?'pri dgr':'pri';
 ['#pub2','#ack2','#env'].forEach(s=>{$(s).disabled=true;$(s).title=FASE5;}); // [BD] fase 5
 // ---- conflictos ----
 const conf=conflictos(),ck=new Set(conf.map(x=>x.pid+'|'+x.dia));
 // ---- métricas ----
 let asign=0,fr=0,ast=0,sinleg=0,bajo=0,sinDesc=0,vac=0,ocup=0,puest=0,nf=0;
 const faltas=[],sinDescL=[],sindL=[],funL=[],vistosD=new Set();
 SUBS.forEach(sid=>ORD.forEach(t=>{const tg=cel(PER,AR,sid,t),sh=sinHora(a,t);
  puest+=tg.puestos;ocup+=tg.slots.length;vac+=Math.max(0,tg.puestos-tg.slots.length);
  tg.slots.forEach((sl,i)=>{if(!P[sl.personaId].enMaestro)sinleg++;
   for(let d=1;d<=c.dias;d++){const e=est(sl,d);
    if(TRAB(e)&&!sh)asign++;
    if(e==='DES')fr++;
    if(e==='SIND'){ast++;sindL.push({sid,t,i,d,pid:sl.personaId});}
    if(fun(sl,d).length){nf++;funL.push({sid,t,i,d,pid:sl.personaId});}}
   if(!sh&&!vistosD.has(sl.personaId)){vistosD.add(sl.personaId);
    const x=sinDescanso(sl.personaId);
    if(x){sinDesc++;sinDescL.push({sid,t,i,pid:sl.personaId,d1:x.d1,d2:x.d2});}}});
  if(!sh){const min=tg.dotacionMinima||0,tn2=tdef(a,t);
   for(let d=1;d<=c.dias;d++){if(!opera(tn2,d))continue;
    const n=tg.slots.filter(sl=>TRAB(est(sl,d))).length;
    if(n<min){bajo++;faltas.push({sid,t,d,n,min});}}}}));
 const confSv=conf.filter(x=>x.en.some(e=>e.a===a.nombre&&(SB===ALL||e.s===sbObj(SB).nombre)));
 const donde=SB===ALL?a.nombre+' completa':sbObj(SB).nombre;
 // ---- banner ----
 $('#bn').innerHTML = (confirmarCierre&&cierrePrev) ? `<div class="banner cf">
   <div style="flex:1">
    <b>Confirmá el envío de novedades y el cierre de ${mesLab(PER)}.</b><br>
    Se envían <b>${cierrePrev.n}</b> novedades de <b>${cierrePrev.pers}</b> persona(s)${cierrePrev.subs>1?' de los '+cierrePrev.subs+' servicios del área':''}.
    ${cierrePrev.resp?`<b>${cierrePrev.resp}</b> requieren respaldo documental cargado. `:''}
    ${cierrePrev.sinCod?`<b style="color:var(--crit)">${cierrePrev.sinCod} sin código de liquidación.</b> `:''}
    A partir del envío el cronograma queda bloqueado: el coordinador no lo puede modificar y sólo se reabre con autorización de Recursos Humanos o del analista de liquidación.
   </div>
   <span style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
    <button data-ac="czver">Ver el detalle antes de enviar</button>
    <button data-ac="czno">Cancelar</button>
    <button class="pri dgr" data-ac="czsi">Confirmar envío y bloqueo</button></span></div>`
  : (ocup===0&&SB!==ALL) ? `<div class="banner"><b>${a.nombre} › ${donde} no tiene personas asignadas en ${mesLab(PER)}.</b>
   Asignalas en los puestos vacantes${idxPer()>0?', o copiá el mes anterior':''}.
   <span style="flex:1"></span>${idxPer()>0?`<button data-ac="cp0">Copiar sólo personas y puestos</button>
   <button class="pri" data-ac="cp1">Copiar personas y descansos</button>`:''}</div>` : '';
 // ---- título de página ----
 $('#pth').textContent='Cronograma de trabajo';
 $('#ptc').innerHTML=`<b>${a.nombre}</b> › ${donde} · <b>${mesLab(PER)}</b> · ${ocup} persona(s) en ${puest} puesto(s)`
  +(BARRA?'':` · <span class="estado ${cer?'cer':(pb?'pub':'')}">${cer?'Período cerrado':(pb?'Publicado v'+pb.version:'Borrador')}</span>`);
 // ---- tiles ----
 const T=(id,l,v,s,cl,clic)=>`<div class="tile ${cl||(v?'':'ok')} ${clic?'clic':''} ${HLon(id)?'tsel':''}" ${clic?`data-ac="hl" data-k="${id}"`:''}>
   <div class="ico">${ICO[id]||''}</div>
   <div class="lab">${l}</div><div class="val">${v}</div><div class="sub">${s}</div></div>`;
 const LK=(k,txt)=>`<span class="lnkp ${HLon(k)?'on':''}" data-ac="hl" data-k="${k}">${txt}</span>`;
 ROOT.querySelector('header').className=BARRA?'':'plegado';
 $('#tiles').className='tiles'+(TILES?'':' off');
 $('#tiles').innerHTML=
  T('ocupados','Puestos definidos',puest,`${LK('ocupados',ocup+' ocupados')} · ${LK('vacantes',vac+' vacantes')}`,vac?'wa':'',false)+
  T('sinasignar','Turnos asignados',asign,`en ${donde} · ${LK('sinasignar',vac*c.dias+' sin asignar')}`,'',false)+
  T('descansos','Descansos semanales',fr,'código DES en el mes','',true)+
  T('funciones','Funciones asignadas',nf,'días con tarea adicional','',true)+
  T('dot','Días bajo dotación mínima',bajo,'ver el detalle',bajo?'alert':'',true)+
  T('sindesc','Personas sin descanso semanal',sinDesc,'ver el detalle y proponer días',sinDesc?'wa':'',true)+
  T('sindefinir','Sin definir',ast,'días sin concepto asignado',ast?'alert':'',true)+
  T('doble','Doble asignación',confSv.length,'ver el detalle',confSv.length?'alert':'',true);
 $('#tglt').className='tglt';
 $('#tglt').innerHTML=`<button data-ac="tgh">${BARRA?'▲ Ocultar acciones':'▼ Mostrar acciones'}</button>
   <button data-ac="tgl">${TILES?'▲ Ocultar indicadores':'▼ Mostrar indicadores'}</button>
   ${HL.size?`<span class="lim"><button data-ac="hlclr">✕ Quitar el resaltado (${HL.size})</button></span>`:''}
   ${bq?`<span class="lim" style="color:var(--good-d);font-weight:600">${nHit} asignación(es) coinciden con “${BQ}”</span>`:''}
   ${TILES?'':`<span class="sub">${bajo?bajo+' días bajo dotación · ':''}${sinDesc?sinDesc+' sin descanso · ':''}${ast?ast+' sin definir · ':''}${confSv.length?confSv.length+' doble asignación':''}</span>`}`;
 // ---- leyenda ----
 const fmes=[];for(let d=1;d<=c.dias;d++){const x=ferObj(d);if(x)fmes.push(d+' '+x.n+(x.clase==='nolab'?' (no laborable)':''));}
 const CUM=cumplesMes().filter(x=>x.area===a.nombre&&(SB===ALL||SUBS.some(s=>sbObj(s)&&sbObj(s).nombre===x.sub)));
 const PRB=pruebasMes().filter(x=>x.area===a.nombre&&(SB===ALL||SUBS.some(s=>sbObj(s)&&sbObj(s).nombre===x.sub)));
 $('#lg').innerHTML=
  `<span><i style="background:#eef2f8;border-color:#dde5f0"></i>Sábado y domingo</span>`+
  `<span><i style="background:#fff1de;border-color:#ffe0b8"></i>Feriado${fmes.length?': '+fmes.join(' · '):' — ninguno en el mes'}</span>`+
  [['desc','Descanso'],['vac','Vacaciones'],['sal','Salud'],['per','Permisos'],['neg','Sin justificar'],['esp','Guardia pasiva'],['lib','Sin asignar'],['sind','Sin definir']]
   .map(([k,l])=>`<span><i class="c-${k}"></i>${l}</span>`).join('')+
  `<span><i style="background:#fff;border:2px solid #d4468a"></i>Cumpleaños${CUM.length?': '+CUM.map(x=>x.d).join(', '):' — ninguno en el mes'}</span>`+
  (PRB.length?`<span><i style="background:#fff;border:2px solid #6b3fc4"></i>Vence el período de prueba: ${PRB.map(x=>x.d).join(', ')}</span>`:'')+
  `<span class="fnk">Letra chica abajo de la celda = función adicional</span>`+
  (hayTarja()?`<span class="fnk">Horas en las esquinas = marcas del reloj · ✕ rojo = falta la marca</span>`:'');
 // ---- tabla ----
 $('#card').className='card'+(VERCRUCE?' wide':'');
 let h='<thead><tr><th class="nm">'+a.nombre+' › '+donde+' · '+mesLab(PER)+'</th>';
 for(let d=1;d<=c.dias;d++){const fo=ferObj(d),fe=fo?fo.n:null;
  h+=`<th class="${fe?'fer':(finde(d)?'we':'')}" title="${fe?fe+(fo.clase==='nolab'?' — día no laborable':' — feriado'):(finde(d)?'fin de semana':'')}">${d}<br><span style="font-weight:400;color:var(--muted)">${dow(d)}</span></th>`;}
 h+='<th class="sum" title="Días que trabaja">Trab</th><th class="sum" title="Descansos semanales">Desc</th><th class="sum" title="Vacaciones, licencias, ART">Otros</th>';
 h+='</tr></thead><tbody>';
 SUBS.forEach(sid=>{const sb=sbObj(sid);
  if(bq&&!ORD.some(t=>cel(PER,AR,sid,t).slots.some(sl=>hitP(sl.personaId))))return;
  if(!unaSub)h+=`<tr class="grp"><td colspan="${c.dias+4}"><div class="gh"><span class="t" style="font-size:12.5px;color:var(--ink)">${sb.nombre}</span>
    <span class="note" style="margin:0">${ORD.reduce((v,t)=>v+cel(PER,AR,sid,t).slots.length,0)} persona(s)</span></div></td></tr>`;
  ORD.forEach(t=>{const tg=cel(PER,AR,sid,t),tn=tdef(a,t),sh=sinHora(a,t);
   if(bq&&!tg.slots.some(sl=>hitP(sl.personaId)))return;
   const cov=[];for(let d=1;d<=c.dias;d++)cov.push(tg.slots.filter(sl=>TRAB(est(sl,d))).length);
   h+=`<tr class="grp"><td colspan="${c.dias+4}"><div class="gh">
    <span class="t">${unaSub?'':sb.nombre+' · '}${tn.nombre}${tn.ini?' '+tn.ini+'–'+tn.fin:''}${tn.cruza?' (cruza medianoche)':''}${durComp(tn)!==durTurno(tn)?` <span style="color:var(--crit);font-weight:600">computa ${durComp(tn)} h</span>`:''}</span>
    <label>Puestos <span class="stp"><button data-ac="p-" data-t="${t}" data-s="${sid}">−</button><span>${tg.puestos}</span><button data-ac="p+" data-t="${t}" data-s="${sid}">+</button></span></label>
    ${sh?'':`<label>Dotación mínima <span class="stp"><button data-ac="d-" data-t="${t}" data-s="${sid}">−</button><span>${tg.dotacionMinima??0}</span><button data-ac="d+" data-t="${t}" data-s="${sid}">+</button></span></label>`}
    <span class="note" style="margin:0">${tg.slots.length} de ${tg.puestos} ocupados</span></div></td></tr>`;
   for(let i=0;i<tg.puestos;i++){const sl=tg.slots[i];
    if(sl&&!hitP(sl.personaId))continue;
    if(!sl&&bq)continue;
    if(!sl){const hl=HLon('vacantes')||HLon('sinasignar');
     h+=`<tr class="vac"><td class="nm"><button class="vacbtn ${hl?'hl':''}" data-ac="add" data-t="${t}" data-i="${i}" data-s="${sid}">+ Asignar persona al puesto ${i+1}</button></td>`;
     for(let d=1;d<=c.dias;d++)h+=`<td class="${esFeriado(d)?'fer':(finde(d)?'wke':'')}"><div class="cell dis ${hl?'hl':''}">·</div></td>`;
     h+='<td class="sum"></td><td class="sum"></td><td class="sum"></td></tr>';continue;}
    const p=P[sl.personaId],ap=sl.rol==='apoyo';
    const fRow=FLASH&&FLASH.t===t&&FLASH.i===i&&(!FLASH.s||FLASH.s===sid);
    h+=`<tr class="${HLon('ocupados')?'hl-row':''} ${bq?'bqhit':''} ${fRow?'flashrow':''}"><td class="nm"><div class="rowhd"><div class="txt">
     <span class="who lnk" data-ac="vp" data-pid="${sl.personaId}" title="Ver el mes completo de esta persona">${p.nombre}${!p.enMaestro?'<span class="badge b-crit">SIN LEGAJO</span>':''}${p.noche?'<span class="badge b-noc">NOC</span>':''}${p.coord?'<span class="badge b-coo">COORD</span>':''}${p.conv&&p.conv!=='SANIDAD'?'<span class="badge b-fc">FUERA DE CONVENIO</span>':''}${p.prueba&&p.prueba.slice(0,7)>=PER?'<span class="badge b-prb">EN PRUEBA</span>':''}</span>
     <span class="meta">Puesto ${i+1} ·
      <button class="rol ${ap?'ap':''}" data-ac="rol" data-t="${t}" data-i="${i}" data-s="${sid}" title="${ap?'APOYO: sólo trabaja los días marcados. Clic para pasarlo a titular.':'TITULAR: trabaja todos los días sin novedad. Clic para pasarlo a apoyo.'}">${ap?'apoyo':'titular'}</button>
      · ${p.legajo?'Leg. '+p.legajo:'—'} · ${p.categoria}${p.regimen?' · '+p.regimen+'h':''}${p.area!==a.nombre?' · <b>'+p.area+'</b>':''}</span></div>
     <span class="act">
      <button data-ac="up" data-t="${t}" data-i="${i}" data-s="${sid}" title="Subir" ${i===0?'disabled':''}>↑</button>
      <button data-ac="dn" data-t="${t}" data-i="${i}" data-s="${sid}" title="Bajar" ${i===tg.slots.length-1?'disabled':''}>↓</button>
      <span class="gap"></span>
      <button data-ac="cic" data-t="${t}" data-i="${i}" data-s="${sid}" title="Generar la rotación de descansos">◷</button>
      <button data-ac="chg" data-t="${t}" data-i="${i}" data-s="${sid}" title="Cambiar la persona">⇄</button>
      <button data-ac="clr" data-t="${t}" data-i="${i}" data-s="${sid}" title="Borrar novedades y funciones">↺</button>
      <button data-ac="del" data-t="${t}" data-i="${i}" data-s="${sid}" title="Quitar del turno">✕</button></span></div></td>`;
    for(let d=1;d<=c.dias;d++){const e=est(sl,d),fs=fun(sl,d);
     const cfl=!sh&&TRAB(e)&&ck.has(sl.personaId+'|'+d);
     let xc='',xt='',esq='';
     const fnSp=fs.length?`<span class="fn">${fs.map(x=>FNm[x]?FNm[x].ini:'?').join('').slice(0,2)}</span>`:'';
     const cum=cumpleDia(p,d), prb=pruebaDia(p,d);
     if(VERCRUCE){const z=cruce(sl,d,tn);
      if(z&&z.e!=='FUERA_DE_TARJA'&&z.e!=='SIN_MARCA_OK'){
       xc={OK:' xok',FALTA_SALIDA:' xpar',FALTA_ENTRADA:' xpar',SIN_MARCA:' xno',MARCO_EN_FRANCO:' xmarco'}[z.e]||'';
       const eIn=z.ent||'', eOut=z.sal||'';
       if(TRAB(e)){
        esq=`<span class="mk tl2 ${eIn?'':'no'}" title="Entrada">${eIn||'✕'}</span><span class="mk tr2 ${eOut?'':'no'}" title="Salida">${eOut||'✕'}</span>`;
       } else if(z.e==='MARCO_EN_FRANCO'){esq=`<span class="mk tl2 no" title="Marcó estando de descanso">${z.ent}</span>`;}
       xt={OK:' — RELOJ: '+eIn+' a '+eOut+' ('+z.hs+' h)',FALTA_SALIDA:' — RELOJ: entró '+eIn+', sin salida',
        FALTA_ENTRADA:' — RELOJ: sin entrada, salió '+eOut,SIN_MARCA:' — RELOJ: sin ninguna marca',
        MARCO_EN_FRANCO:' — RELOJ: marcó a las '+z.ent+' estando de descanso'}[z.e]||'';
       if(z.tarde>0)xt+=' · LLEGÓ '+z.tarde+' MIN TARDE';
       if(z.antes>0)xt+=' · se retiró '+z.antes+' min antes';}}
     esq+=fnSp;
     const tt=(NV[e]?NV[e].desc:e)+(fs.length?' + '+fs.map(x=>FNm[x]?FNm[x].desc||FNm[x].lab:x).join(', '):'')
      +(cum?' — CUMPLEAÑOS de '+p.nombre+(p.edad?' ('+(p.edad+0)+' años)':''):'')
      +(prb?' — VENCE EL PERÍODO DE PRUEBA (art. 92 bis LCT)':'')
      +(cfl?' — DOBLE ASIGNACIÓN ese día':'')+xt;
     let hl='';
     if(HLon('descansos')&&e==='DES')hl=' hl';
     if(HLon('funciones')&&fs.length)hl=' hl';
     if(HLon('sindefinir')&&e==='SIND')hl=' hl';
     const fl=(FLASH&&FLASH.d===d&&FLASH.t===t&&(FLASH.i===null||FLASH.i===i)&&(!FLASH.s||FLASH.s===sid))?' flash':'';
     h+=`<td class="${esFeriado(d)?'fer':(finde(d)?'wke':'')}"><div class="cell c-${(NV[e]||{fam:'lib'}).fam}${cfl?' conf':''}${xc}${hl}${fl}${cum?' cum':''}${prb?' prb':''}" data-ac="nov" data-t="${t}" data-i="${i}" data-s="${sid}" data-d="${d}" title="${tt}">${NV[e]?NV[e].ab:e}${esq}${cum?'<span class="cmk">●</span>':''}${prb?'<span class="cmk pmk">●</span>':''}</div></td>`;}
    let st=0,sf=0,so=0;
    for(let d=1;d<=c.dias;d++){const e=est(sl,d);
     if(TRAB(e))st++;else if(e==='DES')sf++;else if(e!=='LIB')so++;}
    h+=`<td class="sum">${st}</td><td class="sum">${sf}</td><td class="sum">${so||''}</td></tr>`;}
   if(!sh&&tg.puestos){const min=tg.dotacionMinima||0;
    h+=`<tr class="covrow"><td class="nm">Personas en turno / mínimo ${min}${tn.dow&&tn.dow.length?' · sólo '+tn.dow.map(x=>DOWL[x]).join(', '):''}</td>`;
    cov.forEach((n,ix)=>{const op=opera(tn,ix+1),cl=!op?'na':(n<min?'lo':(n===min?'mid':'ok'));
     h+=`<td><div class="cov ${cl}" title="${op?n+' de '+min+' requeridas':'el turno no opera ese día'}">${op?n:'·'}</div></td>`;});
    h+='<td class="sum" colspan="3"></td></tr>';}});});
 if(bq&&!nHit)h+=`<tr><td class="nm" colspan="${c.dias+4}" style="padding:18px 12px;color:var(--muted)">Ninguna persona de ${donde} coincide con “${BQ}”. Probá con el apellido o con el número de legajo, o cambiá de servicio.</td></tr>`;
 h+='</tbody>';$('#t').innerHTML=h;
 $('#bq').value=BQ; $('.srch').className='srch'+(bq?' on':'');
 // ---- pincel y barra ----
 $('#brush').innerHTML=`Pincel: <i class="c-${(NV[BRUSH.p]||{fam:'lib'}).fam}" style="display:inline-block;width:11px;height:11px;border-radius:3px;border:1px solid var(--ring);vertical-align:-1px"></i> <b>${NV[BRUSH.p]?NV[BRUSH.p].ab:'?'}</b>`;
 $('#brush').title='Pincel: '+(NV[BRUSH.p]?NV[BRUSH.p].desc:'')+(BRUSH.f.length?' + funciones':'')+'. Arrastrá sobre la grilla.';
 $('#un').disabled=!UNDO.length;
 $('#xt').textContent=(VERCRUCE?'✓ ':'')+'Tarja';
 $('#xt').disabled=!hayTarja();
 $('#xt').title=hayTarja()?('Marcas cargadas: '+TARJA[PER].origen):'No hay marcas del reloj cargadas para '+mesLab(PER);
 // ---- paneles ----
 const D=[],A=[],B=[],C=[];
 if(hayTarja()){const r=snapCruce();const rg=TARJA[PER];
  D.push(['i-good','✓',`Turnos con entrada y salida en el reloj: <b>${r.OK}</b> de ${r.tot} (${r.tot?Math.round(r.OK/r.tot*100):0}%).`,'']);
  D.push(['i-warn','!',`<span class="lnkp">Con una sola marca: <b>${r.FALTA_SALIDA+r.FALTA_ENTRADA}</b> (${r.FALTA_SALIDA} sin salida, ${r.FALTA_ENTRADA} sin entrada).</span>`,'det|una']);
  D.push(['i-crit','!',`<span class="lnkp">Planificados sin ninguna marca: <b>${r.SIN_MARCA}</b>.</span>`,'det|sin']);
  if(r.MARCO_EN_FRANCO)D.push(['i-crit','!',`<span class="lnkp">Marcaron estando de descanso: <b>${r.MARCO_EN_FRANCO}</b> día(s).</span>`,'det|franco']);
  if(r.SIN_LEGAJO_EN_TARJA)D.push(['i-crit','!',`<span class="lnkp"><b>${r.SIN_LEGAJO_EN_TARJA}</b> día-persona de gente que no figura en la tarja.</span>`,'det|noleg']);
  if(rg.hasta&&rg.hasta<c.dias)D.push(['i-warn','·',`La tarja cubre del ${rg.desde||1} al ${rg.hasta}: faltan ${c.dias-rg.hasta} día(s). Ningún total es mensual.`,'']);
 } else D.push(['i-warn','·',`No hay marcas del reloj cargadas para ${mesLab(PER)}.`,'']);
 D.push(['i-good','·',pb?`Publicado como <b>versión ${pb.version}</b> el ${pb.fecha}. <b>${Object.keys(pb.acuse).length}</b> acuse(s) registrados.`
   :'Todavía no fue publicado: el personal no lo ve.','']);
 faltas.slice(0,14).forEach(f=>A.push(['i-crit','!',
   `<span class="lnkp">${unaSub?'':sbObj(f.sid).nombre+' · '}${tdef(a,f.t).nombre} del ${f.d}/${PER.slice(5)}: ${f.n} de ${f.min}</span>`,
   `dia|${f.d}|${f.t}||${f.sid}`]));
 if(faltas.length>14)A.push(['i-warn','+',`<span class="lnkp">y ${faltas.length-14} turnos más por debajo del mínimo</span>`,'mod|dot']);
 SUBS.forEach(sid=>ORD.forEach(t=>{const tg=cel(PER,AR,sid,t),v=tg.puestos-tg.slots.length;
  if(v>0)A.push(['i-warn','○',`<span class="lnkp">${unaSub?'':sbObj(sid).nombre+' · '}${tdef(a,t).nombre}: ${v} puesto(s) vacante(s)</span>`,`dia|1|${t}||${sid}`]);
  if(!sinHora(a,t)&&tg.dotacionMinima>tg.slots.length)A.push(['i-crit','!',
   `${unaSub?'':sbObj(sid).nombre+' · '}${tdef(a,t).nombre}: la dotación mínima (${tg.dotacionMinima}) supera las personas asignadas (${tg.slots.length})`,'']);}));
 if(!A.length)A.push(['i-good','OK','Cobertura y puestos sin observaciones','']);
 confSv.slice(0,8).forEach(x=>B.push(['i-crit','!',
   `<span class="lnkp">${P[x.pid].nombre} el ${x.dia}/${PER.slice(5)} figura en ${x.en.map(e=>e.s+' / '+e.t).join(' y ')}</span>`,'mod|doble']));
 const vistos=new Set();
 SUBS.forEach(sid=>ORD.forEach(t=>cel(PER,AR,sid,t).slots.forEach((sl,i)=>{const p=P[sl.personaId];
  if(!p.enMaestro)B.push(['i-crit','!',`"${p.nombre}" no está en el maestro de activos`,'']);
  const na=Object.values(sl.novedades).filter(v=>v==='SIND').length;
  if(na)B.push(['i-crit','?',`<span class="lnkp">${p.nombre}: ${na} día(s) sin definir</span>`,`dia|${(sindL.find(x=>x.pid===sl.personaId)||{d:1}).d}|${t}|${i}|${sid}`]);
  if(tdef(a,t).cruza&&!p.noche)B.push(['i-warn','N',`<span class="lnkp">${p.nombre}: turno que cruza medianoche y el legajo tiene NOCHE = NO</span>`,`per|${sl.personaId}`]);
  if(!vistos.has(sl.personaId)){vistos.add(sl.personaId);
   descansoCorto(sl.personaId).slice(0,2).forEach(x=>B.push(['i-crit','⏱',
    `<span class="lnkp">${p.nombre}: ${x.horas} h entre el ${x.de.turno} del ${x.de.d} y el ${x.a.turno} del ${x.a.d} (art. 197 LCT pide 12 h)</span>`,`per|${sl.personaId}`]));}
  })));
 sinDescL.slice(0,6).forEach(x=>B.push(['i-warn','!',
   `<span class="lnkp">${P[x.pid].nombre}: del ${x.d1} al ${x.d2} sin ningún descanso (art. 204 LCT y CCT 122/75)</span>`,`dia|${x.d1}|${x.t}|${x.i}|${x.sid}`]));
 if(!B.length)B.push(['i-good','OK','Sin observaciones sobre las personas','']);
 const sinCrono=[];DATA.areas.forEach(x=>{const n=x.subareas.reduce((v,s)=>v+codes(x).reduce((w,t)=>w+cel(PER,x.id,s.id,t).slots.length,0),0);
  if(!n)sinCrono.push(x.nombre);});
 C.push(['i-crit','!','<b>Datos de prueba.</b> Las personas son las del maestro real, pero el reparto por turno, los francos, los puestos y la dotación mínima son un ejemplo cargado para probar el módulo. El único cronograma tomado de un archivo real del hospital es el de <b>Enfermería, julio y agosto 2026</b>. Antes de usar esto para decidir algo hay que cargar la grilla real de puestos y dotación mínima por servicio y turno.','']);
 C.push(['i-good','1','Cada <b>área</b> tiene sus turnos, funciones y subáreas, y su propio catálogo. Se administran en <b>Configuración</b>.','']);
 C.push(['i-good','2','El personal se elige del maestro. Si asignás a alguien de otra área queda avisado, no bloqueado.','']);
 C.push(['i-good','3','La doble asignación se controla <b>entre todas las áreas</b>.','']);
 if(sinCrono.length)C.push(['i-warn','!',`En ${mesLab(PER)} todavía no tienen cronograma: <b>${sinCrono.join(', ')}</b>.`,'']);
 C.push(['i-warn','·',`En ${mesLab(PER)}, en todo el hospital: <b>${conf.length}</b> casos de doble asignación.`,'']);
 const CU=cumplesMes().filter(x=>SB===ALL?x.area===a.nombre:SUBS.some(s=>sbObj(s)&&sbObj(s).nombre===x.sub));
 const PB2=pruebasMes().filter(x=>SB===ALL?x.area===a.nombre:SUBS.some(s=>sbObj(s)&&sbObj(s).nombre===x.sub));
 PB2.forEach(x=>B.push(['i-crit','92',
  `<span class="lnkp">${x.p.nombre}: el <b>${x.d}/${PER.slice(5)}</b> vence el período de prueba (art. 92 bis LCT). Hay que decidir antes de esa fecha: se confirma o se notifica la desvinculación.</span>`,`per|${x.p.id}`]));
 CU.slice(0,8).forEach(x=>B.push(['i-cum','●',
  `<span class="lnkp">${x.p.nombre} cumple años el ${x.d}/${PER.slice(5)}${x.p.edad?' ('+(x.p.edad+1)+')':''}</span>`,`per|${x.p.id}`]));
 if(CU.length>8)B.push(['i-cum','●',`y ${CU.length-8} cumpleaños más en el mes`,'']);
 const fsv=DATA.areas.some(x=>Object.values(x.turnos).some(y=>y.hsComp!=null&&y.ini&&durComp(y)!==durTurno(y)));
 if(fsv)C.push(['i-warn','·','Hay turnos con <b>horas computadas distintas de las reales</b> (Recepción fin de semana: 12 h trabajadas, 16 h contabilizadas). Ese criterio entra en el control contra el régimen y en los adicionales por hora, así que conviene tenerlo escrito en el reglamento antes del primer cierre.','']);
 const mk=x=>x.map(([cl,i,tx,ac])=>`<li ${ac?`data-ac="pnl" data-p="${ac}" style="cursor:pointer"`:''}><span class="ic ${cl}">${i}</span><span>${tx}</span></li>`).join('');
 $('#pn').innerHTML=`<section><h3>Cruce con el reloj y publicación</h3><ul>${mk(D)}</ul></section>
  <section><h3>Cobertura y puestos</h3><ul>${mk(A)}</ul>
   <p class="note">Los renglones subrayados llevan directo al día o abren el detalle.</p></section>
  <section><h3>Personas y cumplimiento</h3><ul>${mk(B)}</ul>
   <p class="note">Las alertas legales son indicativas y deben validarse con Recursos Humanos, contra la LCT, el CCT 122/75 y el Reglamento Interno.</p></section>`;
 W.__ctx={faltas,sinDescL,sindL,funL,confSv,SUBS,ast,bajo,sinDesc,vac,ocup,puest,sinleg,conf:confSv};
 const rv=pintarRevision();
 $('#ptr').innerHTML=`<button class="rdy ${rv.no?'no':(rv.wa?'wa':'ok')}" data-ac="rev" title="Abrir la revisión previa a la publicación">`
  +(rv.no?`✕ ${rv.no} punto(s) a corregir antes de publicar`
   :(rv.wa?`! ${rv.wa} punto(s) a revisar antes de publicar`
   :'✓ Revisión previa sin observaciones'))+'</button>';
}
// ---------- popover de novedades ----------
let POPFAM=null, POPVER=false;
function popNov(b){const a=area(),t=b.dataset.t,i=+b.dataset.i,d=+b.dataset.d,sid=sbDe(b);
 const sl=cel(PER,AR,sid,t).slots[i],e=est(sl,d),fs=fun(sl,d),pop=$('#pop'),ok=TRAB(e);
 const alfa=arr=>arr.slice().sort((x,y)=>x.desc.localeCompare(y.desc,'es'));
 const btn=v=>`<button class="rowb ${v.cod===e?'on':''}" data-p="${v.cod}" title="${v.desc}"><i class="c-${v.fam}"></i><b style="font-size:10px;min-width:36px;display:inline-block">${v.ab}</b>${v.desc}</button>`;
 const ASIG=DATA.novedades.filter(x=>x.uso==='crono');
 const frec=alfa(ASIG.filter(x=>x.frec));
 const resto=ASIG.filter(x=>!x.frec);
 const fams={};resto.forEach(x=>{(fams[x.fam]=fams[x.fam]||[]).push(x);});
 let body='<div class="sec">Frecuentes</div><div class="g1">'+alfa(frec).map(btn).join('')+'</div>';
 if(!POPVER&&Object.keys(fams).length)
  body+=`<div class="g1"><button class="rowb vermas" data-vm="1">▾ Ver todas las novedades (${resto.length})</button></div>`;
 if(POPVER){body+='<div class="sec">Todas las novedades</div>';
  Object.keys(fams).sort((x,y)=>(FAM[x]||x).localeCompare(FAM[y]||y,'es')).forEach(f=>{
   const ab=POPFAM===f;
   body+=`<div class="g1"><button class="rowb fam" data-fm="${f}"><span style="width:12px;display:inline-block">${ab?'▾':'▸'}</span><i class="c-${f}"></i>${FAM[f]||f} <span class="sub">(${fams[f].length})</span></button></div>`;
   if(ab)body+='<div class="g1" style="padding-left:12px">'+alfa(fams[f]).map(btn).join('')+'</div>';});
  body+=`<div class="g1"><button class="rowb vermas" data-vm="0">▴ Ver sólo las frecuentes</button></div>`;}
 const auto=DATA.novedades.filter(x=>x.uso==='auto').length;
 pop.innerHTML=`<div class="hd"><b>${P[sl.personaId].nombre}</b><br>${d} de ${MES[PER.slice(5)]} · ${a.nombre} › ${nomSub(sid)} · ${tdef(a,t).nombre}</div>
  <div class="sec" style="color:var(--acc-d);font-size:10.5px">ASIGNAR NOVEDAD</div>${body}
  <div class="sec">Funciones adicionales — podés marcar varias</div>`+
  (a.funciones.length?`<div class="g2 ${ok?'':'dis'}">`+a.funciones.map(f=>
     `<button class="rowb ${fs.includes(f.cod)?'on':''}" data-f="${f.cod}" title="${f.lab}"><span class="ck">✓</span>${f.lab}</button>`).join('')+'</div>'
   :'<div class="note" style="padding:2px 10px 6px">'+a.nombre+' no tiene funciones definidas. Se agregan en Configuración.</div>')+
  (ok||!a.funciones.length?'':'<div class="note" style="padding:2px 10px 6px">Sólo se cargan funciones en un día que la persona trabaja.</div>')+
  (auto?`<div class="note" style="padding:4px 10px 6px;border-top:1px solid var(--grid);margin-top:4px">Hay ${auto} conceptos que no están en esta lista porque los calcula el sistema: horas extras, nocturnidad, UTI, caja. Salen del turno, del servicio, de la función marcada y del cruce con el reloj. No se cargan a mano.</div>`:'')+
  `<div class="ft"><button data-x="1">Cerrar</button></div>`;
 pop.style.display='block';pop.style.left='0px';pop.style.top='0px';
 const r=b.getBoundingClientRect(),hh=pop.offsetHeight;
 pop.style.left=Math.max(8,Math.min(r.left,window.innerWidth-372))+'px';
 const abajo=r.bottom+4+hh<=window.innerHeight-8;
 pop.style.top=(abajo?r.bottom+4:Math.max(8,r.top-hh-4))+'px';
 const re=()=>{render();const nb=ROOT.querySelector(`[data-ac="nov"][data-t="${t}"][data-i="${i}"][data-d="${d}"][data-s="${sid}"]`);if(nb)popNov(nb);};
 pop.querySelectorAll('[data-vm]').forEach(x=>x.onclick=ev=>{ev.stopPropagation();POPVER=x.dataset.vm==='1';popNov(b);});
 pop.querySelectorAll('[data-fm]').forEach(x=>x.onclick=ev=>{ev.stopPropagation();POPFAM=POPFAM===x.dataset.fm?null:x.dataset.fm;popNov(b);});
 pop.querySelectorAll('[data-p]').forEach(x=>x.onclick=ev=>{ev.stopPropagation();const k=x.dataset.p;snap(t,sid);BRUSH={p:k,f:TRAB(k)?fun(sl,d).slice():[]};
  if(k===baseEst(sl))delete sl.novedades[String(d)];else sl.novedades[String(d)]=k;
  if(!TRAB(k))delete sl.funciones[String(d)];re();guardarDias(sl,[d],'NOVEDAD');}); // [BD]
 pop.querySelectorAll('[data-f]').forEach(x=>x.onclick=ev=>{ev.stopPropagation();snap(t,sid);
  const k=x.dataset.f,key=String(d),arr=(sl.funciones[key]||[]).slice(),jj=arr.indexOf(k);
  if(jj>=0)arr.splice(jj,1);else arr.push(k);
  if(arr.length)sl.funciones[key]=arr;else delete sl.funciones[key];
  if(TRAB(est(sl,d)))BRUSH={p:est(sl,d),f:arr.slice()};
  re();guardarDias(sl,[d],'FUNCION');}); // [BD]
 pop.querySelector('[data-x]').onclick=ev=>{ev.stopPropagation();pop.style.display='none';};}
// ---------- pincel ----------
function popBrush(b){const a=area(),pop=$('#pop');
 pop.innerHTML='<div class="hd"><b>Pincel</b><br>Elegí qué pintar y después arrastrá sobre la grilla</div>'+
  '<div class="sec">Novedad que se va a pintar</div><div class="g1">'+
  DATA.novedades.filter(x=>x.uso==='crono').sort((x,y)=>(y.frec||0)-(x.frec||0)||x.desc.localeCompare(y.desc,'es')).map(v=>`<button class="rowb ${v.cod===BRUSH.p?'on':''}" data-bp="${v.cod}" title="${v.desc}"><i class="c-${v.fam}"></i><b style="font-size:10px;min-width:36px;display:inline-block">${v.ab}</b>${v.desc}</button>`).join('')+
  '</div><div class="sec">Funciones que se copian junto con la presencia</div>'+
  (a.funciones.length?`<div class="g2 ${TRAB(BRUSH.p)?'':'dis'}">`+a.funciones.map(f=>
    `<button class="rowb ${BRUSH.f.includes(f.cod)?'on':''}" data-bf="${f.cod}"><span class="ck">✓</span>${f.lab}</button>`).join('')+'</div>'
   :'<div class="note" style="padding:2px 10px 6px">'+a.nombre+' no tiene funciones definidas.</div>')+
  (TRAB(BRUSH.p)?'':'<div class="note" style="padding:2px 10px 6px">Las funciones sólo se copian si la presencia es de trabajo.</div>')+
  '<div class="ft"><button data-x="1">Listo</button></div>';
 pop.style.display='block';pop.style.left='0px';pop.style.top='0px';
 const r=b.getBoundingClientRect(),hh=pop.offsetHeight;
 pop.style.left=Math.max(8,Math.min(r.left,window.innerWidth-372))+'px';
 pop.style.top=(r.bottom+4)+'px';
 pop.querySelectorAll('[data-bp]').forEach(x=>x.onclick=ev=>{ev.stopPropagation();BRUSH.p=x.dataset.bp;
  if(!TRAB(BRUSH.p))BRUSH.f=[];render();popBrush($('#brush'));});
 pop.querySelectorAll('[data-bf]').forEach(x=>x.onclick=ev=>{ev.stopPropagation();const k=x.dataset.bf,i=BRUSH.f.indexOf(k);
  if(i>=0)BRUSH.f.splice(i,1);else BRUSH.f.push(k);render();popBrush($('#brush'));});
 pop.querySelector('[data-x]').onclick=ev=>{ev.stopPropagation();pop.style.display='none';};}
function aplicarBrush(sl,d){const k=String(d);
 if(BRUSH.p===baseEst(sl))delete sl.novedades[k];else sl.novedades[k]=BRUSH.p;
 if(TRAB(BRUSH.p)&&BRUSH.f.length)sl.funciones[k]=BRUSH.f.slice();else delete sl.funciones[k];}
// ---------- ciclo de francos ----------
const CICLOS=[{l:'6 x 1 — seis días de trabajo, uno de franco',n:6,m:1},{l:'5 x 2 — semana de lunes a viernes',n:5,m:2},
 {l:'4 x 1',n:4,m:1},{l:'3 x 1',n:3,m:1},{l:'2 x 2',n:2,m:2},{l:'7 x 2',n:7,m:2},{l:'Personalizado',n:0,m:0}];
function abrirCiclo(t,i,sid){sid=sid||(SB===ALL?area().subareas[0].id:SB);CICLO={t,i,sid};const sl=cel(PER,AR,sid,t).slots[i],p=P[sl.personaId];
 $('#mvt').textContent='Generar la rotación de francos';
 $('#mvs').textContent=p.nombre+' · '+area().turnos[t].nombre+' · puesto '+(i+1)+' · '+mesLab(PER);
 $('#mvc').innerHTML=`<div class="fld"><h4>Ciclo</h4>
   <select id="ciT" style="width:100%">${CICLOS.map((c,k)=>`<option value="${k}">${c.l}</option>`).join('')}</select>
   <div class="inl" id="ciP" style="display:none"><span class="sub">Trabaja</span><input id="ciN" type="number" min="1" max="14" value="6" style="width:70px">
    <span class="sub">días y descansa</span><input id="ciM" type="number" min="1" max="7" value="1" style="width:70px"><span class="sub">día(s)</span></div></div>
  <div class="fld"><h4>Primer franco del mes</h4>
   <div class="inl" style="margin:0"><span class="sub">Día</span><input id="ciD" type="number" min="1" max="${cur().dias}" value="1" style="width:80px">
    <span class="sub" id="ciL"></span></div></div>
  <div class="fld"><h4>Qué hace con lo que ya está cargado</h4>
   <label style="display:flex;gap:8px;align-items:center;padding:3px 0;cursor:pointer"><input type="radio" name="ciR" value="resp" checked style="width:15px;height:15px;padding:0"> Respetar vacaciones, licencias y ART ya cargadas</label>
   <label style="display:flex;gap:8px;align-items:center;padding:3px 0;cursor:pointer"><input type="radio" name="ciR" value="todo" style="width:15px;height:15px;padding:0"> Sobrescribir todo el mes</label></div>
  <p class="note">La rotación se genera sólo para este puesto y este mes. Después la podés ajustar a mano día por día.</p>`;
 const upd=()=>{const k=+$('#ciT').value;$('#ciP').style.display=CICLOS[k].n?'none':'flex';
  const d=+$('#ciD').value;$('#ciL').textContent=d>=1&&d<=cur().dias?'('+dow(d)+')':'';};
 $('#ciT').onchange=upd;$('#ciD').oninput=upd;upd();
 $('#ovv').classList.add('on');}
function aplicarCiclo(){if(!CICLO)return;snap(CICLO.t,CICLO.sid);
 const k=+$('#ciT').value,c0=CICLOS[k];
 const n=c0.n||Math.max(1,+$('#ciN').value),m=c0.m||Math.max(1,+$('#ciM').value);
 const d0=Math.max(1,+$('#ciD').value),resp=document.querySelector('input[name=ciR]:checked').value==='resp';
 const sl=cel(PER,AR,CICLO.sid,CICLO.t).slots[CICLO.i],dias=cur().dias,L=n+m;
 let fr=0;
 for(let d=1;d<=dias;d++){const key=String(d),act=sl.novedades[key];
  if(resp&&NODISP(act))continue;
  const pos=((d-d0)%L+L)%L;
  if(pos<m){sl.novedades[key]='DES';delete sl.funciones[key];fr++;}
  else if(baseEst(sl)==='T')delete sl.novedades[key];
  else sl.novedades[key]='T';}
 $('#ovv').classList.remove('on');CICLO=null;
 guardarDias(sl,Array.from({length:dias},(_,x)=>x+1),'ROTACION',n+' x '+m+' con primer franco el día '+d0); // [BD]
 toast('Rotación '+n+' x '+m+' generada: '+fr+' francos en el mes. Ctrl+Z para deshacer.');render();}
function horasPersona(pid){const c=cur(),R={total:0,noct:0,finde:0,feriado:0,turnos:0,fun:{},sub:{},uti:0,dias:{}};
 DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>{const tn=a.turnos[t];if(!tn.ini)return;
  cel(PER,a.id,s.id,t).slots.forEach(sl=>{if(sl.personaId!==pid)return;
   const ini=hm(tn.ini),fin=hm(tn.fin)+(tn.cruza?1440:0),dur=durComp(tn),durReal=durTurno(tn);
   for(let d=1;d<=c.dias;d++){if(!TRAB(est(sl,d)))continue;
    R.total+=dur;R.turnos++;R.dias[d]=(R.dias[d]||0)+dur;
    if(finde(d))R.finde+=dur; if(esFeriado(d))R.feriado+=dur;
    for(let x=ini;x<fin;x+=15){const h=(x%1440)/60;if(h>=21||h<6)R.noct+=.25;}
    R.sub[s.nombre]=(R.sub[s.nombre]||0)+dur;
    if(/UTI/i.test(s.nombre))R.uti+=dur;
    fun(sl,d).forEach(f=>{const lab=(a.funciones.find(y=>y.cod===f)||{lab:f}).lab;R.fun[lab]=(R.fun[lab]||0)+dur;});}});})));
 return R;}
function vacaciones(p){if(!p.legajo)return null;
 const ing=(DATA.ingresos||{})[String(p.legajo)];if(!ing)return null;
 const y=+PER.slice(0,4),ant=(new Date(y,11,31)-new Date(ing))/31557600000;
 const d=ant<0.5?null:(ant<5?14:ant<10?21:ant<20?28:35);
 return {ingreso:ing,antiguedad:Math.floor(ant),dias:d};}
// ---------- vista de una persona ----------
function vistaPersona(pid){const p=P[pid],c=cur();
 const asg=[];DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>
  cel(PER,a.id,s.id,t).slots.forEach((sl,i)=>{if(sl.personaId===pid)
   asg.push({a,s,t,i,sl,tn:a.turnos[t]});}))));
 $('#mpt').textContent=p.nombre;
 $('#mps').innerHTML=(p.legajo?'Legajo '+p.legajo+' · ':'')+p.area+(p.servicio?' · '+p.servicio:'')+' · '+p.categoria+
  (p.regimen?' · régimen '+p.regimen+' h':'')+
  (p.antig?' · '+p.antig+' de antigüedad':'')+(p.edad?' · '+p.edad+' años':'')+
  (p.conv&&p.conv!=='SANIDAD'?' · <b style="color:var(--crit)">'+p.conv+'</b>':'')+
  (p.coord?' · <b>Coordinador/a</b>':'')+(p.titulo?' · con título':'')+
  '<br>'+mesLab(PER)+' · '+asg.length+' asignación(es)'+
  (p.nac?' · cumple el '+p.nac.slice(8,10)+'/'+p.nac.slice(5,7):'')+
  (p.prueba?' · <b style="color:var(--crit)">período de prueba hasta el '+p.prueba.split('-').reverse().join('/')+'</b>':'');
 let trab=0,fr=0,otros=0,fds=0,noc=0;
 const ocup={};
 asg.forEach(x=>{for(let d=1;d<=c.dias;d++){const e=est(x.sl,d);
   if(TRAB(e)){trab++;ocup[d]=(ocup[d]||0)+1;if(finde(d))fds++;if(x.tn.cruza)noc++;}
   else if(e==='DES')fr++;else if(e!=='LIB')otros++;}});
 const dobles=Object.entries(ocup).filter(([,v])=>v>1).map(([d])=>+d);
 const dc=descansoCorto(pid);
 const esp=p.regimen?Math.round(p.regimen/8*(c.dias/7)):null;
 const H=horasPersona(pid),vc=vacaciones(p);
 const hh=x=>Math.round(x*10)/10;
 const hsReg=p.regimen?Math.round(p.regimen/7*c.dias):null;
 let h=`<div class="pk">
  <div><div class="l">Horas del mes</div><div class="v">${hh(H.total)}</div>${hsReg?`<div class="l">régimen ${p.regimen} h/sem ≈ ${hsReg} h${H.total>hsReg?' · <b style="color:var(--crit)">+'+hh(H.total-hsReg)+' h</b>':''}</div>`:''}</div>
  <div><div class="l">Horas nocturnas 21–06</div><div class="v" style="${H.noct&&!p.noche?'color:var(--crit)':''}">${hh(H.noct)}</div><div class="l">LCT art. 200${p.noche?'':' · legajo NOCHE = NO'}</div></div>
  <div><div class="l">Horas en feriado</div><div class="v">${hh(H.feriado)}</div><div class="l">LCT art. 166</div></div>
  <div><div class="l">Horas fin de semana</div><div class="v">${hh(H.finde)}</div></div>
  <div><div class="l">Turnos que trabaja</div><div class="v">${trab}</div>${esp?`<div class="l">esperados ≈ ${esp}</div>`:''}</div>
  <div><div class="l">Descansos</div><div class="v">${fr}</div></div>
  <div><div class="l">Vac. / lic. / ART</div><div class="v">${otros}</div></div>
  <div><div class="l">Doble asignación</div><div class="v" style="${dobles.length?'color:var(--crit)':''}">${dobles.length}</div></div></div>`;
 const filas=[];
 Object.entries(H.sub).forEach(([k,v])=>filas.push(['Horas en '+k,hh(v)]));
 if(H.uti)filas.push(['Horas en servicios de UTI',hh(H.uti)]);
 Object.entries(H.fun).forEach(([k,v])=>filas.push(['Horas con función: '+k,hh(v)]));
 if(vc)filas.push(['Vacaciones que le corresponden (LCT art. 150)',vc.dias?vc.dias+' días · '+vc.antiguedad+' años de antigüedad':'menos de 6 meses de antigüedad']);
 if(filas.length)h+='<table class="stab" style="margin-bottom:14px"><tbody>'+
   filas.map(([a2,b2])=>`<tr><td>${a2}</td><td style="font-weight:600">${b2}</td></tr>`).join('')+'</tbody></table>';
 if(hayTarja()&&p.legajo!=null){const r={OK:0,FALTA_SALIDA:0,FALTA_ENTRADA:0,SIN_MARCA:0,MARCO_EN_FRANCO:0};
  asg.forEach(x=>{if(!x.tn.ini)return;for(let d=1;d<=c.dias;d++){const z=cruce(x.sl,d,x.tn);
   if(z&&z.e!=='FUERA_DE_TARJA'&&r[z.e]!==undefined)r[z.e]++;}});
  const tt=r.OK+r.FALTA_SALIDA+r.FALTA_ENTRADA+r.SIN_MARCA;
  if(tt)h+=`<div class="pk"><div><div class="l">Turnos con marca completa</div><div class="v" style="color:var(--good)">${r.OK}</div><div class="l">de ${tt} planificados</div></div>
   <div><div class="l">Falta una marca</div><div class="v" style="color:#8a6100">${r.FALTA_SALIDA+r.FALTA_ENTRADA}</div></div>
   <div><div class="l">Sin ninguna marca</div><div class="v" style="color:var(--crit)">${r.SIN_MARCA}</div></div>
   <div><div class="l">Marcó en franco</div><div class="v" style="${r.MARCO_EN_FRANCO?'color:var(--crit)':''}">${r.MARCO_EN_FRANCO}</div></div></div>`;}
 if(!asg.length)h+='<p class="note">No tiene ninguna asignación en este período.</p>';
 else{h+='<table class="ptab"><thead><tr><th>Asignación</th>';
  for(let d=1;d<=c.dias;d++)h+=`<th style="${finde(d)?'color:var(--muted)':''}">${d}<br><span style="font-weight:400;color:var(--muted)">${dow(d)}</span></th>`;
  h+='</tr></thead><tbody>';
  const conReloj=hayTarja()&&p.legajo!=null;
  asg.forEach(x=>{h+=`<tr><td><b>${x.s.nombre}</b><br><span style="font-size:10.5px;color:var(--muted)">${x.a.nombre} · ${x.tn.nombre}${x.tn.ini?' '+x.tn.ini+'–'+x.tn.fin:''}${durComp(x.tn)!==durTurno(x.tn)?' · computa '+durComp(x.tn)+' h':''} · puesto ${x.i+1} · ${x.sl.rol}</span></td>`;
   for(let d=1;d<=c.dias;d++){const e=est(x.sl,d),fs=fun(x.sl,d);
    const fn=fs.length?'<span style="font-size:8px;color:var(--acc);font-weight:700">'+fs.map(y=>(x.a.funciones.find(z=>z.cod===y)||{ini:'?'}).ini).join('')+'</span>':'';
    let mk='',tt2=NV[e]?NV[e].desc:e;
    if(fs.length)tt2+=' + '+fs.map(y=>(x.a.funciones.find(z=>z.cod===y)||{lab:y}).lab).join(', ');
    if(conReloj&&x.tn.ini){const z=cruce(x.sl,d,x.tn);
     if(z&&z.e!=='FUERA_DE_TARJA'&&z.e!=='SIN_MARCA_OK'){
      const cl={OK:'var(--good)',FALTA_SALIDA:'#8a6100',FALTA_ENTRADA:'#8a6100',SIN_MARCA:'var(--crit)',MARCO_EN_FRANCO:'var(--crit)'}[z.e]||'var(--muted)';
      const tx={OK:(z.ent||'')+'<br>'+(z.sal||''),FALTA_SALIDA:(z.ent||'')+'<br>✕',
       FALTA_ENTRADA:'✕<br>'+(z.sal||''),SIN_MARCA:'✕',MARCO_EN_FRANCO:(z.ent||'')+'<br>!'}[z.e]||'';
      mk=`<div style="font-size:7.5px;line-height:1.15;font-weight:700;color:${cl};margin-top:1px">${tx}</div>`;
      tt2+={OK:' — RELOJ '+z.ent+' a '+z.sal+' ('+z.hs+' h)',FALTA_SALIDA:' — RELOJ: entró '+z.ent+', sin salida',
       FALTA_ENTRADA:' — RELOJ: sin entrada, salió '+z.sal,SIN_MARCA:' — RELOJ: sin ninguna marca',
       MARCO_EN_FRANCO:' — RELOJ: marcó '+z.ent+' estando de descanso'}[z.e]||'';
      if(z.tarde>0)tt2+=' · '+z.tarde+' min tarde';
      if(z.antes>0)tt2+=' · se retiró '+z.antes+' min antes';}}
    h+=`<td class="c-${(NV[e]||{fam:'lib'}).fam}" title="${tt2}" style="vertical-align:top">${NV[e]?NV[e].ab:e}${fn}${mk}</td>`;}
   h+='</tr>';});
  h+=`<tr><td><b>Día ocupado</b><br><span style="font-size:10.5px;color:var(--muted)">suma de asignaciones simultáneas</span></td>`;
  for(let d=1;d<=c.dias;d++){const v=ocup[d]||0;
   h+=`<td style="${v>1?'background:var(--crit);color:#fff;font-weight:700':(v?'color:var(--good);font-weight:700':'color:var(--axis)')}">${v||'·'}</td>`;}
  h+='</tr></tbody></table>';}
 const al=[];
 if(dobles.length)al.push(['i-crit','!',`Doble asignación los días ${dobles.join(', ')} de ${MES[PER.slice(5)]}.`]);
 dc.forEach(x=>al.push(['i-crit','⏱',`${x.horas} h de descanso entre el turno ${x.de.turno} del ${x.de.d} y el ${x.a.turno} del ${x.a.d}. El art. 197 de la LCT pide 12 h.`]));
 if(esp&&trab>esp+2)al.push(['i-warn','·',`Trabaja ${trab} turnos y su régimen de ${p.regimen} h daría del orden de ${esp}. Verificar horas extra.`]);
 if(esp&&trab<esp-3)al.push(['i-warn','·',`Trabaja ${trab} turnos contra ${esp} que daría su régimen de ${p.regimen} h. Verificar licencias o carga incompleta.`]);
 if(noc&&!p.noche)al.push(['i-warn','N','Tiene turnos que cruzan la medianoche y el campo NOCHE del legajo está en NO. Verificar qué liquida ese campo.']);
 let f=0;for(let d=1;d<=c.dias-6;d++){let hay=false;
  for(let k=d;k<d+7;k++)if(asg.some(x=>ESDESC(est(x.sl,k))))hay=true;
  if(!hay){f=d;break;}}
 if(f)al.push(['i-warn','!',`Del ${f} al ${f+6} no tiene ningún descanso cargado (art. 204 LCT y CCT 122/75).`]);
 if(!al.length)al.push(['i-good','OK','Sin observaciones sobre el mes de esta persona.']);
 h+='<div style="margin-top:14px"><h3 style="margin:0 0 8px;font-size:12.5px;text-transform:uppercase;letter-spacing:.05em;color:var(--ink2)">Observaciones</h3><ul style="margin:0;padding:0;list-style:none">'
  +al.map(([cl,i,tx])=>`<li style="padding:5px 0;border-bottom:1px solid var(--grid);font-size:12.5px;display:flex;gap:8px"><span class="ic ${cl}">${i}</span><span>${tx}</span></li>`).join('')
  +'</ul><p class="note">Las alertas legales son indicativas y deben validarse con Recursos Humanos.</p></div>';
 $('#mpc').innerHTML=h;$('#ovp').classList.add('on');}
// ---------- tablero del dia ----------
let DIA=1;
function tableroDia(d){DIA=Math.max(1,Math.min(cur().dias,d||DIA));
 const c=cur(),fer=esFeriado(DIA);
 $('#mtt').textContent='Tablero del '+DIA+' de '+MES[PER.slice(5)]+' de '+PER.slice(0,4)+' ('+(({D:'domingo',L:'lunes',M:'martes',J:'jueves',V:'viernes',S:'sábado'})[dow(DIA)]||dow(DIA))+')';
 $('#mts').textContent=(fer?'FERIADO: '+fer+' · ':'')+(hayTarja()?'con marcas del reloj cargadas':'sin marcas del reloj para este período');
 let tot=0,pres=0,marc=0,falt=0,h=`<div class="inl" style="margin:0 0 12px">
  <button data-ac="d<">‹ Día anterior</button><input id="dInp" type="number" min="1" max="${c.dias}" value="${DIA}" style="width:80px">
  <button data-ac="d>">Día siguiente ›</button><span class="sub" id="dLab"></span></div>`;
 const secc=[];
 DATA.areas.forEach(a=>{let bloques='';
  a.subareas.forEach(s=>codes(a).forEach(t=>{const tn=a.turnos[t];if(!tn.ini)return;
   if(!opera(tn,DIA))return;
   const tg=cel(PER,a.id,s.id,t),gente=tg.slots.filter(sl=>TRAB(est(sl,DIA)));
   if(!gente.length&&!tg.dotacionMinima)return;
   tot++;if(gente.length>=(tg.dotacionMinima||0))pres++;
   const rows=gente.map(sl=>{const p=P[sl.personaId],z=cruce(sl,DIA,tn);
    let est2='',cl='';
    if(z){est2={OK:'entrada '+(z.ent||'')+' · salida '+(z.sal||''),FALTA_SALIDA:'entró '+(z.ent||'')+' · sin salida',
      FALTA_ENTRADA:'sin entrada · salió '+(z.sal||''),SIN_MARCA:'sin marcas',SIN_LEGAJO_EN_TARJA:'no está en la tarja',
      FUERA_DE_TARJA:'sin datos del reloj ese día'}[z.e]||'';
     cl={OK:'var(--good)',FALTA_SALIDA:'#8a6100',FALTA_ENTRADA:'#8a6100',SIN_MARCA:'var(--crit)'}[z.e]||'var(--muted)';
     if(z.e==='OK')marc++;else if(z.e==='SIN_MARCA')falt++;}
    const fs=fun(sl,DIA).map(x=>(a.funciones.find(y=>y.cod===x)||{lab:x}).lab).join(', ');
    return `<tr><td>${p.nombre}${fs?' <span class="sub">· '+fs+'</span>':''}</td>
     <td class="sub">${p.legajo??'—'}</td><td style="color:${cl};font-size:11.5px">${est2}</td></tr>`;}).join('');
   const falta=(tg.dotacionMinima||0)-gente.length;
   bloques+=`<div style="margin:0 0 10px"><div style="display:flex;gap:10px;align-items:baseline;padding:5px 0;border-bottom:1px solid var(--grid)">
     <b style="font-size:12.5px">${s.nombre}</b><span class="sub">${tn.nombre} ${tn.ini}–${tn.fin}</span>
     <span style="flex:1"></span><span style="font-size:11.5px;font-weight:700;color:${falta>0?'var(--crit)':'var(--good)'}">${gente.length} / ${tg.dotacionMinima||0}${falta>0?' · faltan '+falta:''}</span></div>
    ${rows?'<table class="stab"><tbody>'+rows+'</tbody></table>':'<div class="note" style="padding:6px 0">Sin nadie asignado ese día.</div>'}</div>`;}));
  if(bloques)secc.push(`<div style="margin-bottom:18px"><h3 style="margin:0 0 6px;font-size:12.5px;text-transform:uppercase;letter-spacing:.05em;color:var(--acc-d)">${a.nombre}</h3>${bloques}</div>`);});
 h+=`<div class="pk"><div><div class="l">Turnos activos</div><div class="v">${tot}</div></div>
  <div><div class="l">Cumplen la dotación</div><div class="v" style="color:${pres<tot?'var(--crit)':'var(--good)'}">${pres}</div><div class="l">de ${tot}</div></div>`+
  (hayTarja()?`<div><div class="l">Con marca completa</div><div class="v" style="color:var(--good)">${marc}</div></div>
   <div><div class="l">Sin ninguna marca</div><div class="v" style="color:${falt?'var(--crit)':''}">${falt}</div></div>`:'')+'</div>';
 h+=secc.join('')||'<p class="note">Ningún turno con gente asignada ese día.</p>';
 $('#mtc').innerHTML=h;$('#ovt').classList.add('on');
 $('#dInp').onchange=e=>tableroDia(+e.target.value);}
// ---------- equidad ----------
let EQO={k:'noct',dir:-1};
function equidad(){const c=cur(),m={};
 DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>{const tn=a.turnos[t];
  cel(PER,a.id,s.id,t).slots.forEach(sl=>{const pid=sl.personaId;
   if(!m[pid])m[pid]={pid,turnos:0,horas:0,noct:0,finde:0,feriado:0,fr:0,noches:0,areas:new Set()};
   const o=m[pid];o.areas.add(a.nombre);
   const ini=tn.ini?hm(tn.ini):0,fin=tn.ini?hm(tn.fin)+(tn.cruza?1440:0):0,dur=durComp(tn);
   for(let d=1;d<=c.dias;d++){const e=est(sl,d);
    if(e==='DES'){o.fr++;continue;}
    if(!TRAB(e)||!tn.ini)continue;
    o.turnos++;o.horas+=dur;if(finde(d))o.finde++;if(esFeriado(d))o.feriado++;if(tn.cruza)o.noches++;
    for(let x=ini;x<fin;x+=15){const hh2=(x%1440)/60;if(hh2>=21||hh2<6)o.noct+=.25;}}});})));
 const rows=Object.values(m);
 const cols=[['nombre','Persona'],['areas','Áreas'],['turnos','Turnos'],['horas','Horas'],['noct','Hs noct.'],
   ['noches','Turnos noche'],['finde','Fines de sem.'],['feriado','Feriados'],['fr','Descansos']];
 rows.forEach(r=>{r.nombre=P[r.pid].nombre;r.horas=Math.round(r.horas*10)/10;r.noct=Math.round(r.noct*10)/10;r.areasN=r.areas.size;});
 rows.sort((x,y)=>{const k=EQO.k;const a2=k==='nombre'?x.nombre:x[k],b2=k==='nombre'?y.nombre:y[k];
  return (a2>b2?1:a2<b2?-1:0)*EQO.dir;});
 const mx={};['turnos','horas','noct','noches','finde','feriado','fr'].forEach(k=>mx[k]=Math.max(1,...rows.map(r=>r[k])));
 $('#met').textContent='Equidad en el reparto de turnos · '+mesLab(PER);
 $('#mes').textContent=rows.length+' personas con asignación en el período, en todas las áreas. Clic en una columna para ordenar.';
 $('#mec').innerHTML='<table class="stab"><thead><tr>'+cols.map(([k,l])=>`<th data-ac="eqs" data-k="${k}">${l}${EQO.k===k?(EQO.dir<0?' ▼':' ▲'):''}</th>`).join('')+'</tr></thead><tbody>'+
  rows.map(r=>`<tr><td><b>${r.nombre}</b></td><td class="sub">${[...r.areas].join(', ')}</td>`+
   ['turnos','horas','noct','noches','finde','feriado','fr'].map(k=>
     `<td>${r[k]}<span class="bar" style="width:${Math.round(r[k]/mx[k]*34)}px"></span></td>`).join('')+'</tr>').join('')+
  '</tbody></table><p class="note">Las horas nocturnas son las que caen en la franja 21:00–06:00 según el horario declarado de cada turno. Sirven para comparar el reparto, no para liquidar.</p>';
 $('#ove').classList.add('on');}
// ---------- cierre del mes ----------
let CZ='nov';
function cierre(tab){CZ=tab||CZ;const c=cur();
 $('#mzt').textContent='Cierre de '+mesLab(PER);
 $('#mzs').textContent=hayTarja()
  ?('Horas y puntualidad calculadas sobre las marcas del reloj. '+TARJA[PER].origen)
  :('No hay marcas del reloj para este período: las horas se estiman sobre lo programado y quedan marcadas como estimadas.');
 const tabs=[['nov','Novedades a liquidar'],['hs','Horas y adicionales al régimen'],['pt','Puntualidad'],['nu','Noche y UTI']];
 $('#mzn').innerHTML=tabs.map(([k,l])=>`<button class="${k===CZ?'pri':''}" data-ac="cz" data-k="${k}">${l}</button>`).join('');
 let h='',n=0;
 if(CZ==='nov'){const nv=novedadesMes();n=nv.length;
  W.__csv=[['legajo','persona','concepto','codigo','desde','hasta','cantidad','unidad','requiere_respaldo','observaciones'],
   ...nv.map(x=>[x.legajo??'',x.persona,x.concepto,x.codigo,x.desde,x.hasta,x.cantidad,x.unidad,x.resp?'SI':'NO',x.detalle])];
  const sinCod=nv.filter(x=>x.codigo==='A DEFINIR').length;
  h=`<div class="pk"><div><div class="l">Novedades generadas</div><div class="v">${nv.length}</div></div>
   <div><div class="l">Sin código asignado</div><div class="v" style="${sinCod?'color:var(--crit)':''}">${sinCod}</div><div class="l">falta la tabla de mapeo</div></div>
   <div><div class="l">Requieren respaldo</div><div class="v">${nv.filter(x=>x.resp).length}</div><div class="l">certificado o comprobante</div></div>
   <div><div class="l">Personas alcanzadas</div><div class="v">${new Set(nv.map(x=>x.pid)).size}</div></div></div>
   <p class="note" style="margin:0 0 10px">Esto es lo que el cronograma le entregaría al módulo de novedades. El código sale de la tabla de mapeo que define RRHH: mientras diga "A DEFINIR", ese concepto no se puede liquidar.</p>
   <table class="stab"><thead><tr><th>Legajo</th><th>Persona</th><th>Concepto</th><th>Código</th><th>Desde</th><th>Hasta</th><th>Cant.</th><th>Unidad</th><th>Respaldo</th><th>Observaciones</th></tr></thead><tbody>`+
   nv.map(x=>`<tr><td>${x.legajo??'—'}</td><td style="text-align:left"><b>${x.persona}</b></td>
    <td style="text-align:left">${x.concepto}</td>
    <td style="${x.codigo==='A DEFINIR'?'color:var(--crit);font-weight:700':'font-family:monospace'}">${x.codigo}</td>
    <td>${x.desde.slice(8)}/${x.desde.slice(5,7)}</td><td>${x.hasta.slice(8)}/${x.hasta.slice(5,7)}</td>
    <td><b>${x.cantidad}</b></td><td class="sub">${x.unidad}</td><td>${x.resp?'<span style="color:var(--crit)">sí</span>':'—'}</td>
    <td class="sub" style="text-align:left">${x.detalle}</td></tr>`).join('')+'</tbody></table>';}
 if(CZ==='hs'){const pids=[...new Set(DATA.areas.flatMap(a=>a.subareas.flatMap(s=>codes(a).flatMap(t=>
    cel(PER,a.id,s.id,t).slots.map(sl=>sl.personaId)))))];
  const filas=[];pids.forEach(pid=>{const w=extrasPersona(pid);if(!w.length)return;
   const tot={real:0,prog:0,base:0,ex:0,o48:0};w.forEach(x=>{tot.real+=x.real;tot.prog+=x.prog;tot.base+=x.base;tot.ex+=x.ex;tot.o48+=x.over48;});
   filas.push({pid,p:P[pid],w,...tot});});
  filas.sort((a,b)=>b.ex-a.ex);n=filas.length;
  W.__csv=[['legajo','persona','regimen_sem','semana_desde','semana_hasta','dias_disponibles','regimen_ajustado','horas_registradas','horas_programadas','horas_adicionales','de_esas_sobre_48'],
   ...filas.flatMap(f=>f.w.map(x=>[f.p.legajo??'',f.p.nombre,f.p.regimen,x.d1,x.d2,x.disp,x.base,x.real,x.prog,x.ex,x.over48]))];
  const totEx=filas.reduce((s,f)=>s+f.ex,0),totO=filas.reduce((s,f)=>s+f.o48,0);
  h=`<div class="pk"><div><div class="l">Horas adicionales al régimen</div><div class="v">${Math.round(totEx)}</div><div class="l">${hayTarja()?'sobre marcas del reloj':'ESTIMADO sobre lo programado'}</div></div>
   <div><div class="l">Personas con adicionales</div><div class="v">${filas.filter(f=>f.ex>0).length}</div><div class="l">de ${filas.length}</div></div>
   <div><div class="l">De esas, por encima de 48 h/sem</div><div class="v" style="${totO?'color:var(--crit)':''}">${Math.round(totO)}</div><div class="l">informativo · LCT art. 201</div></div></div>
   <p class="note" style="margin:0 0 10px">El régimen semanal se prorratea por los días disponibles: si la persona tuvo vacaciones, licencia o ART esa semana, la base baja en proporción y esos días no generan adicionales. Las semanas parciales del borde del mes están marcadas.</p>
   <table class="stab"><thead><tr><th>Legajo</th><th>Persona</th><th>Rég.</th><th>Semana</th><th>Días disp.</th><th>Base</th><th>Registradas</th><th>Programadas</th><th>Adicionales</th><th>Sobre 48</th></tr></thead><tbody>`+
   filas.flatMap(f=>f.w.map((x,i)=>`<tr><td>${i?'':(f.p.legajo??'—')}</td><td style="text-align:left">${i?'':'<b>'+f.p.nombre+'</b>'}</td>
    <td>${i?'':f.p.regimen}</td><td class="sub">${x.d1}–${x.d2}${x.parcial?' *':''}</td><td>${x.disp}</td><td>${x.base}</td>
    <td>${x.real||'—'}</td><td class="sub">${x.prog}</td>
    <td style="${x.ex?'font-weight:700;color:var(--acc-d)':''}">${x.ex||'—'}</td>
    <td style="${x.over48?'font-weight:700;color:var(--crit)':''}">${x.over48||'—'}</td></tr>`)).join('')+
   '</tbody></table><p class="note">* semana parcial: no está completa dentro del mes, así que la comparación contra el régimen no es válida y <b>sus horas adicionales no se envían a sueldos en este cierre</b>: se liquidan en el mes en el que la semana termina. Es el criterio que evita cobrar dos veces el mismo tramo o no cobrarlo nunca, y hay que dejarlo escrito en el procedimiento antes del primer cierre.</p>';}
 if(CZ==='pt'){if(!hayTarja()){h='<p class="note">La puntualidad se calcula sobre las marcas del reloj y este período no tiene tarja cargada.</p>';W.__csv=null;}
  else{const m={};
   DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>{const tn=a.turnos[t];if(!tn.ini)return;
    cel(PER,a.id,s.id,t).slots.forEach(sl=>{const pid=sl.personaId;
     for(let d=1;d<=c.dias;d++){const z=cruce(sl,d,tn);if(!z)continue;
      if(!m[pid])m[pid]={pid,tarde:0,minT:0,antes:0,minA:0,ok:0,det:[]};
      const o=m[pid];
      if(z.e==='OK')o.ok++;
      if(z.tarde>0){o.tarde++;o.minT+=z.tarde;o.det.push({d,min:z.tarde,tipo:'tarde',h:z.ent,tn:tn.nombre,s:s.nombre});}
      if(z.antes>0){o.antes++;o.minA+=z.antes;o.det.push({d,min:z.antes,tipo:'antes',h:z.sal,tn:tn.nombre,s:s.nombre});}}});})));
   const filas=Object.values(m).filter(x=>x.tarde||x.antes).sort((a,b)=>b.minT-a.minT);n=filas.length;
   W.__csv=[['legajo','persona','llegadas_tarde','minutos_tarde','retiros_anticipados','minutos_anticipados','detalle'],
    ...filas.map(f=>[P[f.pid].legajo??'',P[f.pid].nombre,f.tarde,f.minT,f.antes,f.minA,
     f.det.map(x=>x.d+'/'+PER.slice(5)+' '+x.tipo+' '+x.min+'min ('+x.h+')').join(' | ')])];
   const tolTxt=[...new Set(DATA.areas.map(a=>a.tolIn))].join(' / ');
   h=`<div class="pk"><div><div class="l">Personas con llegadas tarde</div><div class="v" style="${filas.length?'color:var(--crit)':''}">${filas.filter(f=>f.tarde).length}</div></div>
    <div><div class="l">Llegadas tarde</div><div class="v">${filas.reduce((s,f)=>s+f.tarde,0)}</div></div>
    <div><div class="l">Minutos acumulados</div><div class="v">${filas.reduce((s,f)=>s+f.minT,0)}</div><div class="l">≈ ${Math.round(filas.reduce((s,f)=>s+f.minT,0)/60*10)/10} h</div></div>
    <div><div class="l">Retiros anticipados</div><div class="v">${filas.reduce((s,f)=>s+f.antes,0)}</div></div></div>
    <p class="note" style="margin:0 0 10px">Tolerancia aplicada: ${tolTxt} minutos de ingreso, configurable por área en <b>Configuración</b>. Sólo se evalúan los turnos con marca; los que no tienen ninguna marca aparecen en el cruce, no acá.</p>
    <table class="stab"><thead><tr><th>Legajo</th><th>Persona</th><th>Tarde</th><th>Min. tarde</th><th>Retiros ant.</th><th>Min. ant.</th><th>Días</th></tr></thead><tbody>`+
    filas.map(f=>`<tr><td>${P[f.pid].legajo??'—'}</td><td style="text-align:left"><b>${P[f.pid].nombre}</b></td>
     <td style="${f.tarde?'font-weight:700;color:var(--crit)':''}">${f.tarde||'—'}</td><td>${f.minT||'—'}</td>
     <td>${f.antes||'—'}</td><td>${f.minA||'—'}</td>
     <td class="sub" style="text-align:left;font-size:11px">${f.det.slice(0,8).map(x=>x.d+' '+(x.tipo==='tarde'?'+':'-')+x.min+"'").join(' · ')}${f.det.length>8?' …':''}</td></tr>`).join('')+
    '</tbody></table>';}}
 if(CZ==='nu'){const pids=[...new Set(DATA.areas.flatMap(a=>a.subareas.flatMap(s=>codes(a).flatMap(t=>
    cel(PER,a.id,s.id,t).slots.map(sl=>sl.personaId)))))];
  const filas=[];pids.forEach(pid=>{const p=P[pid],ts=turnosDe(pid);
   let noc=0,tot=0,uti=0;const subs=new Set();
   ts.forEach(x=>{for(let d=1;d<=c.dias;d++){if(!TRAB(est(x.sl,d)))continue;
    tot++;if(x.tn.cruza)noc++;if(/UTI/i.test(x.s.nombre)){uti++;subs.add(x.s.nombre);}}});
   if(!tot)return;
   const pctN=noc/tot,pctU=uti/tot;
   let accN='',accU='';
   if(pctN>=0.8&&!p.noche)accN='Cambiar el legajo a Noche = SÍ';
   else if(pctN>0&&pctN<0.8&&!p.noche)accN='Adicional por '+noc+' día(s), sin cambiar el legajo';
   else if(pctN===0&&p.noche)accN='Cambiar el legajo a Noche = NO';
   if(pctU>=0.8&&!p.uti)accU='Cambiar el legajo a UTI = SÍ';
   else if(pctU>0&&pctU<0.8&&!p.uti)accU='Adicional por '+uti+' día(s), sin cambiar el legajo';
   else if(pctU===0&&p.uti)accU='Cambiar el legajo a UTI = NO';
   if(accN||accU)filas.push({p,noc,uti,tot,pctN,pctU,accN,accU,subs:[...subs].join(', ')});});
  filas.sort((a,b)=>b.pctN-a.pctN);n=filas.length;
  W.__csv=[['legajo','persona','turnos','turnos_noche','dias_uti','noche_legajo','uti_legajo','accion_noche','accion_uti'],
   ...filas.map(f=>[f.p.legajo??'',f.p.nombre,f.tot,f.noc,f.uti,f.p.noche?'SÍ':'NO',f.p.uti?'SÍ':'NO',f.accN,f.accU])];
  h=`<div class="pk"><div><div class="l">Legajos a revisar</div><div class="v" style="${filas.length?'color:var(--crit)':''}">${filas.length}</div></div>
   <div><div class="l">Cambios de condición</div><div class="v">${filas.filter(f=>/Cambiar/.test(f.accN+f.accU)).length}</div><div class="l">todo el mes en esa condición</div></div>
   <div><div class="l">Adicionales por días</div><div class="v">${filas.filter(f=>/Adicional/.test(f.accN+f.accU)).length}</div><div class="l">cobertura temporal</div></div></div>
   <p class="note" style="margin:0 0 10px">El criterio aplicado es el que usa hoy el hospital: si la persona estuvo todo el mes en esa condición, corresponde cambiar el legajo; si fue una cobertura temporal, corresponde el adicional por días sin tocar el legajo. El umbral está en 80% de los turnos del mes.</p>
   <table class="stab"><thead><tr><th>Legajo</th><th>Persona</th><th>Turnos</th><th>Noche</th><th>UTI</th><th>Legajo dice</th><th>Qué corresponde</th></tr></thead><tbody>`+
   filas.map(f=>`<tr><td>${f.p.legajo??'—'}</td><td style="text-align:left"><b>${f.p.nombre}</b>${f.subs?'<br><span class="sub">'+f.subs+'</span>':''}</td>
    <td>${f.tot}</td><td>${f.noc?f.noc+' ('+Math.round(f.pctN*100)+'%)':'—'}</td><td>${f.uti?f.uti+' ('+Math.round(f.pctU*100)+'%)':'—'}</td>
    <td class="sub">Noche ${f.p.noche?'SÍ':'NO'} · UTI ${f.p.uti?'SÍ':'NO'}</td>
    <td style="text-align:left;color:var(--crit)">${[f.accN,f.accU].filter(Boolean).join('<br>')}</td></tr>`).join('')+'</tbody></table>';}
 $('#mzc').innerHTML=h;
 $('#mzf').textContent=n+' registro(s)';
 $('#mzd').disabled=!W.__csv;
 $('#ovz').classList.add('on');}
// ---------- detalles ----------
function modalDet(tit,sub,html){$('#mtt').textContent=tit;$('#mts').textContent=sub;
 $('#mtc').innerHTML=html;$('#ovt').classList.add('on');}
const nomSub=id=>(area().subareas.find(s=>s.id===id)||{nombre:id}).nombre;
function detDotacion(){const X=W.__ctx||{},f=X.faltas||[],a=area();
 modalDet('Días por debajo de la dotación mínima',
  f.length+' turno-día en '+(SB===ALL?a.nombre+' completa':nomSub(SB))+' · '+mesLab(PER)+'. Hacé clic en una fila para ir a ese día.',
  f.length?'<table class="stab"><thead><tr><th>Servicio</th><th>Turno</th><th>Día</th><th>Asignados</th><th>Mínimo</th><th>Faltan</th></tr></thead><tbody>'+
   f.map(x=>`<tr data-ac="goto" data-g="${x.d}|${x.t}||${x.sid}" style="cursor:pointer">
    <td style="text-align:left"><b>${nomSub(x.sid)}</b></td><td style="text-align:left">${tdef(a,x.t).nombre}</td>
    <td>${x.d}/${PER.slice(5)} <span class="sub">${dow(x.d)}</span></td><td>${x.n}</td><td>${x.min}</td>
    <td style="color:var(--crit);font-weight:700">${x.min-x.n}</td></tr>`).join('')+'</tbody></table>'
   :'<p class="note">Todos los turnos cumplen la dotación mínima cargada.</p>');}
function proponerDesc(sid,t,i,d1,d2){const tg=cel(PER,AR,sid,t),min=tg.dotacionMinima||0,out=[];
 for(let d=d1;d<=d2;d++){const sl=tg.slots[i];if(!sl||!TRAB(est(sl,d)))continue;
  const cov=tg.slots.filter(x=>TRAB(est(x,d))).length;
  out.push({d,cov,holgura:cov-min,ok:cov-1>=min});}
 return out.sort((x,y)=>y.holgura-x.holgura);}
// Plan completo del mes: en vez de tapar el primer tramo, resuelve todos.
// Elige el ULTIMO dia posible de cada tramo, que es lo que hace que un solo
// descanso cubra la mayor cantidad de ventanas siguientes; con domingo como
// desempate, que es el dia que pide el art. 204 de la LCT.
function planDescanso(x){const c=cur(),tg=cel(PER,AR,x.sid,x.t),min=tg.dotacionMinima||0;
 const sl=tg.slots[x.i]; if(!sl)return {pasos:[],resuelto:false};
 const ts=turnosDe(x.pid), W=[];
 for(let d=1;d<=c.dias;d++)W.push(ts.some(y=>TRAB(est(y.sl,d))));
 const pasos=[], puestos=new Set();
 for(let g=0;g<12;g++){
  let bad=null;
  for(let d=1;d<=c.dias-6;d++){let libre=false;
   for(let k=d;k<d+7;k++)if(!W[k-1]){libre=true;break;}
   if(!libre){bad={d1:d,d2:d+6};break;}}
  if(!bad)return {pasos,resuelto:true};
  const cand=[];
  for(let d=bad.d1;d<=bad.d2;d++){
   if(puestos.has(d)||!TRAB(est(sl,d)))continue;
   const cov=tg.slots.filter(y=>TRAB(est(y,d))).length;
   cand.push({d,cov,min,holgura:cov-min,ok:cov-1>=min,dom:dow(d)==='D'});}
  if(!cand.length)return {pasos,resuelto:false,tramo:bad,motivo:'esta persona no trabaja ningún día de ese tramo en este puesto'};
  const buenos=cand.filter(y=>y.ok);
  const pool=buenos.length?buenos:cand;
  pool.sort((y,z)=>(z.d+(z.dom?0.5:0))-(y.d+(y.dom?0.5:0)));
  const el=pool[0];
  pasos.push(Object.assign({},el,{tramo:bad,forzado:!buenos.length}));
  puestos.add(el.d); W[el.d-1]=false;}
 return {pasos,resuelto:false,motivo:'demasiados tramos sin descanso'};}
// Revision previa a publicar: convierte los indicadores sueltos en una lista
// de control con severidad, para que el coordinador no publique un mes a medio
// cargar y RRHH no descubra los huecos recien en el cierre.
function revision(){const X=W.__ctx||{},c=cur();
 const R=[];
 const add=(k,sev,lab,det,ac)=>R.push({k,sev,lab,det,ac});
 add('sindefinir',X.ast?'no':'ok','Días sin concepto asignado',
  X.ast?X.ast+' día(s) quedaron con el símbolo * del Excel y no significan nada para liquidación.':'Todos los días del mes tienen un concepto.','hl|sindefinir');
 add('doble',(X.conf&&X.conf.length)?'no':'ok','Doble asignación',
  (X.conf&&X.conf.length)?X.conf.length+' caso(s): la misma persona figura trabajando en dos lugares el mismo día.':'Nadie figura en dos lugares el mismo día.','mod|doble');
 add('sinleg',X.sinleg?'no':'ok','Personas sin legajo en el maestro',
  X.sinleg?X.sinleg+' asignación(es) a personas que no están en Colaboradores: no se les puede liquidar nada.':'Todas las personas asignadas existen en Colaboradores.','');
 add('sindesc',X.sinDesc?'no':'ok','Descanso semanal (art. 204 LCT)',
  X.sinDesc?X.sinDesc+' persona(s) con siete días corridos sin ningún día libre.':'Todas las personas tienen al menos un día libre cada siete.','mod|sindesc');
 add('dot',X.bajo?'wa':'ok','Cobertura mínima',
  X.bajo?X.bajo+' día(s) por debajo de la dotación mínima cargada.':'Todos los turnos cumplen la dotación mínima en los días que operan.','mod|dot');
 add('vacantes',X.vac?'wa':'ok','Puestos vacantes',
  X.vac?X.vac+' puesto(s) definidos sin nadie asignado: o se cubren, o se bajan los puestos del turno.':'No quedan puestos definidos sin cubrir.','hl|vacantes');
 if(hayTarja()){const r=snapCruce(),pc=r.tot?r.OK/r.tot:1;
  add('cruce',pc>=0.9?'ok':(pc>=0.7?'wa':'no'),'Cruce con el reloj',
   r.tot?('Con entrada y salida completas '+r.OK+' de '+r.tot+' turnos ('+Math.round(pc*100)+'%). Sin ninguna marca: '+(r.SIN_MARCA||0)+'. Los turnos sin par completo no computan horas y hay que resolverlos antes del cierre.')
   :'Sin datos del reloj para este mes.','det|sin');}
 return R;}
function pintarRevision(){const R=revision();
 const no=R.filter(x=>x.sev==='no').length, wa=R.filter(x=>x.sev==='wa').length;
 const bn=$('#bellN'); if(bn){bn.textContent=String(no+wa); bn.style.display=(no+wa)?'flex':'none';}
 return {no,wa,R};}
function modalRevision(forzar){const {no,wa,R}=pintarRevision();
 const cab=no?`Hay ${no} punto(s) que conviene corregir antes de publicar. Publicar igual no está prohibido, pero el error viaja al recibo y después hay que rectificarlo.`
  :(wa?`Hay ${wa} punto(s) para mirar. Ninguno impide publicar.`
  :'El mes pasó todos los controles. Se puede publicar.');
 modalDet('Revisión previa a la publicación', area().nombre+' › '+(SB===ALL?'toda el área':nomSub(SB))+' · '+mesLab(PER)+'. '+cab,
  '<ul class="chk">'+R.map(x=>`<li>
    <span class="st ${x.sev}">${x.sev==='ok'?'✓':(x.sev==='wa'?'!':'✕')}</span>
    <span class="tx"><b>${x.lab}</b><span>${x.det}</span></span>
    ${x.ac&&x.sev!=='ok'?`<button class="mini" data-ac="pnl" data-p="${x.ac}">Ver</button>`:''}</li>`).join('')+'</ul>'+
  (forzar?`<div class="inl" style="margin-top:14px;justify-content:flex-end">
     <button data-ac="pubno">Volver a corregir</button>
     <button class="pri" data-ac="pubsi">Publicar igual</button></div>`:'')+
  `<p class="note">Esta revisión no reemplaza la lectura del cronograma. Mira lo que se puede contar: días sin definir, gente duplicada, legajos que no existen, descanso semanal, cobertura y puestos vacíos. Lo que no puede ver es si la persona correcta está en el turno correcto — eso lo sabe el coordinador.</p>`);}
function detSinDesc(){const X=W.__ctx||{},L=X.sinDescL||[],a=area();
 const M=PER.slice(5);
 modalDet('Personas sin descanso semanal',
  L.length+' persona(s) con al menos siete días corridos trabajando sin ningún día libre, sumando todos sus puestos. El art. 204 de la LCT y el CCT 122/75 exigen un descanso semanal.',
  L.length?'<table class="stab"><thead><tr><th>Persona</th><th>Servicio / turno</th><th>Descansos que faltan en el mes</th><th>Propuesta</th><th></th></tr></thead><tbody>'+
   L.map(x=>{const pl=planDescanso(x),mn=cel(PER,AR,x.sid,x.t).dotacionMinima||0;
    const dias=pl.pasos.map(y=>y.d);
    const forz=pl.pasos.filter(y=>y.forzado).length;
    return `<tr><td style="text-align:left"><b>${P[x.pid].nombre}</b><br><span class="sub">Leg. ${P[x.pid].legajo??'—'} · régimen ${P[x.pid].regimen||'—'} h</span></td>
     <td style="text-align:left">${nomSub(x.sid)}<br><span class="sub">${tdef(a,x.t).nombre}</span></td>
     <td><b style="font-size:15px;color:var(--crit)">${pl.pasos.length}${pl.resuelto?'':'+'}</b><br><span class="sub">primer tramo: ${x.d1} al ${x.d2}</span></td>
     <td style="text-align:left">${pl.pasos.length
       ?pl.pasos.map(y=>`<b>${y.d}/${M}</b> <span class="sub">(${dow(y.d)}, quedarían ${y.cov-1} de ${y.min}${y.forzado?' — <span style="color:var(--crit)">bajo el mínimo</span>':''})</span>`).join('<br>')
       :'<span style="color:var(--crit)">No hay ningún día asignable en este puesto: '+(pl.motivo||'revisar a mano')+'</span>'}
      ${pl.resuelto?'':'<br><span class="sub" style="color:var(--crit)">Con estos días no alcanza: revisar la dotación del turno.</span>'}</td>
     <td style="white-space:nowrap">${dias.length?`<button class="mini pri" data-ac="asigdes" data-g="${dias.join(',')}|${x.t}|${x.i}|${x.sid}">Asignar los ${dias.length} descansos</button><br>`:''}
      <button class="mini" data-ac="goto" data-g="${x.d1}|${x.t}|${x.i}|${x.sid}">Ir al tramo</button></td></tr>`;}).join('')+
   `</tbody></table>
   <p class="note">La propuesta resuelve <b>todo el mes de una vez</b>, no sólo el primer tramo. Para cada tramo de siete días sin descanso elige el <b>último día posible</b>, porque así un mismo franco cubre la mayor cantidad de semanas siguientes; entre dos días equivalentes prefiere el domingo, que es el que pide el art. 204. Descarta los días en los que sacar a la persona dejaría el turno bajo la dotación mínima, y si no queda ninguno lo marca en rojo en vez de esconderlo.</p>
   <p class="note">Es una sugerencia. Si el turno no tiene gente para cubrirlo, el problema no es el cronograma sino la dotación, y eso se resuelve con una contratación o con un cambio de la cobertura mínima, no moviendo francos.</p>`
   :'<p class="note">Todas las personas tienen al menos un día libre cada siete.</p>');}
function detDoble(){const X=W.__ctx||{},L=X.confSv||[];
 modalDet('Doble asignación',
  L.length+' caso(s): la misma persona figura trabajando en dos lugares el mismo día.',
  L.length?'<table class="stab"><thead><tr><th>Persona</th><th>Legajo</th><th>Día</th><th>Dónde figura</th><th></th></tr></thead><tbody>'+
   L.map(x=>`<tr><td style="text-align:left"><b>${P[x.pid].nombre}</b></td><td>${P[x.pid].legajo??'—'}</td>
    <td>${x.dia}/${PER.slice(5)} <span class="sub">${dow(x.dia)}</span></td>
    <td style="text-align:left">${x.en.map(e=>`${e.a} › <b>${e.s}</b> · ${e.t}`).join('<br>')}</td>
    <td><button class="mini" data-ac="verp" data-pid="${x.pid}">Ver a la persona</button></td></tr>`).join('')+'</tbody></table>'
   :'<p class="note">Sin doble asignación en este período.</p>');}
function detCruce(tipo){const c=cur(),L=[];
 DATA.areas.forEach(x=>x.subareas.forEach(s=>codes(x).forEach(tt=>{const tn=x.turnos[tt];if(!tn.ini)return;
  cel(PER,x.id,s.id,tt).slots.forEach((sl,i)=>{for(let d=1;d<=c.dias;d++){const z=cruce(sl,d,tn);
   if(!z||z.e==='FUERA_DE_TARJA'||z.e==='SIN_MARCA_OK')continue;
   const m={una:['FALTA_SALIDA','FALTA_ENTRADA'],sin:['SIN_MARCA'],franco:['MARCO_EN_FRANCO'],noleg:['SIN_LEGAJO_EN_TARJA']}[tipo]||[];
   if(m.includes(z.e))L.push({x,s,tt,tn,i,sl,d,z});}});})));
 const tit={una:'Turnos con una sola marca',sin:'Turnos planificados sin ninguna marca',
  franco:'Marcaron estando de descanso',noleg:'Personas que no figuran en la tarja'}[tipo];
 modalDet(tit,L.length+' caso(s) en '+mesLab(PER)+(hayTarja()?' · '+TARJA[PER].origen:''),
  L.length?'<table class="stab"><thead><tr><th>Persona</th><th>Legajo</th><th>Día</th><th>Servicio</th><th>Turno</th><th>Qué dice el reloj</th><th></th></tr></thead><tbody>'+
   L.slice(0,400).map(r=>{const p=P[r.sl.personaId];
    const q={OK:'entrada '+(r.z.ent||'')+' y salida '+(r.z.sal||''),FALTA_SALIDA:'entró '+r.z.ent+', <b>sin salida</b>',
     FALTA_ENTRADA:'<b>sin entrada</b>, salió '+r.z.sal,SIN_MARCA:'<b>ninguna marca</b>',
     MARCO_EN_FRANCO:'marcó a las '+r.z.ent+' estando de descanso',SIN_LEGAJO_EN_TARJA:'el legajo no está en la tarja'}[r.z.e]||'';
    return `<tr><td style="text-align:left"><b>${p.nombre}</b></td><td>${p.legajo??'—'}</td>
     <td>${r.d}/${PER.slice(5)} <span class="sub">${dow(r.d)}</span></td>
     <td style="text-align:left">${r.x.nombre} › ${r.s.nombre}</td><td>${r.tn.nombre}</td>
     <td style="text-align:left">${q}${r.z.tarde>0?' <span style="color:var(--crit)">· '+r.z.tarde+' min tarde</span>':''}</td>
     <td><button class="mini" data-ac="verp" data-pid="${r.sl.personaId}">Ver</button></td></tr>`;}).join('')+
   '</tbody></table>'+(L.length>400?'<p class="note">Se muestran los primeros 400 de '+L.length+'.</p>':'')
   :'<p class="note">Sin casos.</p>');}
// ---------- publicacion y acuse ----------
let confirmarCierre=false, cierrePrev=null;
function keyPubS(s){return PER+'|'+AR+'|'+s;}
function enviarNovedades(){toast(FASE5);return; // [BD] fase 5
 const subs=subsVis();
 if(!confirmarCierre){
  const nv=novedadesMes();
  const pers=new Set(nv.map(x=>x.pid)).size;
  const resp=nv.filter(x=>x.resp).length;
  const sinCod=nv.filter(x=>!x.codigo||x.codigo==='A DEFINIR').length;
  cierrePrev={n:nv.length,pers,resp,sinCod,subs:subs.length};
  confirmarCierre=true;render();
  window.scrollTo({top:0,behavior:'smooth'});return;}
 confirmarCierre=false;cierrePrev=null;snap();
 subs.forEach(s=>{const k=keyPubS(s);PUB[k]=PUB[k]||{version:0,fecha:new Date().toLocaleDateString('es-AR'),acuse:{}};
  PUB[k].cerrado=true;PUB[k].cierre=new Date().toLocaleDateString('es-AR');});
 toast('Mes cerrado. El cronograma queda bloqueado y las novedades quedan disponibles para Recursos Humanos.');
 render();cierre('nov');}
function keyPub(){return PER+'|'+AR+'|'+(SB===ALL?area().subareas[0].id:SB);}
function publicar(force){toast(FASE5);return; // [BD] fase 5
 const {no}=pintarRevision();
 if(no&&!force)return modalRevision(true);
 const subs=subsVis();let v=0;
 subs.forEach(s=>{const k=keyPubS(s),ant=PUB[k];
  PUB[k]={version:(ant?ant.version:0)+1,fecha:new Date().toLocaleDateString('es-AR'),acuse:(ant?ant.acuse:{}),cerrado:ant?ant.cerrado:false};
  v=Math.max(v,PUB[k].version);});
 toast(subs.length>1?('Publicados '+subs.length+' servicios del área como versión '+v+'. Ya son visibles para el personal.')
  :('Cronograma publicado como versión '+v+'. Ya es visible para el personal.'));render();}
function acuses(){toast(FASE5);return; // [BD] fase 5
 const a=area(),subs=subsVis(),k=keyPubS(subs[0]),pb=PUB[k];
 if(!pb){toast('Primero hay que publicar el cronograma.');return;}
 const gente=[];subs.forEach(s=>codes(a).forEach(t=>cel(PER,AR,s,t).slots.forEach(sl=>{
  if(!gente.some(g=>g.pid===sl.personaId))gente.push({pid:sl.personaId,sid:s});})));
 $('#mct').textContent='Acuse de recibo';
 $('#mcs').textContent=a.nombre+' › '+(subs.length>1?'toda el área ('+subs.length+' servicios)':nomSub(subs[0]))+' · '+mesLab(PER)+' · versión '+pb.version+' publicada el '+pb.fecha;
 const rec=gente.filter(g=>pb.acuse[g.pid]).length;
 $('#mct').textContent='Acuse de recibo';
 $('#mcc').innerHTML=`<div class="pk"><div><div class="l">Notificados</div><div class="v" style="color:${rec===gente.length?'var(--good)':''}">${rec}</div><div class="l">de ${gente.length}</div></div></div>
  <table class="stab"><tbody>`+gente.map(g=>{const p=P[g.pid],f=pb.acuse[g.pid];
   return `<tr><td><b>${p.nombre}</b> <span class="sub">· ${p.legajo??'s/leg.'} · ${nomSub(g.sid)}</span></td>
    <td class="sub">${f||'pendiente'}</td>
    <td style="text-align:right"><button class="tgl ${f?'on':''}" data-ac="ack" data-pid="${g.pid}"><b></b></button></td></tr>`;}).join('')+
  `</tbody></table><p class="note">En el sistema real este registro lo genera el propio colaborador al abrir su cronograma, o el coordinador al entregarlo firmado. Acá se simula con el interruptor.</p>`;
 $('#ovc').classList.add('on');}
// ---------- PDF / impresion ----------
function abrirPDF(){const a=area(),sb=a.subareas.find(s=>s.id===(SB===ALL?a.subareas[0].id:SB));
 $('#dpc').innerHTML=`<div class="fld"><h4>Qué se exporta</h4>
  <label class="rowb" style="display:flex;gap:8px;align-items:center;padding:5px 0;cursor:pointer"><input type="radio" name="al" value="sub" checked style="width:15px;height:15px;padding:0"> Sólo <b>${a.nombre} › ${sb.nombre}</b> — 1 hoja</label>
  <label class="rowb" style="display:flex;gap:8px;align-items:center;padding:5px 0;cursor:pointer"><input type="radio" name="al" value="area" style="width:15px;height:15px;padding:0"> Toda el área <b>${a.nombre}</b> — ${a.subareas.length} hoja(s), una por subárea</label>
  <label class="rowb" style="display:flex;gap:8px;align-items:center;padding:5px 0;cursor:pointer"><input type="radio" name="al" value="todo" style="width:15px;height:15px;padding:0"> <b>Todas las áreas con cronograma cargado</b> en ${mesLab(PER)}</label></div>
 <div class="fld"><h4>Opciones</h4>
  <label style="display:flex;gap:8px;align-items:center;padding:4px 0;cursor:pointer"><input type="checkbox" id="oInt" style="width:15px;height:15px;padding:0"> Versión interna: incluye la fila de dotación mínima y las observaciones</label>
  <label style="display:flex;gap:8px;align-items:center;padding:4px 0;cursor:pointer"><input type="checkbox" id="oVac" checked style="width:15px;height:15px;padding:0"> Mostrar los puestos vacantes</label>
  <label style="display:flex;gap:8px;align-items:center;padding:4px 0;cursor:pointer"><input type="checkbox" id="oFir" checked style="width:15px;height:15px;padding:0"> Incluir pie con firma de conformidad</label></div>
 <p class="note">Se imprime en A4 horizontal. Para compartirlo con el personal conviene la versión sin dotación ni observaciones.</p>`;
 $('#ovd').classList.add('on');}
function hojaPDF(aid,sid,opt){const a=DATA.areas.find(x=>x.id===aid),s=a.subareas.find(x=>x.id===sid),c=cur(),ORD=codes(a);
 const FNm={};a.funciones.forEach(f=>FNm[f.cod]=f);
 const usados=new Set();
 let body='';
 ORD.forEach(t=>{const tg=cel(PER,aid,sid,t),tn=a.turnos[t],sh=!tn.ini;
  const n=opt.vac?tg.puestos:tg.slots.length;
  if(!n)return;
  body+=`<tr class="gr"><td class="n" colspan="${c.dias+4}">${tn.nombre}${tn.ini?' &nbsp;'+tn.ini+' a '+tn.fin:''}${tn.cruza?' (cruza medianoche)':''}${durComp(tn)!==durTurno(tn)?' &nbsp;·&nbsp; computa '+durComp(tn)+' h':''}${opt.interna&&!sh?' &nbsp;·&nbsp; dotación mínima '+(tg.dotacionMinima||0):''}</td></tr>`;
  for(let i=0;i<n;i++){const sl=tg.slots[i];
   if(!sl){body+=`<tr><td class="n" style="color:#888">Puesto ${i+1} — vacante</td>`+
     Array.from({length:c.dias},()=>'<td></td>').join('')+'<td class="s"></td><td class="s"></td><td class="s"></td></tr>';continue;}
   const p=P[sl.personaId];usados.add(sl.personaId);
   let st=0,sf=0,so=0;let cells='';
   for(let d=1;d<=c.dias;d++){const e=est(sl,d),fs=fun(sl,d);
    if(TRAB(e))st++;else if(e==='DES')sf++;else if(e!=='LIB')so++;
    const ab=NV[e]?NV[e].ab:e;
    cells+=`<td${esFeriado(d)?' style="background:#ffe9cc"':(finde(d)?' style="background:#f0f0f0"':'')}>${ab}${fs.length?'<span class="fnp">'+fs.map(x=>FNm[x]?FNm[x].ini:'').join('')+'</span>':''}</td>`;}
   body+=`<tr><td class="n" title="${p.nombre}">${p.nombre}<span class="p2"> · ${p.legajo?'leg. '+p.legajo:'s/leg.'}${sl.rol==='apoyo'?' · apoyo':''}</span></td>${cells}
     <td class="s">${st}</td><td class="s">${sf}</td><td class="s">${so||''}</td></tr>`;}
  if(opt.interna&&!sh){body+=`<tr class="cv"><td class="n" style="font-size:6.4pt">Personas en turno / mínimo ${tg.dotacionMinima||0}${tn.dow&&tn.dow.length?' · sólo '+tn.dow.map(x=>DOWL[x]).join(', '):''}</td>`;
   for(let d=1;d<=c.dias;d++){const v=tg.slots.filter(x=>TRAB(est(x,d))).length;
    body+=`<td${v<(tg.dotacionMinima||0)?' style="background:#f4c7c7;font-weight:700"':''}>${v}</td>`;}
   body+='<td class="s"></td><td class="s"></td><td class="s"></td></tr>';}});
 if(!body)return '';
 let head='<tr><th class="n">Nombre y apellido</th>';
 for(let d=1;d<=c.dias;d++)head+=`<th${finde(d)?' class="we"':''}>${d}<br>${dow(d)}</th>`;
 head+='<th class="s">Tr</th><th class="s">De</th><th class="s">Ot</th></tr>';
 const usadas=new Set();
 DATA.areas.forEach(x=>x.subareas.forEach(s=>codes(x).forEach(tt=>
  cel(PER,x.id,s.id,tt).slots.forEach(sl=>Object.values(sl.novedades).forEach(v=>usadas.add(v))))));
 const leyenda=DATA.novedades.filter(v=>v.uso==='crono'&&(usadas.has(v.cod)||v.frec))
  .map(v=>`<b>${v.ab}</b> ${v.desc}`).join(' &nbsp;·&nbsp; ');
 const lf=a.funciones.length?'<div class="pl2">Funciones adicionales (en superíndice): '+a.funciones.map(f=>`<b>${f.ini}</b> ${f.lab}`).join(' &nbsp;·&nbsp; ')+'</div>':'';
 const obs=opt.interna?'<div class="pl2" style="margin-top:4pt">Versión interna. No distribuir al personal sin revisión de la Jefatura de Recursos Humanos.</div>':'';
 const firma=opt.firma?`<div class="sg"><div>Coordinación del servicio</div><div>Coordinación General de Enfermería</div><div>Recepción del personal — aclaración y fecha</div></div>`:'';
 return `<div class="pg">
  <div class="ph"><div><div class="h1">Diagrama de Turnos y Descansos</div>
   <div class="h2">${a.nombre} &nbsp;›&nbsp; ${s.nombre} &nbsp;·&nbsp; ${mesLab(PER)}</div></div>
   <div class="h3">Hospital Privado Tres Cerritos<br>${(function(){const k=PER+'|'+aid+'|'+sid,p2=PUB[k];
     return p2?'Versión '+p2.version+' · publicada el '+p2.fecha:'Borrador · emitido el '+new Date().toLocaleDateString('es-AR');})()}<br>${usados.size} persona(s) asignada(s)</div></div>
  <table class="pr2"><thead>${head}</thead><tbody>${body}</tbody></table>
  <div class="pf"><div>Tr = turnos que trabaja &nbsp;·&nbsp; De = descansos &nbsp;·&nbsp; Ot = vacaciones, licencias y ART</div>
   <div>Los diagramas están sujetos a modificaciones acorde a las necesidades del servicio.</div></div>
  ${(function(){const f=[];for(let d=1;d<=c.dias;d++){const x=esFeriado(d);if(x)f.push(d+' — '+x);}
    return f.length?'<div class="pl2">Feriados del mes (verificar el calendario provincial de Salta): <b>'+f.join('</b> &nbsp;·&nbsp; <b>')+'</b></div>':'';})()}
  <div class="pl2">Referencias: ${leyenda}</div>${lf}${obs}${firma}</div>`;}
function generarPDF(){const al=ROOT.querySelector('input[name=al]:checked').value;
 const opt={interna:$('#oInt').checked,vac:$('#oVac').checked,firma:$('#oFir').checked};
 let html='',n=0;
 if(al==='sub'){const s0=SB===ALL?area().subareas[0].id:SB;html=hojaPDF(AR,s0,opt);n=html?1:0;}
 else if(al==='area'){area().subareas.forEach(s=>{const x=hojaPDF(AR,s.id,opt);if(x){html+=x;n++;}});}
 else{DATA.areas.forEach(a=>a.subareas.forEach(s=>{const x=hojaPDF(a.id,s.id,opt);if(x){html+=x;n++;}}));}
 if(!n){toast('No hay nada para imprimir con esa selección.');return;}
 $('#ovd').classList.remove('on');
 const portal=document.createElement('div');
 portal.className='hp3c-print-portal';
 portal.innerHTML='<div id="print">'+html+'</div>';
 document.body.appendChild(portal);
 document.documentElement.classList.add('hp3c-printing');
 const limpiar=()=>{document.documentElement.classList.remove('hp3c-printing');
  portal.remove();window.removeEventListener('afterprint',limpiar);};
 window.addEventListener('afterprint',limpiar);
 PORTALES.push(limpiar);
 toast(n+' hoja(s) preparada(s). Elegí "Guardar como PDF", A4 horizontal.');
 setTimeout(()=>window.print(),320);}
// ---------- eventos ----------
function onDocClick(e){
 if(e.target.closest('#pop'))return;
 const b=e.target.closest('[data-ac]'),pop=$('#pop');
 if(!b){pop.style.display='none';return;}
 const ac=b.dataset.ac,t=b.dataset.t,i=b.dataset.i!==undefined?+b.dataset.i:null,sid=sbDe(b);
 if(ac!=='nov')pop.style.display='none';
 if(ac==='cft'){CFTAB=b.dataset.k;CONF=null;return pintarCfg();}
 // [BD] Configuración: solo se edita el comportamiento de cada novedad en la grilla, los feriados
 // (carácter y verificado) y los períodos. Áreas, servicios, turnos y funciones se editan en Parametrización.
 if(ac==='cfg'){const x=DATA.novedades[+b.dataset.i],f=b.dataset.f;
  const campo={trab:'cuenta_trabajado',desc_:'cuenta_descanso',prorr:'descuenta_regimen',gen:'genera_novedad',resp:'requiere_respaldo',frec:'frecuente'}[f];
  if(!campo)return;
  const nuevo=x[f]?0:1;
  API.patch('/conceptos/'+x.idc,{campo,valor:String(nuevo)})
   .then(()=>{x[f]=nuevo;reNV();pintarCat();render();})
   .catch(e=>toast(e.message));
  return;}
 if(ac==='selA'){MA=b.dataset.a;CONF=null;return pintarAreas();}
 if(ac==='feg'){const x=DATA.feriados[+b.dataset.i],nuevo=x.verif?0:1;
  API.patch('/feriados/'+x.id,{campo:'verificado',valor:nuevo?'0':'1'})
   .then(()=>{x.verif=nuevo;pintarFer();})
   .catch(e=>toast(e.message));
  return;}
 if(ac==='pev'){const k=b.dataset.k,m=DATA.periodos[k],vis=m.vis===0?1:0;
  if(!vis&&visP().length<=1){toast('Tiene que quedar al menos un período visible.');return;}
  API.patch('/periodos/'+k+'/visible',{visible:!!vis})
   .then(()=>{m.vis=vis;
    if(!vis&&k===PER){const V=visP();if(V.length){pintarPer();return irA(V[0]);}}
    pintarPer();render();})
   .catch(e=>toast(e.message));
  return;}
 if(ac==='pedel'){const k=b.dataset.k;
  if(asigPer(k)||estadoPer(k).pub){toast('Ese período tiene datos: no se puede eliminar.');return;}
  if(DATA.ordenPeriodos.length<=1){toast('Tiene que quedar al menos un período.');return;}
  API.del('/periodos/'+k)
   .then(async()=>{CD.cargarPeriodos(DATA,await API.get('/periodos'));DATA.__cargados.delete(k);
    toast('Período '+mesLab(k)+' eliminado.');
    if(PER===k){const V=visP();pintarPer();return irA(V[0]||DATA.ordenPeriodos[0]);}
    pintarPer();render();})
   .catch(e=>toast(e.message));
  return;}
 if(ac==='peadd'){const k=$('#npAnio').value+'-'+$('#npMes').value;
  return abrirPeriodo(k,$('#npCop').checked,true);}
 if(ac==='peadd12'){const y=+$('#npAnio').value;
  API.post('/periodos/anio',{anio:y})
   .then(async r=>{CD.cargarPeriodos(DATA,await API.get('/periodos'));
    toast(r&&r.abiertos?('Se abrieron '+r.abiertos+' período(s) de '+y+'.'):('Los 12 meses de '+y+' ya estaban abiertos.'));
    pintarPer();render();})
   .catch(e=>toast(e.message));
  return;}
 if(ac==='upS')return moverSub(b.dataset.a,b.dataset.s,-1);
 if(ac==='dnS')return moverSub(b.dataset.a,b.dataset.s,1);
 if(ac==='cfask'){CONF=b.dataset.k;return pintarAreas();}
 if(ac==='cfno'){CONF=null;return pintarAreas();}
 if(ac==='cfsi'){const [k,aid,x]=b.dataset.k.split('|');
  if(k==='A')return borrarArea(aid); if(k==='S')return borrarSub(aid,x);
  if(k==='T')return borrarTurno(aid,x); if(k==='F')return borrarFun(aid,x);}
 if(ac==='cp0')return copiarMes(false); if(ac==='cp1')return copiarMes(true);
 if(ac==='p-')return puestos(t,-1,sid); if(ac==='p+')return puestos(t,1,sid);
 if(ac==='d-')return dotacion(t,-1,sid); if(ac==='d+')return dotacion(t,1,sid);
 if(ac==='up')return mover(t,i,-1,sid); if(ac==='dn')return mover(t,i,1,sid);
 if(ac==='rol')return rolT(t,i,sid);
 if(ac==='add')return abrirPicker(t,i,'add',sid);
 if(ac==='chg')return abrirPicker(t,i,'chg',sid);
 if(ac==='del')return quitar(t,i,sid);
 if(ac==='clr')return limpiar(t,i,sid);
 if(ac==='vp'||ac==='verp')return vistaPersona(b.dataset.pid);
 if(ac==='tgl'){TILES=!TILES;return render();}
 if(ac==='tgh'){BARRA=!BARRA;return render();}
 if(ac==='rev')return modalRevision(false);
 if(ac==='hlclr'){HL.clear();return render();}
 if(ac==='pubno'){$('#ovt').classList.remove('on');return;}
 if(ac==='pubsi'){$('#ovt').classList.remove('on');return publicar(true);}
 if(ac==='czno'){confirmarCierre=false;cierrePrev=null;return render();}
 if(ac==='czsi')return enviarNovedades();
 if(ac==='czver')return cierre('nov');
 if(ac==='hl'){const k=b.dataset.k;
  if(k==='dot')return detDotacion();
  if(k==='sindesc')return detSinDesc();
  if(k==='doble')return detDoble();
  HLtoggle(k);return render();}
 if(ac==='goto'||ac==='pnl'||ac==='asigdes'){
  const raw=b.dataset.g||b.dataset.p||'';
  if(ac==='asigdes'){const[ds,tt,ii,ss]=raw.split('|');snap(tt,ss);
   const sl=cel(PER,AR,ss,tt).slots[+ii],dd=ds.split(',');
   dd.forEach(d=>{sl.novedades[String(d)]='DES';delete sl.funciones[String(d)];});
   guardarDias(sl,dd.map(Number),'DESCANSO'); // [BD]
   toast(dd.length>1?('Se asignaron '+dd.length+' descansos: días '+dd.join(', ')+'. Ctrl+Z para deshacer.')
    :('Descanso asignado el '+dd[0]+'. Ctrl+Z para deshacer.'));
   $('#ovt').classList.remove('on');return render();}
  if(raw.startsWith('hl|')){const k=raw.split('|')[1];$('#ovt').classList.remove('on');
   HL.add(k);render();window.scrollTo({top:0,behavior:'smooth'});return;}
  if(raw.startsWith('mod|')){const k=raw.split('|')[1];
   if(k==='dot')return detDotacion(); if(k==='doble')return detDoble();
   if(k==='sindesc')return detSinDesc(); return;}
  if(raw.startsWith('det|'))return detCruce(raw.split('|')[1]);
  if(raw.startsWith('per|'))return vistaPersona(raw.split('|')[1]);
  const p2=raw.startsWith('dia|')?raw.slice(4):raw;
  const[d,tt,ii,ss]=p2.split('|');
  if(!d)return;
  $('#ovt').classList.remove('on');
  return irA_dia(+d,tt,ii===''?undefined:+ii,ss||null);}
 if(ac==='brush')return popBrush(b);
 if(ac==='cic')return abrirCiclo(t,i,sid);
 if(ac==='pub')return publicar();
 if(ac==='ack0')return acuses();
 if(ac==='ack'){const k=keyPubS(subsVis()[0]),pb=PUB[k];const pid=b.dataset.pid;
  if(pb.acuse[pid])delete pb.acuse[pid];else pb.acuse[pid]=new Date().toLocaleDateString('es-AR');
  acuses();render();return;}
 if(ac==='eqs'){const k=b.dataset.k;EQO=(EQO.k===k)?{k,dir:-EQO.dir}:{k,dir:k==='nombre'?1:-1};return equidad();}
 if(ac==='cz')return cierre(b.dataset.k);
 if(ac==='d<')return tableroDia(DIA-1);
 if(ac==='d>')return tableroDia(DIA+1);
 if(ac==='nov')return popNov(b);}
// pintar arrastrando
$('#t').addEventListener('mousedown',e=>{const c=e.target.closest('[data-ac="nov"]');if(!c)return;
 DRAG={t:c.dataset.t,i:+c.dataset.i,d0:+c.dataset.d,s:c.dataset.s,movido:false,dias:new Set()};});
$('#t').addEventListener('mouseover',e=>{if(!DRAG)return;
 if(!e.buttons){finDrag();return;}
 const c=e.target.closest('[data-ac="nov"]');if(!c)return;
 if(c.dataset.t!==DRAG.t||+c.dataset.i!==DRAG.i||c.dataset.s!==DRAG.s)return;
 const sl=cel(PER,AR,DRAG.s||SB,DRAG.t).slots[DRAG.i];
 if(!DRAG.movido){snap(DRAG.t,DRAG.s||SB);DRAG.movido=true;DRAG.sl=sl;$('#pop').style.display='none';aplicarBrush(sl,DRAG.d0);DRAG.dias.add(DRAG.d0);}
 aplicarBrush(sl,+c.dataset.d);DRAG.dias.add(+c.dataset.d);
 render();});
function finDrag(){if(DRAG&&DRAG.movido){toast('Días pintados con "'+NV[BRUSH.p].desc+
 (BRUSH.f.length?' + '+BRUSH.f.length+' función(es)':'')+'". Ctrl+Z para deshacer.');
 guardarDias(DRAG.sl,[...DRAG.dias].sort((x,y)=>x-y),'PINCEL');} // [BD]
 DRAG=null;}
ON.push(['mouseup',finDrag,true,window],['pointerup',finDrag,true,window],['blur',finDrag,false,window]);
// [BD] en Configuración solo quedan editables la familia y el uso de cada novedad y el carácter de los feriados
function onDocChange(e){const b=e.target.closest('[data-ac]');if(!b)return;
 const ac=b.dataset.ac;
 if(ac==='cfs'){const x=DATA.novedades[+b.dataset.i],f=b.dataset.f,v=b.value;
  const campo={fam:'familia',uso:'uso'}[f];if(!campo)return;
  API.patch('/conceptos/'+x.idc,{campo,valor:v})
   .then(()=>{x[f]=v;if(f==='uso'&&v!=='crono')x.frec=0;reNV();pintarCat();render();})
   .catch(er=>{toast(er.message);pintarCat();});
  return;}
 if(ac==='fes'){const x=DATA.feriados[+b.dataset.i],v=b.value;
  if(b.dataset.f!=='clase')return;
  API.patch('/feriados/'+x.id,{campo:'caracter',valor:v})
   .then(()=>{x.clase=v;reFER();pintarFer();render();})
   .catch(er=>{toast(er.message);pintarFer();});
  return;}}
$('#mdl').addEventListener('click',e=>{const r=e.target.closest('.pr');if(!r)return;
 if(r.dataset.dup){toast('Esa persona ya ocupa otro puesto de este mismo turno.');return;}asignar(r.dataset.id);});
$('#mdq').addEventListener('input',pintarPicker);$('#mda').addEventListener('change',pintarPicker);
$('#mdd').addEventListener('change',pintarPicker);
$('#mdx').onclick=()=>{$('#ov').classList.remove('on');MD=null;};
$('#ov').addEventListener('click',e=>{if(e.target.id==='ov')$('#mdx').click();});
if($('#ga'))$('#ga').onclick=()=>{CONF=null;pintarCfg();$('#ova').classList.add('on');}; // [BD] solo administradores
$('#un').onclick=deshacer;
$('#pub2').onclick=()=>publicar(false);
$('#bell').onclick=()=>modalRevision(false);
$('#bq').addEventListener('input',e=>{BQ=e.target.value;render();
 const el=$('#bq');el.focus();el.setSelectionRange(el.value.length,el.value.length);});
$('#bqx').onclick=()=>{BQ='';render();$('#bq').focus();};
$('#ack2').onclick=acuses;
$('#env').onclick=enviarNovedades;
$('#xt').onclick=()=>{VERCRUCE=!VERCRUCE;render();
 toast(VERCRUCE?'Cruce activado: la barra inferior de cada celda muestra qué dice el reloj.':'Cruce desactivado.');};
$('#td').onclick=()=>tableroDia(DIA);
$('#eq').onclick=equidad;
$('#cz').onclick=()=>cierre();
$('#mzx').onclick=()=>$('#ovz').classList.remove('on');
$('#ovz').addEventListener('click',e=>{if(e.target.id==='ovz')$('#mzx').click();});
$('#mzd').onclick=()=>{if(!W.__csv)return;
 const q=v=>{v=String(v??'');return /[;"\n]/.test(v)?'"'+v.replace(/"/g,'""')+'"':v;};
 dl('cierre_'+PER+'_'+CZ+'.csv','\ufeff'+W.__csv.map(r=>r.map(q).join(';')).join('\n'),'text/csv;charset=utf-8');};
$('#mtx').onclick=()=>$('#ovt').classList.remove('on');
$('#ovt').addEventListener('click',e=>{if(e.target.id==='ovt')$('#mtx').click();});
$('#mex').onclick=()=>$('#ove').classList.remove('on');
$('#ove').addEventListener('click',e=>{if(e.target.id==='ove')$('#mex').click();});
$('#mcx').onclick=()=>$('#ovc').classList.remove('on');
$('#ovc').addEventListener('click',e=>{if(e.target.id==='ovc')$('#mcx').click();});
$('#mvc2').onclick=()=>{$('#ovv').classList.remove('on');CICLO=null;};
$('#mvg').onclick=aplicarCiclo;
$('#ovv').addEventListener('click',e=>{if(e.target.id==='ovv')$('#mvc2').click();});
$('#ep').onclick=abrirPDF;
$('#dpx').onclick=()=>$('#ovd').classList.remove('on');
$('#dpg').onclick=generarPDF;
$('#ovd').addEventListener('click',e=>{if(e.target.id==='ovd')$('#dpx').click();});
$('#mpx').onclick=()=>$('#ovp').classList.remove('on');
$('#ovp').addEventListener('click',e=>{if(e.target.id==='ovp')$('#mpx').click();});
$('#max').onclick=()=>$('#ova').classList.remove('on');
$('#ova').addEventListener('click',e=>{if(e.target.id==='ova')$('#max').click();});
function onDocKey(e){
 if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='z'){e.preventDefault();return deshacer();}
 if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='p'){e.preventDefault();return abrirPDF();}
 if(e.key==='Escape'){$('#mdx').click();$('#max').click();$('#mpx').click();$('#dpx').click();$('#mtx').click();$('#mex').click();$('#mcx').click();$('#mvc2').click();$('#mzx').click();$('#pop').style.display='none';}
 if(e.key==='ArrowLeft'&&e.altKey)$('#pv').click();if(e.key==='ArrowRight'&&e.altKey)$('#nx').click();}
$('#pe').onchange=e=>irA(e.target.value);
$('#pv').onclick=()=>irA(visP()[idxVis()-1]);
$('#nx').onclick=()=>irA(visP()[idxVis()+1]);
$('#cp').onclick=()=>copiarMes(true);
$('#ar').onchange=e=>{AR=e.target.value;SB=area().subareas[0].id;HL.clear();render();window.scrollTo(0,0);};
$('#sb').onchange=e=>{SB=e.target.value;HL.clear();render();window.scrollTo(0,0);};
$('#th').onclick=()=>{const d=ROOT.dataset.theme==='dark';
 ROOT.dataset.theme=d?'light':'dark';
 $('#th').textContent=d?'◐':'◑';
 $('#th').title=d?'Modo oscuro':'Modo claro';};
function dl(n,txt,ty){const b=new Blob([txt],{type:ty});const x=document.createElement('a');
 x.href=URL.createObjectURL(b);x.download=n;x.click();}
// [BD] se quitó la exportación a JSON del prototipo
$('#ec').onclick=()=>{const c=cur();
 let x='periodo;area;subarea;turno;desde;hasta;cruza_medianoche;puesto;rol;legajo;persona;area_maestro;categoria;regimen;fecha;presencia;funciones\n';
 DATA.areas.forEach(a=>a.subareas.forEach(s=>codes(a).forEach(t=>{const tn=a.turnos[t];
  cel(PER,a.id,s.id,t).slots.forEach((sl,i)=>{const p=P[sl.personaId];
   for(let d=1;d<=c.dias;d++)x+=[PER,a.nombre,s.nombre,tn.nombre,tn.ini,tn.fin,tn.cruza?'si':'no',i+1,sl.rol,
    p.legajo??'',p.nombre,p.area,p.categoria,p.regimen,PER+'-'+String(d).padStart(2,'0'),est(sl,d),fun(sl,d).join('|')].join(';')+'\n';});})));
 dl('cronograma_'+PER+'_todas_las_areas.csv','﻿'+x,'text/csv;charset=utf-8');};
render();

ON.push(['click',onDocClick,false,document],['change',onDocChange,false,document],['keydown',onDocKey,false,document]);
ON.forEach(([ev,fn,cap,tgt])=>tgt.addEventListener(ev,fn,cap));
render();
return {destroy(){
  ON.forEach(([ev,fn,cap,tgt])=>tgt.removeEventListener(ev,fn,cap));
  PORTALES.forEach(f=>{try{f();}catch(e){}});
  ROOT.innerHTML='';
}};

}

// ---------------------------------------------------------------------
// Arranque
// ---------------------------------------------------------------------
async function iniciar() {
  const ROOT = document.getElementById('cronoRoot');
  if (!ROOT) return;
  ROOT.dataset.theme = document.body.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  const tabla = ROOT.querySelector('#t');
  if (tabla) tabla.innerHTML = '<tbody><tr><td class="cargando">Cargando el cronograma…</td></tr></tbody>';

  let raw, DATA;
  try {
    raw = await CronogramaApi.get('/datos');
    DATA = CronogramaDatos.construir(raw);
  } catch (e) {
    if (tabla) tabla.innerHTML = '<tbody><tr><td class="cargando">No se pudo cargar el cronograma: ' + e.message + '</td></tr></tbody>';
    return;
  }
  DATA.__cargados = new Set();

  if (!DATA.areas.some(a => DATA.__areasEditables.includes(a.id))) {
    tabla.innerHTML = '<tbody><tr><td class="cargando">Tu usuario no tiene un área asignada. Pedile a un administrador que la configure en Administrar usuarios.</td></tr></tbody>';
    return;
  }
  if (!DATA.ordenPeriodos.length) {
    if (CFG.esAdmin) {
      const hoy = new Date(), k = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0');
      try {
        await CronogramaApi.post('/periodos', { periodo: k, copiar: false });
        CronogramaDatos.cargarPeriodos(DATA, await CronogramaApi.get('/periodos'));
      } catch (e) { /* se informa abajo */ }
    }
    if (!DATA.ordenPeriodos.length) {
      tabla.innerHTML = '<tbody><tr><td class="cargando">Todavía no hay períodos abiertos. Un administrador los abre desde Configuración › Períodos.</td></tr></tbody>';
      return;
    }
  }

  // período inicial: el mes en curso si está visible; si no, el visible más cercano anterior
  const hoy = new Date(), actual = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0');
  const vis = DATA.ordenPeriodos.filter(k => DATA.periodos[k].vis !== 0);
  const lista = vis.length ? vis : DATA.ordenPeriodos;
  DATA.__per = lista.includes(actual) ? actual : (lista.filter(k => k <= actual).pop() || lista[0]);

  try {
    CronogramaDatos.cargarGrilla(DATA, DATA.__per, await CronogramaApi.get('/grilla/' + DATA.__per));
  } catch (e) {
    tabla.innerHTML = '<tbody><tr><td class="cargando">No se pudo cargar el cronograma: ' + e.message + '</td></tr></tbody>';
    return;
  }
  createCronogramas(ROOT, DATA, {});
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
else iniciar();

})();
