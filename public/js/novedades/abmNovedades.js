let novedades = [];
let novedadesSelect = [];
const novedadesPorId = {};
let novedadesCache = null;

flatpickr("#fechaDesdeNovedad, #fechaHastaNovedad", {
    locale: "es",
    altInput: true,
    altFormat: "d/m/Y",
    dateFormat: "Y-m-d",
    onChange: function () {},
});

function formatearFechaArgentina(fecha) {
    if (!fecha) return "";

    const partes = fecha.split("-"); // yyyy-mm-dd
    if (partes.length !== 3) return fecha;

    return `${partes[2]}/${partes[1]}/${partes[0]}`;
}

function formatearPesos(valor) {
    if (valor === null || valor === undefined || valor === "") return "";

    return new Intl.NumberFormat("es-AR", {
        style: "currency",
        currency: "ARS",
        minimumFractionDigits: 2,
    }).format(valor);
}

function parsearMonto(valor) {
    if (!valor) return 0;
    let limpio = valor.toString();
    limpio = limpio.replace(/\$/g, "").trim();
    limpio = limpio.replace(/\./g, "");
    limpio = limpio.replace(/,/g, ".");

    const resultado = parseFloat(limpio);
    return isNaN(resultado) ? 0 : resultado;
}

function calcularHorasHabilesUTI() {
    const fechaDesde = document.getElementById("fechaDesdeNovedad").value;
    const fechaHasta = document.getElementById("fechaHastaNovedad").value;

    if (!fechaDesde || !fechaHasta) return;

    const inicio = new Date(fechaDesde + "T00:00:00");
    const fin = new Date(fechaHasta + "T00:00:00");

    if (fin < inicio) {
        document.getElementById("inputHoras").value = "";
        return;
    }

    let diasHabiles = 0;
    let fecha = new Date(inicio);

    while (fecha <= fin) {
        const diaSemana = fecha.getDay();

        if (diaSemana !== 0 && diaSemana !== 6) {
            diasHabiles++;
        }

        fecha.setDate(fecha.getDate() + 1);
    }

    const horas = diasHabiles * 8;
    document.getElementById("inputHoras").value = horas;
}

function calcularDias() {
    const fechaDesde = document.getElementById("fechaDesdeNovedad").value;
    const fechaHasta = document.getElementById("fechaHastaNovedad").value;

    if (!fechaDesde || !fechaHasta) return;

    const inicio = new Date(fechaDesde + "T00:00:00");
    const fin = new Date(fechaHasta + "T00:00:00");

    const diff = fin - inicio;

    if (diff < 0) return;

    const dias = Math.floor(diff / (1000 * 60 * 60 * 24)) + 1;

    document.getElementById("inputDias").value = dias;
}

//calcula fecha aplicación como último día del mes
function setFechaAplicacionUltimoDiaMes() {
    const hoy = new Date();
    const ultimoDia = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);
    const fechaFormateada = ultimoDia.toISOString().split("T")[0];
    document.querySelector('input[name="fechaAplicacion"]').value =
        fechaFormateada;
}

$(document).on("change", "#chkTodos", function () {
    const checked = $(this).prop("checked");

    $(".chk-colaborador").prop("checked", checked);
});

$(document).on("change", ".chk-colaborador", function () {
    const total = $(".chk-colaborador").length;
    const seleccionados = $(".chk-colaborador:checked").length;

    $("#chkTodos").prop("checked", total === seleccionados);
});

