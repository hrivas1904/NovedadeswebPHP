let tablaTablero = null;
let filtroCard = "";

const ANIO_ACTUAL = new Date().getFullYear();
const ESTADOS_EDD_EN_PROCESO = [
    "PENDIENTE",
    "AUTO_EN_CURSO",
    "AUTO_ENVIADA",
    "SUPERIOR_EN_CURSO",
];

// una condición por card (data-filtro); "" = todos
const FILTROS_CARD = {
    FIRMADO: (f) => f.situacion === "FIRMADO",
    PENDIENTE: (f) => f.situacion === "PENDIENTE",
    SIN_DESCRIPTIVO: (f) => f.situacion === "SIN_DESCRIPTIVO",
    SIN_PUESTO: (f) => f.situacion === "SIN_PUESTO",
    EDD_CERRADA: (f) => f.edd_estado === "CERRADA",
    EDD_FIRMA: (f) => f.edd_estado === "PENDIENTE_FIRMA",
    EDD_EN_CURSO: (f) => ESTADOS_EDD_EN_PROCESO.includes(f.edd_estado),
    EDD_SIN_GENERAR: (f) => f.situacion !== "SIN_PUESTO" && !f.id_edd,
};

$(document).ready(function () {
    cargarPeriodos();
    registrarFiltros();

    tablaTablero = $("#tbEstadisticasDescriptivos").DataTable({
        ajax: {
            url: DESC_TABLERO.routes.listar,
            type: "GET",
            dataType: "json",
            data: function (d) {
                d.periodo = $("#selectorFiltroPeriodoEst").val();
            },
            dataSrc: "data",
            error: function (xhr) {
                $("#tableroDescriptivos").removeClass("is-cargando");
                mostrarError(xhr);
            },
        },
        columns: [
            { data: "colaborador", render: renderColaborador },
            { data: "puesto", render: renderPuesto },
            { data: "descriptivo_estado", render: renderDescriptivo },
            // type string: si no, DataTables la detecta como fecha y la alinea a la derecha
            { data: "fecha_firma", type: "string", render: renderFirma },
            { data: "edd_estado", render: renderEdd },
            { data: "evaluador", render: renderEvaluador },
            {
                data: "evaluacion_final",
                render: renderPromedio,
                className: "text-center",
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: renderAcciones,
            },
        ],
        order: [[0, "asc"]],
        language: {
            url: "/js/es-ES.json",
        },
        infoCallback: function (settings, start, end, max, total) {
            return total === max
                ? "Mostrando " + total + (total === 1 ? " registro" : " registros")
                : "Mostrando " + total + " de " + max + " registros";
        },
        autoWidth: false,
        scrollX: false,
        scrollY: "54vh",
        scrollCollapse: true,
        paging: false,
        dom: "tir",
    });

    tablaTablero.on("preXhr.dt", function () {
        $("#tableroDescriptivos").addClass("is-cargando");
    });

    tablaTablero.on("xhr.dt", function (e, settings, json) {
        if (!json || !json.data) return;
        $("#tableroDescriptivos").removeClass("is-cargando");
        $("#lblPeriodoEdd").text(
            "Período " + $("#selectorFiltroPeriodoEst").val(),
        );
        poblarAreas(json.data);
        actualizarCards(json.data);
    });

    // filtros
    $("#selectorFiltroPeriodoEst").on("change", function () {
        tablaTablero.ajax.reload();
    });
    $("#selectorFiltroAreaEst").on("change", function () {
        poblarServicios(filasCargadas());
        aplicarFiltros();
    });
    $("#selectorFiltroServicioEst").on("change", aplicarFiltros);

    $("#inputBuscarEst").on("input", function () {
        tablaTablero.search($(this).val()).draw();
    });

    // cards: filtran la tabla; un segundo clic vuelve a mostrar todos
    $(".desc-kpi").on("click", function () {
        const filtro = $(this).data("filtro");
        filtroCard = filtro === filtroCard ? "" : filtro;

        $(".desc-kpi").each(function () {
            const activa = $(this).data("filtro") === filtroCard;
            $(this).toggleClass("active", activa).attr("aria-pressed", activa);
        });
        tablaTablero.draw();
    });

    $("#btnExportarEst").on("click", exportarExcel);
});

/* ============================ FILTROS ============================ */

function cargarPeriodos() {
    for (let a = ANIO_ACTUAL; a >= 2024; a--) {
        $("#selectorFiltroPeriodoEst").append(
            '<option value="' + a + '">EDD ' + a + "</option>",
        );
    }
}

function registrarFiltros() {
    $.fn.dataTable.ext.search.push(function (settings, data, idx, row) {
        if (settings.nTable.id !== "tbEstadisticasDescriptivos") return true;
        if (!cumpleAreaServicio(row)) return false;
        return !filtroCard || FILTROS_CARD[filtroCard](row);
    });
}

