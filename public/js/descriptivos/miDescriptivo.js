/* =====================================================================
   HP3C · RRHH · Mi descriptivo (vista del colaborador)
   Un colaborador puede tener más de un puesto: si tiene varios, arriba
   se muestra un botón por puesto con su estado y se ve uno a la vez.
   ===================================================================== */
let idMiDescriptivo = null; // descriptivo que se está viendo (para aceptar)
let idPuestoTramoMio = null; // puesto seleccionado (puestosxtramos.id)

// ajusta el alto del textarea a su contenido
function ajustarAlto(el) {
    el.style.height = "auto";
    el.style.height = el.scrollHeight + 2 + "px";
}

function pintarCompetenciasMias($lista, items) {
    $lista.empty();
    if (!items.length) {
        $lista.append(
            $('<div class="list-group-item text-muted fst-italic">').text(
                "Sin competencias",
            ),
        );
        return;
    }
    items.forEach(function (c) {
        const $item = $('<div class="list-group-item">').append(
            $('<div class="fw-semibold">').text(c.nombre),
        );
        if (c.descripcion && c.descripcion !== "A definir.") {
            $item.append($('<small class="text-muted">').text(c.descripcion));
        }
        $lista.append($item);
    });
}

// botones de puestos (solo si tiene más de uno)
function pintarPuestosMios(puestos, seleccionado) {
    const $div = $("#divPuestosMiDescriptivo").empty();

    if (!puestos || puestos.length < 2) {
        $div.addClass("d-none");
        return;
    }

    const badges = {
        PENDIENTE:
            '<span class="badge bg-warning text-dark ms-2">Pendiente</span>',
        ACEPTADO: '<span class="badge bg-success ms-2">Aceptado</span>',
        SIN_DESCRIPTIVO:
            '<span class="badge bg-secondary ms-2">Sin descriptivo</span>',
    };

    puestos.forEach(function (p) {
        const activo = String(p.id_puesto_tramo) === String(seleccionado);
        const $btn = $(
            '<button type="button" class="btn btn-sm btn-puesto-mio">',
        )
            .addClass(activo ? "btn-primary" : "btn-outline-primary")
            .attr("data-id", p.id_puesto_tramo)
            .text(p.puesto)
            .append(badges[p.situacion] || "");
        $div.append($btn);
    });

    $div.removeClass("d-none");
}