//abrir modal con datos del colaborador para cargar novedad
function registrarNovedad(legajoColaborador) {
    console.log("Cargar novedad:", legajoColaborador);
    setFechaAplicacionUltimoDiaMes();
    const modal = $("#modalRegNovedadColaborador");

    $.ajax({
        url: `/rrhh/personal/info/${legajoColaborador}`,
        type: "GET",
        success: function (data) {
            $("#tituloRegNovedad").html(`
                <i class="fa-solid fa-id-card me-2"></i>
                Registrar novedad de sueldo a <strong>${data.COLABORADOR}</strong>
            `);

            $("input[name='legajo']").val(data.LEGAJO);
            $("input[name='colaborador']").val(data.COLABORADOR);
            $("input[name='servicio']").val(data.SERVICIO);
            $("input[name='antiguedad']").val(
                calcularAntiguedad(data.FECHA_INGRESO),
            );
            $("input[name='regimen']").val(data.REGIMEN);
            $("input[name='uti']").val(data.UTI);
            $("input[name='convenio']").val(data.CONVENIO);
            $("input[name='titulo']").val(data.TITULO);
            $("input[name='noche']").val(data.NOCHE);

            modal.modal("show");
        },
        error: function () {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "No se pudo obtener la información del colaborador",
            });
        },
    });

    $(document).on("select2:select", "#selectNovedad", function (e) {
        const codigoVacaciones = e.params.data.codigo;
        const nombreNovedad = e.params.data.text;
        console.log("Código directo:", codigoVacaciones);
        if (nombreNovedad === "Licencia anual") {
            $(
                "#divSelectTipoVacaciones, #divSelectAnnioVacaciones",
            ).removeClass("d-none");

            console.log("mostrando div selector");
        } else {
            $("#divSelectTipoVacaciones, #divSelectAnnioVacaciones").addClass(
                "d-none",
            );
        }

        if (nombreNovedad === "Atención sanatorial") {
            $(
                "#divFechaAtencion, #divNumeroAtencion, #divIngresarPacienteAtencion, #divConceptoAtencion, #divMontoAtencion, #divCantidadCuotas",
            ).removeClass("d-none");

            console.log("mostrando div selector");
        } else {
            $(
                "#divFechaAtencion, #divNumeroAtencion, #divIngresarPacienteAtencion, #divConceptoAtencion, #divMontoAtencion, #divCantidadCuotas",
            ).addClass("d-none");
        }
    });
}

//selector de novedades de sueldo
$(document).ready(function () {
    const $select = $("#selectNovedad");

    $.ajax({
        url: "/rrhh/novedades/selector",
        type: "GET",
        dataType: "json",
        success: function (data) {
            // Inicializar Select2 con los datos directamente
            $select.select2({
                data: data,
                placeholder: "Seleccione una novedad",
                allowClear: true,
                width: "100%",
                dropdownParent: $("#modalRegNovedadColaborador"),
            });
        },
        error: function (err) {
            console.error("Error al cargar novedades:", err);
        },
    });

    // Event handler para capturar el código
    $select.on("select2:select", function (e) {
        const data = e.params.data;
        console.log("Seleccionado:", data);

        // Buscar el código en los datos originales
        const novedad = data;
        $("#codigoFinnegans").val(novedad.codigo || "");
        $("#idNovedad").val(data.id);
    });
});

function resetearNovedades() {
    $("#selectNovedad")
        .empty()
        .append('<option value="">Seleccionar novedad</option>')
        .prop("disabled", true);

    $("#codigoFinnegans").val("");
    $("#idNovedad").val("");
}

$("#formCargaNovedad").on("submit", function (e) {
    e.preventDefault();
    $("#tablaNovedades tbody tr").each(function () {
        let row = $(this);

        let tipo = row.find("input[name='tipo_valor[]']").val();
        let inputValor = row.find("input[name='valor[]']");
        let valor = inputValor.val();

        if (!tipo || !valor) return;

        tipo = tipo.toString().trim().toUpperCase();

        if (tipo === "PESOS") {
            let limpio = valor
                .replace(/\$/g, "") // quitar $
                .replace(/\./g, "") // quitar miles
                .replace(",", ".") // decimal
                .trim();

            console.log("valor original:", valor);
            console.log("valor limpio:", limpio);

            inputValor.val(limpio);
        }
    });

    $.ajax({
        url: "/rrhh/novedades/registrar",
        type: "POST",
        data: $(this).serialize(),
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },

        success: function (response) {
            if (response.success) {
                Swal.fire({
                    icon: "success",
                    title: "Correcto",
                    text: response.mensaje,
                });

                $("#formCargaNovedad")[0].reset();
                $("#tablaNovedades tbody").empty();
                $("#modalRegNovedadColaborador").modal("hide");

                if (tablaHistorialNovedades) {
                    tablaHistorialNovedades.ajax.reload(null, false);
                }

                if (typeof tablaPersonal !== "undefined") {
                    tablaPersonal.ajax.reload(null, false);
                }
            } else {
                Swal.fire("Atención", response.mensaje, "warning");
            }
        },

        error: function (xhr) {
            console.error(xhr.responseText);
            Swal.fire("Error", "No se pudo registrar la novedad", "error");
        },
    });
});