function cumpleAreaServicio(fila) {
    const area = $("#selectorFiltroAreaEst").val();
    const servicio = $("#selectorFiltroServicioEst").val();

    return (
        (!area || fila.area === area) &&
        (!servicio || fila.servicio === servicio)
    );
}

function filasCargadas() {
    return tablaTablero.rows().data().toArray();
}

function aplicarFiltros() {
    actualizarCards(filasCargadas());
    tablaTablero.draw();
}

function opcionesUnicas($select, valores, textoTodos) {
    const actual = $select.val();
    const unicos = [...new Set(valores.filter(Boolean))].sort((a, b) =>
        a.localeCompare(b, "es"),
    );

    $select.empty().append($("<option>").val("").text(textoTodos));
    unicos.forEach(function (v) {
        $select.append($("<option>").val(v).text(v));
    });
    $select.val(unicos.includes(actual) ? actual : "");
}

function poblarAreas(filas) {
    opcionesUnicas(
        $("#selectorFiltroAreaEst"),
        filas.map((f) => f.area),
        "Todas las áreas",
    );
    poblarServicios(filas);
}

function poblarServicios(filas) {
    const area = $("#selectorFiltroAreaEst").val();

    opcionesUnicas(
        $("#selectorFiltroServicioEst"),
        filas.filter((f) => !area || f.area === area).map((f) => f.servicio),
        "Todos los servicios",
    );
}

/* ============================ CARDS ============================ */

// responden a área, servicio y período; no al buscador ni a la card elegida
function actualizarCards(todas) {
    const filas = todas.filter(cumpleAreaServicio);
    const contar = (filtro) => filas.filter(FILTROS_CARD[filtro]).length;

    const colaboradores = new Set(filas.map((f) => f.id_tramo)).size;
    const sinPuesto = contar("SIN_PUESTO");
    const puestos = filas.length - sinPuesto;
    const firmados = contar("FIRMADO");
    const cerradas = contar("EDD_CERRADA");

    // las que hoy no se pueden generar porque falta la firma
    const bloqueadas = filas.filter(
        (f) =>
            FILTROS_CARD.EDD_SIN_GENERAR(f) && Number(f.tiene_firma) === 0,
    ).length;

    $("#kpiColaboradores").text(colaboradores);
    $("#notaColaboradores").text(
        puestos + (puestos === 1 ? " puesto asignado" : " puestos asignados"),
    );
    $("#kpiFirmados").text(firmados);
    $("#kpiPendientesFirma").text(contar("PENDIENTE"));
    $("#kpiSinDescriptivo").text(contar("SIN_DESCRIPTIVO"));
    $("#kpiSinPuesto").text(sinPuesto);

    $("#kpiEddCerradas").text(cerradas);
    $("#kpiEddFirma").text(contar("EDD_FIRMA"));
    $("#kpiEddEnCurso").text(contar("EDD_EN_CURSO"));
    $("#kpiEddSinGenerar").text(contar("EDD_SIN_GENERAR"));
    $("#notaEddSinGenerar").text(bloqueadas + " sin descriptivo firmado");

    pintarAvance("#pctFirmados", "#barraFirmados", firmados, puestos);
    pintarAvance("#pctEddCerradas", "#barraEddCerradas", cerradas, puestos);
}

function pintarAvance(lbl, barra, parte, total) {
    const pct = total ? Math.round((parte * 100) / total) : 0;
    $(lbl).text(pct + "%");
    $(barra).css("width", pct + "%");
}

/* ============================ RENDERS ============================ */

function renderColaborador(data, type, row) {
    if (type === "filter") return data + " " + (row.legajo ?? "");
    if (type !== "display") return data;
    return (
        '<div class="fw-bold">' +
        esc(data) +
        "</div>" +
        '<small class="text-muted">Leg. ' +
        esc(row.legajo ?? "-") +
        "</small>"
    );
}

function renderPuesto(data, type, row) {
    const lugar = [row.area, row.servicio].filter(Boolean).join(" · ");

    if (type === "filter") return (data || "Sin puesto asignado") + " " + lugar;
    if (type !== "display") return data || "";
    return (
        (data
            ? "<div>" + esc(data) + "</div>"
            : '<div class="desc-falta">Sin puesto asignado</div>') +
        '<small class="text-muted">' +
        esc(lugar || "Sin área asignada") +
        "</small>"
    );
}

function textoDescriptivo(row) {
    if (row.situacion === "SIN_PUESTO") return "";
    return (
        {
            PUBLICADO: "Publicado",
            VALIDADO: "Validado, sin publicar",
            BORRADOR: "En borrador",
        }[row.descriptivo_estado] || "Sin descriptivo"
    );
}

function renderDescriptivo(data, type, row) {
    const texto = textoDescriptivo(row);

    if (type !== "display") return texto;
    if (!texto) return guion();
    if (data === "PUBLICADO")
        return (
            texto + ' <small class="text-muted">v' + esc(row.version) + "</small>"
        );
    return (
        '<span class="' +
        (data ? "desc-pendiente" : "desc-falta") +
        '">' +
        texto +
        "</span>"
    );
}