function cargarMiDescriptivo(idPuestoTramo) {
    $.ajax({
        url: "/rrhh/descriptivos/mi-descriptivo/datos",
        type: "GET",
        dataType: "json",
        data: idPuestoTramo ? { id_puesto_tramo: idPuestoTramo } : {},
        success: function (res) {
            idPuestoTramoMio = res.id_puesto_tramo || null;
            idMiDescriptivo = null;
            pintarPuestosMios(res.puestos, idPuestoTramoMio);

            const avisos = {
                SIN_VINCULO:
                    "No tenés un vínculo vigente en relación de dependencia.",
                SIN_PUESTO:
                    "Todavía no tenés un puesto asignado. Consultá con RRHH.",
                SIN_DESCRIPTIVO:
                    "Este puesto todavía no tiene un descriptivo publicado.",
            };

            if (avisos[res.situacion] || !res.data) {
                $("#lblNombreRolDescriptivo").text(res.puesto || "");
                $("#divEstadoMiDescriptivo").html(
                    $('<div class="alert alert-secondary mb-0">').text(
                        avisos[res.situacion] ||
                            "No se encontró tu descriptivo.",
                    ),
                );
                $("#divContenidoMiDescriptivo").addClass("d-none");
                $("#divAceptarMiDescriptivo").addClass("d-none");
                return;
            }

            const d = res.data;
            idMiDescriptivo = d.id;
            $("#lblNombreRolDescriptivo").text(
                d.nombre_puesto + " · versión " + d.version,
            );

            const campos = {
                inputArea: d.area,
                inputSector: d.servicio,
                inputReporta: d.reporta_a,
                inputSupervisor: d.supervisor_directo,
                inputSupervisa: d.supervisa_a,
                inputProposito: d.proposito_puesto,
                inputTareas: d.tareas,
                inputRelInternas: d.relaciones_internas,
                inputRelExternas: d.relaciones_externas,
                inputFormacion: d.formacion,
                inputExperiencia: d.experiencia,
                inputConocimientos: d.conocimientos,
                inputCapacitacion: d.capacitacion_continua,
                inputNormas: d.normas_calidad,
                inputCompromiso: d.compromiso_ambiental,
                inputSeguridadSalud: d.seguridad_salud_ocupacional,
                inputEtica: d.etica_confidencialidad,
                inputContribucion: d.contribucion,
            };
            $.each(campos, function (id, valor) {
                $("#" + id)
                    .val(valor || "")
                    .attr("placeholder", "Sin completar");
            });

            const comp = res.competencias || [];
            pintarCompetenciasMias(
                $("#listaMiCompGenericas"),
                comp.filter((c) => c.tipo === "ORGANIZACIONAL"),
            );
            pintarCompetenciasMias(
                $("#listaMiCompEspecificas"),
                comp.filter((c) => c.tipo === "FUNCIONAL"),
            );

            $("#divContenidoMiDescriptivo").removeClass("d-none");
            $(".texto-descriptivo").each(function () {
                ajustarAlto(this);
            });

            if (res.situacion === "ACEPTADO") {
                const [fecha, hora] = String(res.signed_at).split(/[ T]/);
                const [a, m, dd] = fecha.split("-");
                $("#divEstadoMiDescriptivo").html(
                    $('<div class="alert alert-success mb-0">')
                        .html('<i class="fa-solid fa-circle-check me-2"></i>')
                        .append(
                            document.createTextNode(
                                `Aceptaste este descriptivo el ${dd}/${m}/${a} a las ${(hora || "").substring(0, 5)}.`,
                            ),
                        ),
                );
                $("#divAceptarMiDescriptivo").addClass("d-none");
            } else {
                $("#divEstadoMiDescriptivo").html(
                    $('<div class="alert alert-warning mb-0">')
                        .html(
                            '<i class="fa-solid fa-triangle-exclamation me-2"></i>',
                        )
                        .append(
                            document.createTextNode(
                                "Tenés este descriptivo pendiente de aceptación. Leelo completo y confirmá al final de la página.",
                            ),
                        ),
                );
                $("#divAceptarMiDescriptivo").removeClass("d-none");
            }
        },
        error: function () {
            Swal.fire("Error", "No se pudo cargar tu descriptivo.", "error");
        },
    });
}

// cambiar de puesto
$(document).on("click", ".btn-puesto-mio", function () {
    const id = $(this).data("id");
    if (String(id) === String(idPuestoTramoMio)) return;
    cargarMiDescriptivo(id);
    window.scrollTo({ top: 0, behavior: "smooth" });
});

$(document).on("click", "#btnAceptarMiDescriptivo", function () {
    if (!idMiDescriptivo) return;

    Swal.fire({
        title: "Aceptar descriptivo de puesto",
        text: "Confirmás que leíste tu descriptivo y estás de acuerdo con su contenido.",
        icon: "question",
        input: "checkbox",
        inputValue: 0,
        inputPlaceholder: "Leí el descriptivo completo",
        inputValidator: (v) =>
            !v ? "Marcá la casilla para confirmar" : undefined,
        showCancelButton: true,
        confirmButtonText: "Aceptar",
        cancelButtonText: "Cancelar",
    }).then(function (r) {
        if (!r.isConfirmed) return;

        const $btn = $("#btnAceptarMiDescriptivo").prop("disabled", true);

        $.ajax({
            url: "/rrhh/descriptivos/mi-descriptivo/aceptar",
            type: "POST",
            dataType: "json",
            data: {
                idDescriptivo: idMiDescriptivo,
                _token: $('meta[name="csrf-token"]').attr("content"),
            },
            success: function (res) {
                Swal.fire({
                    icon: "success",
                    title: res.message,
                    timer: 1800,
                    showConfirmButton: false,
                });
                cargarMiDescriptivo(idPuestoTramoMio); // se queda en el mismo puesto
            },
            error: function (xhr) {
                Swal.fire(
                    "Error",
                    (xhr.responseJSON || {}).message ||
                        "No se pudo registrar la aceptación.",
                    "error",
                );
            },
            complete: function () {
                $btn.prop("disabled", false);
            },
        });
    });
});

$(window).on("resize", function () {
    $(".texto-descriptivo").each(function () {
        ajustarAlto(this);
    });
});

$(document).ready(function () {
    cargarMiDescriptivo();
});