function abrirModalNovedad() {
    $("#modalRegNovedadColaborador").modal("show");
}

function cerrarModalNovedad() {
    $("#formCargaNovedad")[0].reset();
    $("#selectNovedad").val(null).trigger("change");
    $("#tablaNovedades tbody").empty();
    $("#modalRegNovedadColaborador").modal("hide");
}

function anularNovedad(idRegistro) {
    Swal.fire({
        title: "¿Anular novedad?",
        text: "La novedad quedará desactivada",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Sí, anular",
        confirmButtonColor: "#00b18d",
        cancelButtonText: "Cancelar",
        cancelButtonColor: "#004a7c",
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "/rrhh/novedades/anular",
                type: "POST",
                data: {
                    idRegistro: idRegistro,
                },
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr(
                        "content",
                    ),
                },

                success: function (response) {
                    if (response.success) {
                        Swal.fire({
                            icon: "success",
                            title: "Correcto",
                            text: response.mensaje,
                            confirmButtonColor: "#00b18d",
                        });

                        if (tablaControl) {
                            tablaControl.ajax.reload(null, false);
                        }
                    } else {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: response.mensaje,
                            confirmButtonColor: "#00b18d",
                        });
                    }
                },

                error: function (xhr) {
                    console.error(xhr.responseText);
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: "No se pudo anular la novedad",
                        confirmButtonColor: "#00b18d",
                    });
                },
            });
        }
    });
}

//CARGA MASIVA DE NOVEDADES
function obtenerNovedades() {
    if (novedadesCache) {
        return $.Deferred().resolve(novedadesCache).promise();
    }
    return $.getJSON("/rrhh/novedades/selector").then(function (data) {
        novedadesCache = data;
        data.forEach((n) => (novedadesPorId[n.id] = n));
        return data;
    });
}

function unidadDe(novedad) {
    return novedad ? String(novedad.valor || "").trim() : "";
}

function inicializarSelectNovedad($selects) {
    obtenerNovedades()
        .then(function (data) {
            $selects.select2({
                data: data,
                placeholder: "Seleccione una novedad",
                allowClear: true,
                width: "100%",
                dropdownParent: $("#modalCargaMasivaNovedad"),
            });
        })
        .fail(function (err) {
            console.error("Error al cargar novedades:", err);
        });
}

// ---------- Unidad del input VALOR por fila ----------
function actualizarUnidadFila($tr, novedad) {
    const unidad = unidadDe(novedad);
    $tr.find(".inputValor")
        .attr("placeholder", unidad === "Pesos" ? "Importe $" : unidad)
        .toggleClass("text-end", unidad === "Pesos")
        .data("unidad", unidad);
}

$(document).on(
    "change",
    "#tbDetalleNovedadMasiva .selector-novedad-masiva",
    function () {
        const $tr = $(this).closest("tr");
        actualizarUnidadFila($tr, novedadesPorId[$(this).val()]);
        $tr.removeClass("table-danger").removeAttr("title");
    },
);

