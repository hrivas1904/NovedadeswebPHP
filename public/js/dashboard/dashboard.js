/* ==========================================================================
   Dashboard RRHH
   Una llamada por recarga (DASHBOARD_URLS.datos, inyectado en el Blade):
   KPIs + período anterior, destacados, gráficos y áreas del filtro.
   ========================================================================== */

let graficos = {};
let tablaTipo = null;
let tablaArea = null;
let peticion = null;
let fpDesde = null;
let fpHasta = null;

const MESES = [
    "Enero",
    "Febrero",
    "Marzo",
    "Abril",
    "Mayo",
    "Junio",
    "Julio",
    "Agosto",
    "Septiembre",
    "Octubre",
    "Noviembre",
    "Diciembre",
];
const MESES_CORTOS = [
    "Ene",
    "Feb",
    "Mar",
    "Abr",
    "May",
    "Jun",
    "Jul",
    "Ago",
    "Sep",
    "Oct",
    "Nov",
    "Dic",
];

const COLOR_PRINCIPAL = leerVariableCss("--color-default", "#00558C");
const COLOR_SECUNDARIO = leerVariableCss("--color-second", "#0089C7");
const COLOR_VERDE = leerVariableCss("--color-accent-green", "#1DAC8A");
const COLOR_TEXTO_SUAVE = leerVariableCss("--text-muted", "#64748b");
const COLOR_GRILLA = leerVariableCss("--border-color", "#e2e8f0");
const COLOR_OTROS = "#94a3b8";

// Estilo general de Chart.js
Chart.defaults.font.family = "Roboto, system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = COLOR_TEXTO_SUAVE;
Chart.defaults.plugins.tooltip.backgroundColor = "rgba(15, 23, 42, .92)";
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.displayColors = false;

// datalabels: registrado una vez y apagado por defecto; cada gráfico lo prende si lo necesita
if (window.ChartDataLabels) {
    Chart.register(ChartDataLabels);
    Chart.defaults.set("plugins.datalabels", { display: false });
}

/* ------------------------------ utilidades ------------------------------ */

// Se lee del body: ahí define paletaColores.css las variables del modo oscuro
function leerVariableCss(nombre, porDefecto) {
    const valor = getComputedStyle(document.body || document.documentElement)
        .getPropertyValue(nombre)
        .trim();
    return valor || porDefecto;
}

function esVacio(valor) {
    return (
        valor === null ||
        valor === undefined ||
        valor === "" ||
        isNaN(Number(valor))
    );
}

function formatearPesos(valor) {
    if (esVacio(valor)) return "—";
    return new Intl.NumberFormat("es-AR", {
        style: "currency",
        currency: "ARS",
        maximumFractionDigits: 0,
    }).format(Number(valor));
}

// Para ejes: $ 4,5 M / $ 500 k
function formatearPesosCorto(valor) {
    const n = Number(valor);
    if (Math.abs(n) >= 1000000)
        return (
            "$ " +
            (n / 1000000).toLocaleString("es-AR", {
                maximumFractionDigits: 1,
            }) +
            " M"
        );
    if (Math.abs(n) >= 1000)
        return (
            "$ " +
            (n / 1000).toLocaleString("es-AR", { maximumFractionDigits: 0 }) +
            " k"
        );
    return "$ " + n.toLocaleString("es-AR");
}

function formatearEntero(valor) {
    if (esVacio(valor)) return "—";
    return Number(valor).toLocaleString("es-AR", { maximumFractionDigits: 0 });
}

function formatearPorcentaje(valor) {
    if (esVacio(valor)) return "—";
    return (
        Number(valor).toLocaleString("es-AR", { maximumFractionDigits: 2 }) +
        " %"
    );
}

function formatearPct1(valor) {
    return (
        Number(valor).toLocaleString("es-AR", {
            minimumFractionDigits: 1,
            maximumFractionDigits: 1,
        }) + " %"
    );
}