function renderFirma(data, type, row) {
    if (type === "sort" || type === "type") return data || "";

    if (row.situacion === "FIRMADO") {
        if (type === "filter") return "Firmado " + formatoFecha(data);
        return (
            '<span class="desc-ok text-nowrap"><i class="fa-solid fa-circle-check"></i> Firmado</span>' +
            '<small class="text-muted d-block">' +
            formatoFecha(data) +
            "</small>"
        );
    }
    if (row.situacion === "PENDIENTE") {
        if (type === "filter") return "Sin firmar";
        return (
            '<span class="desc-pendiente text-nowrap"><i class="fa-regular fa-clock"></i> Sin firmar</span>' +
            (row.version_firmada
                ? '<small class="text-muted d-block">Firmó la v' +
                  esc(row.version_firmada) +
                  "</small>"
                : "")
        );
    }
    return type === "display" ? guion() : "";
}

function renderEdd(data, type, row) {
    if (!data) {
        const texto = row.situacion === "SIN_PUESTO" ? "" : "Sin generar";
        if (type !== "display") return texto;
        return texto ? '<span class="text-muted">' + texto + "</span>" : guion();
    }

    const estado = DESC_TABLERO.estadosEdd[data] || {
        label: data,
        class: "bg-secondary",
    };
    return type === "display"
        ? '<span class="badge ' +
              estado.class +
              '">' +
              esc(estado.label) +
              "</span>"
        : estado.label;
}

function renderEvaluador(data, type, row) {
    if (data) return type === "display" ? esc(data) : data;
    if (row.id_edd)
        return type === "display"
            ? '<span class="desc-falta">A definir</span>'
            : "A definir";
    return type === "display" ? guion() : "";
}

function renderPromedio(data, type) {
    const vacio = data === null || data === undefined;

    if (type === "sort" || type === "type") return vacio ? -1 : Number(data);
    if (vacio) return type === "display" ? guion() : "";

    const nota = Number(data).toFixed(2).replace(".", ",");
    return type === "display" ? '<span class="fw-bold">' + nota + "</span>" : nota;
}

function renderAcciones(data, type, row) {
    if (type !== "display") return "";
    return (
        '<div class="d-flex gap-1">' +
        botonAccion(
            Number(row.puede_ver_descriptivo) === 1,
            DESC_TABLERO.routes.pdf.replace(":id", row.id_descriptivo),
            "Descargar descriptivo (PDF)",
            "fa-regular fa-file-pdf",
        ) +
        botonAccion(
            Number(row.puede_ver_edd) === 1,
            DESC_TABLERO.routes.formulario.replace(":id", row.id_edd),
            "Ver EDD",
            "fa-solid fa-chart-line",
        ) +
        "</div>"
    );
}

function botonAccion(habilitado, url, titulo, icono) {
    const contenido =
        '" title="' + titulo + '" aria-label="' + titulo + '"><i class="' + icono + '"></i>';

    return habilitado
        ? '<a href="' + url + '" target="_blank" class="btn btn-sm btn-outline-secondary' + contenido + "</a>"
        : '<button type="button" disabled class="btn btn-sm btn-outline-secondary' + contenido + "</button>";
}

/* ============================ EXPORTAR ============================ */

// exporta lo que se ve: respeta filtros, card elegida, buscador y orden
function exportarExcel() {
    const filas = tablaTablero
        .rows({ search: "applied", order: "applied" })
        .data()
        .toArray();

    if (!filas.length) {
        Swal.fire({ icon: "info", title: "No hay registros para exportar" });
        return;
    }

    const campos = {
        _token: $('meta[name="csrf-token"]').attr("content"),
        periodo: $("#selectorFiltroPeriodoEst").val(),
        filas: filas
            .map((f) => f.id_tramo + "-" + (f.id_puesto_tramo ?? 0))
            .join(","),
    };

    const $form = $("<form>", {
        method: "POST",
        action: DESC_TABLERO.routes.exportar,
    });
    $.each(campos, function (nombre, valor) {
        $form.append(
            $("<input>", { type: "hidden", name: nombre, value: valor }),
        );
    });
    $form.appendTo("body").trigger("submit").remove();
}

/* ============================ UTILIDADES ============================ */

function guion() {
    return '<span class="text-muted">-</span>';
}

function formatoFecha(fecha) {
    if (!fecha) return "";
    const partes = fecha.split(" ")[0].split("-");
    return partes[2] + "/" + partes[1] + "/" + partes[0];
}

function esc(texto) {
    return $("<div>")
        .text(texto ?? "")
        .html();
}

function mostrarError(xhr) {
    const msg =
        (xhr.responseJSON && xhr.responseJSON.message) ||
        "Ocurrió un error inesperado.";
    Swal.fire({ icon: "error", title: "No se pudo completar", text: msg });
}