// ---------- Tablas ----------
$(document).ready(function () {
    // Precarga del catálogo (para que "Aplicar a todos" tenga novedadesPorId)
    obtenerNovedades();

    if ($("#tbSeleccionColabs").length > 0) {
        tablaPersonal = $("#tbSeleccionColabs").DataTable({
            ajax: {
                url: "/rrhh/personal/listarCargaMasiva",
                type: "GET",
                dataSrc: "data",
                data: function (d) {
                    if (
                        USER_ROLE !== "Administrador/a" &&
                        USER_ROLE !== "Coordinador/a L2"
                    ) {
                        d.area_id = USER_AREA_ID;
                    } else {
                        d.area_id = $("#filtroArea").val() || null;
                    }
                    d.p_uti = $("#selectUti").val() || null;
                    d.p_noche = $("#selectNoche").val() || null;
                },
            },
            autoWidth: true,
            scrollX: false,
            paging: false,
            scrollCollapse: true,
            scrollY: "50vh",
            language: { url: "/js/es-ES.json" },
            columns: [
                {
                    data: "LEGAJO",
                    width: "4%",
                    className: "text-start",
                    render: (data) => data.toString().padStart(5, "0"),
                },
                { data: "COLABORADOR", width: "auto", className: "text-start" },
                { data: "DNI", width: "5%", className: "text-start" },
                { data: "AREA", width: "6%", className: "text-start" },
                {
                    data: null,
                    className: "text-center",
                    width: "auto",
                    orderable: false,
                    render: function (data, type, row) {
                        return `
                            <div class="form-check d-flex justify-content-center">
                                <input class="form-check-input chk-colaborador"
                                    type="checkbox" value="${row.LEGAJO}">
                            </div>`;
                    },
                },
            ],
            dom: "<'d-top d-flex flex-column flex-md-row align-items-md-center gap-2 mt-1' \
                    <'d-flex flex-column flex-sm-row gap-2'> \
                    <'ms-md-auto mt-2 mt-md-0'f> \
                > \
                <'my-2'rt> \
                <'d-bottom d-flex justify-content-center'i>",
        });

        $(
            "#filtroArea, #filtroCategoria, #filtroRegimen, #filtroConvenio, #filtroEstado, #selectUti, #selectNoche",
        ).on("change", function () {
            tablaPersonal.ajax.reload();
        });

        $("#btn-limpiar-filtros").on("click", function () {
            $(
                "#filtroArea, #filtroCategoria, #filtroRegimen, #filtroConvenio, #filtroEstado",
            ).val(null);
            tablaPersonal.search("").draw();
            tablaPersonal.ajax.reload();
        });

        setTimeout(function () {
            if ($("#area").val() !== "" && $("#area").val() !== null) {
                tablaPersonal.ajax.reload();
            }
        }, 500);
    }

    tablaDetalle = $("#tbDetalleNovedadMasiva").DataTable({
        paging: false,
        searching: false,
        info: false,
        scrollY: "20vh",
        scrollCollapse: true,
        ordering: false,
        language: { url: "/js/es-ES.json" },
    });

    // Realinear encabezados al abrir el modal (la tabla se crea oculta)
    $("#modalCargaMasivaNovedad").on("shown.bs.modal", function () {
        tablaDetalle.columns.adjust();
    });
});

// ---------- Selección de colaboradores ----------
$("#btnSeleccionarColab").on("click", function () {
    const existentes = new Set(
        tablaDetalle
            .rows()
            .data()
            .toArray()
            .map((r) => r[0]),
    );
    const nuevasFilas = [];

    tablaPersonal.$(".chk-colaborador:checked").each(function () {
        const colab = tablaPersonal.row($(this).closest("tr")).data();
        const legajo = String(colab.LEGAJO ?? "").padStart(5, "0");
        if (existentes.has(legajo)) return;
        existentes.add(legajo);

        nuevasFilas.push([
            legajo,
            colab.COLABORADOR,
            colab.AREA,
            `<select class="form-select selector-novedad-masiva"><option></option></select>`,
            `<input type="date" class="form-control inputFechaDesde">`,
            `<input type="date" class="form-control inputFechaHasta">`,
            `<input type="text" class="form-control inputValor">`,
            `<input type="text" class="form-control inputObservaciones">`,
            `<button type="button" class="btn btn-sm btn-danger btnQuitar">
                <i class="fa-solid fa-trash"></i>
             </button>`,
        ]);
    });

    if (nuevasFilas.length) {
        const nodos = tablaDetalle.rows.add(nuevasFilas).draw(false).nodes();
        inicializarSelectNovedad($(nodos).find(".selector-novedad-masiva"));
    }

    tablaPersonal.$(".chk-colaborador").prop("checked", false);
    $("#modalSeleccionColab").modal("hide");
    $("#modalCargaMasivaNovedad").modal("show");
});

$(document).on("click", ".btnQuitar", function () {
    tablaDetalle.row($(this).closest("tr")).remove().draw(false);
});

function aFechaIso(v) {
    v = String(v || "").trim();
    const m = v.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    return m ? `${m[3]}-${m[2]}-${m[1]}` : v;
}

function fechaDeCampo($input) {
    const fp = $input[0]?._flatpickr;
    if (fp && fp.selectedDates.length) {
        return fp.formatDate(fp.selectedDates[0], "Y-m-d");
    }
    return aFechaIso($input.val());
}