// "ARIAS HECTOR EDUARDO" → "Arias Hector Eduardo"
function nombrePropio(texto) {
    return String(texto ?? "")
        .toLowerCase()
        .replace(/(^|[\s'-])\S/g, function (letra) {
            return letra.toUpperCase();
        });
}

function nombreMes(fila) {
    return MESES[Number(fila.mes_num) - 1] + " " + fila.anio;
}

function nombreMesCorto(fila) {
    return (
        MESES_CORTOS[Number(fila.mes_num) - 1] +
        " " +
        String(fila.anio).slice(-2)
    );
}

// Fecha local en Y-m-d (no usar toISOString: pasa a UTC y después de las 21 hs cambia el día)
function fechaISO(fecha) {
    return (
        fecha.getFullYear() +
        "-" +
        String(fecha.getMonth() + 1).padStart(2, "0") +
        "-" +
        String(fecha.getDate()).padStart(2, "0")
    );
}

function fechaCorta(iso) {
    if (!iso) return "";
    const partes = iso.split("-");
    return partes[2] + "/" + partes[1] + "/" + partes[0];
}

/* -------------------------------- filtros ------------------------------- */

function obtenerFiltros() {
    return {
        desde: $("#filtroDesde").val() || null,
        hasta: $("#filtroHasta").val() || null,
        id_area: $("#filtroArea").val() || null,
    };
}

// Se llena una sola vez, con la primera respuesta
function cargarAreas(areas) {
    const $select = $("#filtroArea");
    if ($select.data("cargado") || !areas || !areas.length) return;

    areas.forEach(function (a) {
        $select.append($("<option>").val(a.id_area).text(a.nombre));
    });
    $select.data("cargado", true);
}

function rangoPreset(preset) {
    const hoy = new Date();
    const anio = hoy.getFullYear();
    const mes = hoy.getMonth();

    switch (preset) {
        case "mes":
            return {
                desde: fechaISO(new Date(anio, mes, 1)),
                hasta: fechaISO(hoy),
            };
        case "mesAnterior":
            return {
                desde: fechaISO(new Date(anio, mes - 1, 1)),
                hasta: fechaISO(new Date(anio, mes, 0)),
            };
        case "trimestre":
            return {
                desde: fechaISO(new Date(anio, mes - 2, 1)),
                hasta: fechaISO(hoy),
            };
        case "anio":
            return {
                desde: fechaISO(new Date(anio, 0, 1)),
                hasta: fechaISO(hoy),
            };
        default:
            return { desde: null, hasta: null };
    }
}

function marcarPreset(preset) {
    $("#grupoPresets .btn-preset").removeClass("active");
    if (preset) {
        $('#grupoPresets [data-preset="' + preset + '"]').addClass("active");
    }
}

function aplicarPreset(preset) {
    const rango = rangoPreset(preset);

    // false = no dispara onChange (evita recargas dobles)
    if (rango.desde) fpDesde.setDate(rango.desde, false);
    else fpDesde.clear(false);

    if (rango.hasta) fpHasta.setDate(rango.hasta, false);
    else fpHasta.clear(false);

    marcarPreset(preset);
    recargarDashboard();
}

function alCambiarFechaManual() {
    marcarPreset(null);

    const filtros = obtenerFiltros();

    // Con una sola fecha cargada se espera a la otra
    if ((filtros.desde && !filtros.hasta) || (!filtros.desde && filtros.hasta))
        return;

    if (filtros.desde && filtros.hasta && filtros.desde > filtros.hasta) {
        Swal.fire({
            icon: "warning",
            title: "Rango inválido",
            text: "La fecha Desde no puede ser posterior a la fecha Hasta.",
        });
        return;
    }

    recargarDashboard();
}

/* ------------------------------- recarga -------------------------------- */

function recargarDashboard() {
    if (peticion) peticion.abort();

    $(".dashboard-container").addClass("is-cargando");

    peticion = $.ajax({
        url: DASHBOARD_URLS.datos,
        type: "GET",
        dataType: "json",
        data: obtenerFiltros(),
        success: function (r) {
            cargarAreas(r.areas);
            pintarResumen(r);
            pintarGraficos(r.graficos);
        },
        error: function (xhr, estado) {
            if (estado === "abort") return;
            console.error("Error dashboard:", xhr.responseText);
            pintarResumen(null);
            pintarGraficos(null);
            Swal.fire({
                icon: "error",
                title: "No se pudo cargar el dashboard",
                text:
                    (xhr.responseJSON && xhr.responseJSON.message) ||
                    "Intentá de nuevo en unos minutos.",
            });
        },
        complete: function (xhr, estado) {
            if (estado === "abort") return;
            $(".dashboard-container").removeClass("is-cargando");
        },
    });
}

/* -------------------------------- KPIs ---------------------------------- */

/**
 * sentido: "bajar" = que baje es bueno (verde al bajar, rojo al subir)
 *          "neutro" = solo informa la variación, sin color de juicio
 */
function pintarKpi(selValor, selDelta, dato, sentido, formato) {
    const actual = dato ? dato.actual : null;
    $(selValor).text(formato(actual));

    const $delta = $(selDelta)
        .removeClass(
            "kpi-delta--bueno kpi-delta--malo kpi-delta--neutro kpi-delta--sin",
        )
        .empty();

    if (!dato || esVacio(actual) || esVacio(dato.anterior)) return;

    const act = Number(actual);
    const ant = Number(dato.anterior);

    // Sin base para comparar
    if (ant === 0) {
        $delta
            .addClass("kpi-delta--sin")
            .text(act === 0 ? "Sin cambios" : "Sin datos del período anterior");
        return;
    }

    const direccion = Math.sign(act - ant);
    if (direccion === 0) {
        $delta
            .addClass("kpi-delta--neutro")
            .text("= igual que el período anterior");
        return;
    }

    // Variaciones enormes se leen mejor como "veces"
    const ratio = act / ant;
    const flecha = direccion > 0 ? "▲" : "▼";
    const texto =
        ratio >= 4
            ? flecha +
              " ×" +
              ratio.toLocaleString("es-AR", { maximumFractionDigits: 1 })
            : flecha +
              " " +
              Math.abs((ratio - 1) * 100).toLocaleString("es-AR", {
                  maximumFractionDigits: 1,
              }) +
              " %";

    let clase = "kpi-delta--neutro";
    if (sentido === "bajar") {
        clase = direccion < 0 ? "kpi-delta--bueno" : "kpi-delta--malo";
    }

    $delta
        .addClass(clase)
        .append($("<span>").text(texto))
        .append($('<span class="kpi-delta-ref">').text("vs " + formato(ant)));
}

function pintarDestacado(selNombre, selCantidad, fila, campoNombre) {
    if (!fila || !fila[campoNombre]) {
        $(selNombre).text("—").attr("title", "");
        $(selCantidad).text("Sin datos");
        return;
    }
    const cantidad = Number(fila.cantidad);
    $(selNombre).text(fila[campoNombre]).attr("title", fila[campoNombre]);
    $(selCantidad).text(
        formatearEntero(cantidad) +
            (cantidad === 1 ? " registro" : " registros"),
    );
}

function pintarResumen(r) {
    const k = r ? r.kpis : {};
    const d = r ? r.destacados : {};

    $("#kpiEmpleadosHistoricos").text(formatearEntero(k.historico));
    $("#kpiNovedadesMes").text(formatearEntero(k.novedadesMesActual));

    pintarKpi(
        "#kpiEmpleadosActivos",
        "#deltaActivos",
        k.activos,
        "neutro",
        formatearEntero,
    );
    pintarKpi("#kpiAltas", "#deltaAltas", k.altas, "neutro", formatearEntero);
    pintarKpi(
        "#kpiEmpleadosBaja",
        "#deltaBajas",
        k.bajas,
        "bajar",
        formatearEntero,
    );
    pintarKpi(
        "#kpiTasaRotacional",
        "#deltaRotacion",
        k.rotacion,
        "bajar",
        formatearPorcentaje,
    );
    pintarKpi(
        "#kpiTotalNovedades",
        "#deltaNovedades",
        k.novedades,
        "neutro",
        formatearEntero,
    );
    pintarKpi(
        "#kpiTotalSolicitudes",
        "#deltaSolicitudes",
        k.adelantosCantidad,
        "neutro",
        formatearEntero,
    );
    pintarKpi(
        "#kpiMontoAdelantos",
        "#deltaMonto",
        k.adelantosMonto,
        "neutro",
        formatearPesos,
    );

    pintarDestacado(
        "#kpiNovedadMasFrecuente",
        "#kpiNovedadMasFrecuenteCantidad",
        d.novedadMasFrecuente,
        "novedad",
    );
    pintarDestacado(
        "#kpiNovedadMenosFrecuente",
        "#kpiNovedadMenosFrecuenteCantidad",
        d.novedadMenosFrecuente,
        "novedad",
    );
    pintarDestacado(
        "#kpiAreaMasNovedades",
        "#kpiAreaMasNovedadesDetalle",
        d.areaMasNovedades,
        "area",
    );
    pintarDestacado(
        "#kpiAreaMenosNovedades",
        "#kpiAreaMenosNovedadesDetalle",
        d.areaMenosNovedades,
        "area",
    );

    // Subtítulo: período + comparación
    let texto = "Todo el historial · sin comparación";
    if (r && r.periodo && r.periodo.desde && r.periodo.hasta) {
        texto =
            "Período " +
            fechaCorta(r.periodo.desde) +
            " – " +
            fechaCorta(r.periodo.hasta);
        if (r.anterior) {
            texto +=
                " · comparado con " +
                fechaCorta(r.anterior.desde) +
                " – " +
                fechaCorta(r.anterior.hasta);
        }
    } else if (r && r.periodo && (r.periodo.desde || r.periodo.hasta)) {
        texto = "Completá Desde y Hasta para comparar con el período anterior";
    }
    $("#lblComparacion").text(texto);
}

/* ------------------------------- gráficos ------------------------------- */

function destruirGrafico(clave) {
    if (graficos[clave]) {
        graficos[clave].destroy();
        graficos[clave] = null;
    }
}

function dibujarGrafico(clave, canvasId, config) {
    destruirGrafico(clave);
    graficos[clave] = new Chart(document.getElementById(canvasId), config);
}

function marcarVacio(canvasId, vacio) {
    $("#" + canvasId)
        .closest(".chart-wrap")
        .toggleClass("is-vacio", vacio);
}

function ordenarDesc(filas) {
    return (filas || []).slice().sort(function (a, b) {
        return Number(b.cantidad) - Number(a.cantidad);
    });
}

// Deja los primeros N y agrupa el resto en "Otros"
function topConOtros(filas, campo, limite) {
    if (filas.length <= limite) return filas;
    const resto = filas.slice(limite - 1).reduce(function (a, f) {
        return a + Number(f.cantidad);
    }, 0);
    const salida = filas.slice(0, limite - 1);
    const otros = { cantidad: resto, _otros: true };
    otros[campo] = "Otros (" + (filas.length - limite + 1) + ")";
    salida.push(otros);
    return salida;
}

/**
 * Barras horizontales.
 * opciones: { conPorcentaje, colores (array por barra) }
 */
function dibujarBarrasH(clave, canvasId, etiquetas, valores, opciones) {
    opciones = opciones || {};

    if (!etiquetas.length) {
        destruirGrafico(clave);
        marcarVacio(canvasId, true);
        return;
    }
    marcarVacio(canvasId, false);

    const total = valores.reduce(function (a, b) {
        return a + b;
    }, 0);
    const pct = function (v) {
        return total ? formatearPct1((v / total) * 100) : "0 %";
    };

    dibujarGrafico(clave, canvasId, {
        type: "bar",
        data: {
            labels: etiquetas,
            datasets: [
                {
                    data: valores,
                    backgroundColor: opciones.colores || COLOR_PRINCIPAL,
                    hoverBackgroundColor: COLOR_SECUNDARIO,
                    borderRadius: 6,
                    borderSkipped: false,
                    barPercentage: 0.75,
                    categoryPercentage: 0.85,
                    maxBarThickness: 20,
                },
            ],
        },
        options: {
            indexAxis: "y",
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { right: opciones.conPorcentaje ? 78 : 36 } },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: COLOR_GRILLA, drawTicks: false },
                    border: { display: false },
                    ticks: { precision: 0, padding: 6 },
                },
                y: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: {
                        color: leerVariableCss("--text-main", "#1e293b"),
                        callback: function (valor) {
                            const texto = this.getLabelForValue(valor);
                            return texto.length > 28
                                ? texto.slice(0, 27) + "…"
                                : texto;
                        },
                    },
                },
            },
            plugins: {
                legend: { display: false },
                datalabels: {
                    display: true,
                    anchor: "end",
                    align: "end",
                    offset: 6,
                    color: COLOR_TEXTO_SUAVE,
                    font: { weight: "600", size: 11 },
                    formatter: function (valor) {
                        return opciones.conPorcentaje
                            ? formatearEntero(valor) + " · " + pct(valor)
                            : formatearEntero(valor);
                    },
                },
                tooltip: {
                    callbacks: {
                        title: function (items) {
                            return items[0].label;
                        },
                        label: function (ctx) {
                            return (
                                formatearEntero(ctx.raw) +
                                " registros · " +
                                pct(ctx.raw)
                            );
                        },
                    },
                },
            },
        },
    });
}