$("#aplicarTodos").on("click", function () {
    const $m = $("#modalCargaMasivaNovedad"); // todo se busca dentro del modal masivo

    const idNovedad = $m.find("#selectNovedad").val();
    const novedad = novedadesPorId[idNovedad];

    if (!novedad) {
        Swal.fire(
            "Atención",
            "Seleccione una novedad en el encabezado",
            "warning",
        );
        return;
    }
    if (!tablaDetalle.rows().count()) {
        Swal.fire("Atención", "No hay colaboradores en el detalle", "warning");
        return;
    }

    const unidad = unidadDe(novedad);
    const valor =
        unidad === "Días"
            ? $m.find("#inputDias").val()
            : unidad === "Horas"
              ? $m.find("#inputHoras").val()
              : unidad === "Pesos"
                ? $m.find("#inputImporte").val()
                : "";

    const desde = fechaDeCampo($m.find("#fechaDesdeNovedad"));
    const hasta = fechaDeCampo($m.find("#fechaHastaNovedad"));
    const obs = $m.find("#descripcionCargaMasiva").val() || "";

    let aplicadas = 0;

    tablaDetalle.rows().every(function () {
        const $tr = $(this.node());
        const $sel = $tr.find(".selector-novedad-masiva");

        if ($sel.val()) return; // ya tiene novedad: no se toca

        $sel.val(idNovedad).trigger("change");
        $tr.find(".inputFechaDesde").val(desde);
        $tr.find(".inputFechaHasta").val(hasta);
        $tr.find(".inputValor").val(valor);
        $tr.find(".inputObservaciones").val(obs);
        aplicadas++;
    });

    if (aplicadas === 0) {
        Swal.fire(
            "Sin filas pendientes",
            "Todas las filas ya tienen una novedad. Para volver a aplicar a una fila, limpiá su novedad (✕) y presioná de nuevo.",
            "info",
        );
    } else {
        Swal.fire({
            toast: true,
            position: "top-end",
            icon: "success",
            title: `Aplicado a ${aplicadas} fila${aplicadas > 1 ? "s" : ""}`,
            showConfirmButton: false,
            timer: 2000,
        });
    }
});

// ---------- Recolección y validación ----------
function parsearValorFila($input) {
    const raw = String($input.val() || "").trim();
    if (raw === "") return 0;
    return $input.data("unidad") === "Pesos"
        ? parsearMonto(raw)
        : parseFloat(raw.replace(",", ".")) || 0;
}

function recolectarDetalle() {
    const detalle = [];
    const errores = [];

    tablaDetalle.rows().every(function () {
        const $tr = $(this.node());
        const legajo = parseInt(this.data()[0], 10);

        const fila = {
            legajo: legajo,
            idNovedad: $tr.find(".selector-novedad-masiva").val() || null,
            fechaDesde: $tr.find(".inputFechaDesde").val(),
            fechaHasta: $tr.find(".inputFechaHasta").val(),
            valor: parsearValorFila($tr.find(".inputValor")),
            observaciones: $tr.find(".inputObservaciones").val().trim() || null,
        };

        const problemas = [];
        if (!fila.idNovedad) problemas.push("sin novedad");
        if (!fila.fechaDesde || !fila.fechaHasta)
            problemas.push("faltan fechas");
        else if (fila.fechaHasta < fila.fechaDesde)
            problemas.push("'hasta' anterior a 'desde'");
        if (!(fila.valor > 0)) problemas.push("valor inválido");

        if (problemas.length) {
            $tr.addClass("table-danger").attr("title", problemas.join(", "));
            errores.push(`Legajo ${legajo}: ${problemas.join(", ")}`);
        } else {
            $tr.removeClass("table-danger").removeAttr("title");
        }
        detalle.push(fila);
    });

    return { detalle, errores };
}

function listaHtml(items) {
    const $ul = $("<ul class='text-start small mb-0'>");
    items.forEach((t) => $ul.append($("<li>").text(t)));
    return $ul.prop("outerHTML");
}

// ---------- Reset / cierre ----------
function resetCargaMasiva() {
    tablaDetalle.clear().draw();
    $("#formCargaMasiva")[0].reset();
    $("#selectNovedad").val(null).trigger("change");
    document.querySelector("#fechaDesdeNovedad")?._flatpickr?.clear();
    document.querySelector("#fechaHastaNovedad")?._flatpickr?.clear();
    $("#divPeriodoDias, #divCantidadHoras, #divCantidadPesos").prop(
        "hidden",
        true,
    );
}

function cerrarModalCargaMasiva() {
    resetCargaMasiva();
    $("#modalCargaMasivaNovedad").modal("hide");
}