function dibujarLinea(clave, canvasId, etiquetas, valores, opciones) {
    if (!etiquetas.length) {
        destruirGrafico(clave);
        marcarVacio(canvasId, true);
        return;
    }
    marcarVacio(canvasId, false);

    const formato = opciones.formato || formatearEntero;
    const formatoEje = opciones.formatoEje || formato;
    const color = opciones.color || COLOR_PRINCIPAL;

    dibujarGrafico(clave, canvasId, {
        type: "line",
        data: {
            labels: etiquetas,
            datasets: [
                {
                    label: opciones.etiqueta,
                    data: valores,
                    borderColor: color,
                    pointBackgroundColor: "#fff",
                    pointBorderColor: color,
                    pointBorderWidth: 2,
                    pointRadius: etiquetas.length > 18 ? 0 : 3.5,
                    pointHoverRadius: 6,
                    tension: 0.35,
                    cubicInterpolationMode: "monotone",
                    borderWidth: 2.5,
                    fill: true,
                    backgroundColor: function (ctx) {
                        const area = ctx.chart.chartArea;
                        if (!area) return "transparent";
                        const g = ctx.chart.ctx.createLinearGradient(
                            0,
                            area.top,
                            0,
                            area.bottom,
                        );
                        g.addColorStop(0, hexAlfa(color, 0.22));
                        g.addColorStop(1, hexAlfa(color, 0));
                        return g;
                    },
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: "index", intersect: false },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: COLOR_GRILLA, drawTicks: false },
                    border: { display: false },
                    ticks: {
                        precision: 0,
                        padding: 8,
                        maxTicksLimit: 6,
                        callback: function (valor) {
                            return formatoEje(valor);
                        },
                    },
                },
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: {
                        maxRotation: 0,
                        autoSkip: true,
                        autoSkipPadding: 12,
                    },
                },
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: function (items) {
                            return opciones.titulos
                                ? opciones.titulos[items[0].dataIndex]
                                : items[0].label;
                        },
                        label: function (ctx) {
                            return opciones.etiqueta + ": " + formato(ctx.raw);
                        },
                    },
                },
            },
        },
    });
}

// "#00558C" + 0.2 → "rgba(0, 85, 140, 0.2)"
function hexAlfa(hex, alfa) {
    const h = hex.replace("#", "").trim();
    if (h.length !== 6) return "rgba(0, 85, 140, " + alfa + ")";
    return (
        "rgba(" +
        parseInt(h.slice(0, 2), 16) +
        ", " +
        parseInt(h.slice(2, 4), 16) +
        ", " +
        parseInt(h.slice(4, 6), 16) +
        ", " +
        alfa +
        ")"
    );
}

/* -------------------------------- tablas -------------------------------- */

function prepararFilasTabla(filas, campoNombre) {
    const total = (filas || []).reduce(function (a, f) {
        return a + Number(f.cantidad || 0);
    }, 0);

    return (filas || []).map(function (f) {
        const cantidad = Number(f.cantidad || 0);
        return {
            nombre: f[campoNombre] ?? "—",
            cantidad: cantidad,
            porcentaje: total ? (cantidad / total) * 100 : 0,
        };
    });
}

function crearTablaDetalle(selector) {
    return $(selector).DataTable({
        data: [],
        paging: false,
        searching: false,
        info: false,
        order: [[1, "desc"]],
        language: { emptyTable: "Sin datos para el período" },
        columns: [
            { data: "nombre" },
            {
                data: "cantidad",
                className: "text-end",
                render: function (data, type) {
                    return type === "display" ? formatearEntero(data) : data;
                },
            },
            {
                data: "porcentaje",
                className: "text-end text-nowrap",
                render: function (data, type) {
                    if (type !== "display") return data;
                    const ancho = Math.max(2, Math.round(data * 1.2));
                    return (
                        '<span class="barra-pct" style="width:' +
                        ancho +
                        'px"></span>' +
                        formatearPct1(data)
                    );
                },
            },
        ],
    });
}