$("#btnCargaMasiva").on("click", function () {
    $("#modalCargaMasivaNovedad").modal("show");
    setFechaAplicacionUltimoDiaMes();
});

// ---------- Registrar ----------
$("#btnRegistrarMasivo").on("click", function () {
    if (!tablaDetalle.rows().count()) {
        Swal.fire(
            "Atención",
            "Debe seleccionar al menos un colaborador",
            "warning",
        );
        return;
    }

    const { detalle, errores } = recolectarDetalle();

    if (errores.length) {
        Swal.fire({
            icon: "warning",
            title: "Hay filas incompletas",
            html: listaHtml(errores),
        });
        return;
    }

    Swal.fire({
        title: "¿Registrar novedades?",
        text: `Se registrarán ${detalle.length} novedades`,
        icon: "question",
        showCancelButton: true,
        cancelButtonColor: "#004a7c",
        confirmButtonText: "Sí, registrar",
        confirmButtonColor: "#00b18d",
    }).then((result) => {
        if (!result.isConfirmed) return;

        Swal.fire({
            title: "Registrando novedades...",
            text: "Procesando colaboradores seleccionados",
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => Swal.showLoading(),
        });

        $.ajax({
            url: "/rrhh/novedades/registrar-masivo",
            type: "POST",
            data: {
                _token: $('input[name="_token"]').val(),
                fechaAplicacion: $("input[name='fechaAplicacion']").val(),
                detalle: detalle,
            },
            success: function (response) {
                const fallidos = new Map(
                    (response.errores || []).map((e) => [
                        String(e.legajo),
                        e.mensaje,
                    ]),
                );
                const legajoFila = (data) => String(parseInt(data[0], 10));

                if (response.procesados > 0) tablaControl.ajax.reload();

                if (fallidos.size === 0) {
                    Swal.fire({
                        icon: "success",
                        title: "Operación exitosa",
                        text: response.mensaje,
                        confirmButtonColor: "#00b18d",
                    }).then(() => cerrarModalCargaMasiva());
                    return;
                }

                tablaDetalle
                    .rows((idx, data) => !fallidos.has(legajoFila(data)))
                    .remove();
                tablaDetalle.rows().every(function () {
                    $(this.node())
                        .addClass("table-danger")
                        .attr("title", fallidos.get(legajoFila(this.data())));
                });
                tablaDetalle.draw(false);

                Swal.fire({
                    icon: response.procesados > 0 ? "warning" : "error",
                    title:
                        response.procesados > 0
                            ? "Proceso con observaciones"
                            : "No se registró ninguna novedad",
                    html:
                        `<p>${response.procesados} de ${response.total} registradas. ` +
                        `Las filas con error quedaron en la tabla para corregir:</p>` +
                        listaHtml(
                            [...fallidos].map(([l, m]) => `Legajo ${l}: ${m}`),
                        ),
                    confirmButtonColor: "#00b18d",
                });
            },
            error: function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    const msgs = Object.values(xhr.responseJSON.errors).flat();
                    Swal.fire({
                        icon: "warning",
                        title: "Datos inválidos",
                        html: listaHtml(msgs),
                    });
                    return;
                }
                if (xhr.status === 0) {
                    Swal.fire(
                        "Error",
                        "No se pudo conectar con el servidor",
                        "error",
                    );
                    return;
                }
                console.error(xhr.responseJSON || xhr.responseText);
                Swal.fire(
                    "Error " + xhr.status,
                    xhr.responseJSON?.message || "Error interno del servidor",
                    "error",
                );
            },
        });
    });
});

function cerrarModalSeleccionColab() {
    $("#modalSeleccionColab").modal("hide");
    $("#modalCargaMasivaNovedad").modal("show");
}

$("#btnAbrirSeleccionColabs").on("click", function () {
    $("#modalCargaMasivaNovedad").modal("hide");
    $("#modalSeleccionColab").modal("show");
});

$("#btnHabilitarEdicion").on("click", function () {
    $("#formDetalleNovedad .editable")
        .prop("readonly", false)
        .prop("disabled", false);

    if (USER_ROLE === "Administrador/a") {
        $("#inputNovedad").prop("disabled", false).trigger("change");
    } else {
        $("#inputNovedad").prop("disabled", true).trigger("change");
    }

    $("#inputValor").on("focus", function () {
        let valor = $(this).val();
        if (valor) {
            let limpio = valor.replace(/[\$\s\.]/g, "");
            limpio = limpio.split(",")[0];
            $(this).val(limpio);
            setTimeout(() => {
                $(this).select();
            }, 50);
        }
    });

    $("#btnGuardarCambios").removeClass("d-none");
    $(this).addClass("d-none");
});