function llenarTabla(tabla, filas) {
    tabla.clear().rows.add(filas).draw();
}

function cambiarVista($boton) {
    const grupo = $boton.closest(".dash-vista").data("grupo");
    const vista = $boton.data("vista");

    $boton.addClass("active").siblings().removeClass("active");
    $('.dash-panel[data-grupo="' + grupo + '"]').addClass("d-none");
    $(
        '.dash-panel[data-grupo="' + grupo + '"][data-vista="' + vista + '"]',
    ).removeClass("d-none");

    // DataTables no calcula anchos dentro de contenedores ocultos
    if (vista === "tabla") {
        (grupo === "tipo" ? tablaTipo : tablaArea).columns.adjust();
    }
}

/* ------------------------------ pintar todo ----------------------------- */

function pintarGraficos(g) {
    g = g || {};

    // Por tipo: gráfico con top 10 + Otros, tabla completa
    const porTipo = ordenarDesc(g.porTipo);
    const tipoGrafico = topConOtros(porTipo, "novedad", 10);
    dibujarBarrasH(
        "tipo",
        "chartNovedadesTipo",
        tipoGrafico.map(function (x) {
            return x.novedad;
        }),
        tipoGrafico.map(function (x) {
            return Number(x.cantidad);
        }),
        {
            conPorcentaje: true,
            colores: tipoGrafico.map(function (x) {
                return x._otros ? COLOR_OTROS : COLOR_PRINCIPAL;
            }),
        },
    );
    llenarTabla(tablaTipo, prepararFilasTabla(porTipo, "novedad"));

    // Por área
    const porArea = ordenarDesc(g.porArea);
    const areaGrafico = topConOtros(porArea, "area", 10);
    dibujarBarrasH(
        "area",
        "chartNovedadesAreas",
        areaGrafico.map(function (x) {
            return x.area;
        }),
        areaGrafico.map(function (x) {
            return Number(x.cantidad);
        }),
        {
            conPorcentaje: true,
            colores: areaGrafico.map(function (x) {
                return x._otros || x.area === "Sin área"
                    ? COLOR_OTROS
                    : COLOR_SECUNDARIO;
            }),
        },
    );
    llenarTabla(tablaArea, prepararFilasTabla(porArea, "area"));

    // Top colaboradores
    const top = ordenarDesc(g.topEmpleados);
    dibujarBarrasH(
        "top",
        "chartTopEmpleados",
        top.map(function (x) {
            return nombrePropio(x.colaborador);
        }),
        top.map(function (x) {
            return Number(x.cantidad);
        }),
        { colores: COLOR_VERDE },
    );
    $("#lblEmpleadoTop").text(
        top.length ? nombrePropio(top[0].colaborador) : "—",
    );

    // Novedades por mes
    const porMes = g.porMes || [];
    let maxNov = null;
    porMes.forEach(function (x) {
        if (!maxNov || Number(x.cantidad) > Number(maxNov.cantidad)) maxNov = x;
    });
    dibujarLinea(
        "mes",
        "chartNovedadesMes",
        porMes.map(nombreMesCorto),
        porMes.map(function (x) {
            return Number(x.cantidad);
        }),
        { etiqueta: "Novedades", titulos: porMes.map(nombreMes) },
    );
    $("#lblMesMaxNovedades").text(
        maxNov
            ? nombreMes(maxNov) +
                  " · " +
                  formatearEntero(maxNov.cantidad) +
                  " registros"
            : "—",
    );

    // Adelantos por mes (el máximo se calcula sobre el monto, que es lo que se grafica)
    const adelantos = g.adelantosMes || [];
    let maxAde = null;
    adelantos.forEach(function (x) {
        if (!maxAde || Number(x.monto) > Number(maxAde.monto)) maxAde = x;
    });
    dibujarLinea(
        "adelantos",
        "chartAdelantosMes",
        adelantos.map(nombreMesCorto),
        adelantos.map(function (x) {
            return Number(x.monto);
        }),
        {
            etiqueta: "Monto",
            formato: formatearPesos,
            formatoEje: formatearPesosCorto,
            color: COLOR_VERDE,
            titulos: adelantos.map(nombreMes),
        },
    );
    $("#lblMesMaxAdelantos").text(
        maxAde ? nombreMes(maxAde) + " · " + formatearPesos(maxAde.monto) : "—",
    );
}