$("#btnGuardarCambios").on("click", function () {
    const data = {
        idRegistro: $("#inputRegistro").val(),
        fechaDesde: $("#inputFechaDesde").val(),
        fechaHasta: $("#inputFechaHasta").val(),
        duracion: $("#inputValor").val(),
        descripcion: $("#inputDescripcion").val(),
        nAtencion: $("#inputNumAtencion").val(),
        paciente: $("#inputPacienteAtencion").val(),
        concepto: $("#inputConcepto").val(),
        cuotas: $("#inputCuotas").val(),
        annio: $("#inputAnnioVacaciones").val(),
        idNovedad: $("#inputIdNovedad").val(),
        fechaAplicacion: $("#inputFechaAplicacion").val(),
    };

    console.log(data);

    $.ajax({
        url: "/rrhh/novedades/actualizar",
        type: "POST",
        data: data,
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },

        success: function (response) {
            if (response.success) {
                Swal.fire({
                    icon: "success",
                    title: "Correcto",
                    text: response.mensaje,
                });

                $("#formDetalleNovedad .editable")
                    .prop("readonly", true)
                    .prop("disabled", true);

                $("#btnGuardarCambios").addClass("d-none");
                $("#btnHabilitarEdicion").removeClass("d-none");
                $("#inputNovedad").val(null).trigger("change");
                $("#inputNovedad").prop("disabled", true).trigger("change");
                cerrarModalDetalleNovedad();
                tablaControl.ajax.reload(null, false);
            } else {
                Swal.fire("Atención", response.mensaje, "warning");
            }
        },

        error: function (xhr) {
            console.error(xhr.responseText);

            Swal.fire("Error", "No se pudo actualizar la novedad", "error");
        },
    });
});

//NUEVO FORMATO DE CARGA
function calcularDias(fechaDesde, fechaHasta) {
    if (!fechaDesde || !fechaHasta) return "";

    const fDesde = new Date(fechaDesde);
    const fHasta = new Date(fechaHasta);

    if (fHasta < fDesde) return "";

    const diffTime = fHasta - fDesde;
    const diffDias = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

    return diffDias;
}

function calcularValorFila(row) {
    const fechaDesde = row.find("input[name='fechaDesde[]']").val();
    const fechaHasta = row.find("input[name='fechaHasta[]']").val();
    let tipo = row.find("input[name='tipo_valor[]']").val();

    console.log("tipo raw:", tipo);

    if (tipo) {
        tipo = tipo.toString().trim().toUpperCase();
    }

    console.log("tipo normalizado:", tipo);

    const inputValor = row.find("input[name='valor[]']");

    // Reset básico
    inputValor.css("text-align", "left");

    if (!fechaDesde || !fechaHasta || !tipo) {
        console.warn("Faltan datos para calcular");
        return;
    }

    const dias = calcularDias(fechaDesde, fechaHasta);

    let valor = "";

    if (tipo === "DÍAS") {
        valor = dias;
        inputValor.val(valor);
    } else if (tipo === "HORAS") {
        valor = dias * 8;
        inputValor.val(valor);
    } else if (tipo === "PESOS") {
        // 🔥 modo moneda
        inputValor.css("text-align", "right");
        inputValor.val(""); // ingreso manual
    } else {
        console.warn("Tipo no reconocido:", tipo);
    }

    console.log("valor calculado:", valor);
}

$(document).ready(function () {
    $.ajax({
        url: "/rrhh/novedades/selector",
        type: "GET",
        dataType: "json",
        success: function (data) {
            novedadesSelect = data;
            console.log("novedadesSelect:", data);
        },
        error: function (err) {
            console.error("Error al cargar novedades:", err);
        },
    });
});

function inicializarSelect2Fila() {
    let select = $("#tablaNovedades tbody tr:last .selectNovedadRow");

    select.select2({
        data: novedadesSelect,
        placeholder: "Seleccione una novedad",
        allowClear: true,
        width: "100%",
        dropdownParent: $("#modalRegNovedadColaborador"),
    });
}