/* ------------------------------ exportación ----------------------------- */

function exportarPDF() {
    const elemento = document.querySelector(".dashboard-container");

    Swal.fire({
        title: "Generando reporte...",
        html: "Por favor espere unos segundos",
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: function () {
            Swal.showLoading();
        },
    });

    setTimeout(function () {
        html2pdf()
            .set({
                margin: 0.4,
                filename: "dashboard-rrhh.pdf",
                image: { type: "jpeg", quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: "in", format: "a4", orientation: "landscape" },
                pagebreak: {
                    mode: ["css"],
                    avoid: [".dash-kpi", ".dash-card"],
                },
            })
            .from(elemento)
            .save()
            .then(function () {
                Swal.fire({
                    icon: "success",
                    title: "Reporte generado",
                    timer: 1500,
                    showConfirmButton: false,
                });
            });
    }, 300);
}

/* --------------------------------- init --------------------------------- */

$(document).ready(function () {
    const opcionesFecha = {
        locale: "es",
        altInput: true,
        altFormat: "d/m/Y",
        dateFormat: "Y-m-d",
        onChange: alCambiarFechaManual,
    };
    fpDesde = flatpickr("#filtroDesde", opcionesFecha);
    fpHasta = flatpickr("#filtroHasta", opcionesFecha);

    tablaTipo = crearTablaDetalle("#tblNovedadesTipo");
    tablaArea = crearTablaDetalle("#tblNovedadesArea");

    $("#filtroArea").on("change", recargarDashboard);

    $("#grupoPresets").on("click", "[data-preset]", function () {
        aplicarPreset($(this).data("preset"));
    });

    $(document).on("click", ".dash-vista .btn-vista", function () {
        cambiarVista($(this));
    });

    $("#btnExportarPDF").on("click", exportarPDF);

    $("#btnImprimirDashboard").on("click", function () {
        window.print();
    });

    aplicarPreset("anio");
});