// Agregar fila
$(document).on("click", "#btnAgregarNovedad", function () {
    let filaHtml = `
    <tr>
        <td>
            <select class="form-select selectNovedadRow" name="idNovedad[]">
                <option value="">Seleccionar</option>
            </select>
        </td>
        <td>
            <input type="text" class="form-control codigoFinnegans" readonly>
        </td>
        <td>
            <input type="text" class="form-control fechaDesde" name="fechaDesde[]" placeHolder="Ingrese fecha desde">
        </td>
        <td>
            <input type="text" class="form-control fechaHasta" name="fechaHasta[]" placeHolder="Ingrese fecha hasta">
        </td>
        <td>
            <input type="text" class="form-control" name="valor[]">
        </td>
        <td>
            <input type="text" class="form-control" name="descripcion[]">
        </td>
        <td class="d-none">
            <input type="text" class="form-control" name="tipo_valor[]">
        </td>
        <td>
            <button type="button" class="btn btn-danger btnEliminarRow">
                <i class="fa-solid fa-trash"></i>
            </button>
        </td>
    </tr>
    `;

    // 👉 insertar HTML
    $("#tablaNovedades tbody").append(filaHtml);

    // 👉 agarrar la fila REAL (igual que .node())
    let fila = $("#tablaNovedades tbody tr").last();

    // 👉 ahora sí funciona
    flatpickr(fila.find(".fechaDesde")[0], {
        locale: "es",
        altInput: true,
        altFormat: "d/m/Y",
        dateFormat: "Y-m-d",
        onChange: function () {
            calcularValorFila(fila);
        },
    });

    flatpickr(fila.find(".fechaHasta")[0], {
        locale: "es",
        altInput: true,
        altFormat: "d/m/Y",
        dateFormat: "Y-m-d",
        onChange: function () {
            calcularValorFila(fila);
        },
    });

    inicializarSelect2Fila(fila);
});

$(document).on("select2:select", ".selectNovedadRow", function (e) {
    const row = $(this).closest("tr");
    const data = e.params.data;
    console.log("data:", data);
    row.find(".codigoFinnegans").val(data.codigo || "");
    let tipo = data.tipo_valor || data.valor;
    row.find("input[name='tipo_valor[]']").val(tipo);
    console.log("tipo detectado:", tipo);
    calcularValorFila(row);
});

$(document).on(
    "change",
    "input[name='fechaDesde[]'], input[name='fechaHasta[]']",
    function () {
        let row = $(this).closest("tr");
        calcularValorFila(row);
    },
);

$(document).on("focus", "input[name='valor[]']", function () {
    const row = $(this).closest("tr");
    let tipo = row.find("input[name='tipo_valor[]']").val();

    if (tipo) {
        tipo = tipo.toString().trim().toUpperCase();
    }

    if (tipo === "PESOS") {
        $(this).val(""); // limpia para edición
    }
});

$(document).on("blur", "input[name='valor[]']", function () {
    const row = $(this).closest("tr");
    let tipo = row.find("input[name='tipo_valor[]']").val();

    if (tipo) {
        tipo = tipo.toString().trim().toUpperCase();
    }

    if (tipo === "PESOS") {
        let valor = $(this).val();

        // Limpiar posibles símbolos antes de parsear
        valor = valor.replace(/[^\d.-]/g, "");

        if (valor !== "") {
            $(this).val(formatearPesos(parseFloat(valor)));
        }
    }
});

$(document).on("click", ".btnEliminarRow", function () {
    $(this).closest("tr").remove();
});

$(document).ready(function () {
    const $select = $("#inputNovedad");

    $.ajax({
        url: "/rrhh/novedades/selector",
        type: "GET",
        dataType: "json",
        success: function (data) {
            $select.select2({
                data: data,
                placeholder: "Seleccione una novedad",
                allowClear: true,
                width: "100%",
                dropdownParent: $("#modalDetalleNovedad"),
            });
        },
        error: function (err) {
            console.error("Error al cargar novedades:", err);
        },
    });

    // Event handler para capturar el código
    $select.on("select2:select", function (e) {
        const data = e.params.data;
        console.log("Seleccionado:", data);

        const novedad = data;
        $("#inputCodigo").val(novedad.codigo || "");
        $("#inputIdNovedad").val(data.id);
    });
});
