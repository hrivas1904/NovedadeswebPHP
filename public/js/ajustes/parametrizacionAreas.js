let tablaArea = null;

const CAMPOS_EDITABLES_AREA = {
    nombre: 1,
    estado: 2,
};

function cargarTablaAreas() {
    if ($.fn.dataTable.isDataTable("#tb_areas")) {
        tablaArea = $("#tb_areas").DataTable();
        tablaArea.ajax.reload(null, false);
        return;
    }

    tablaArea = $("#tb_areas").DataTable({
        ajax: {
            url: "/rrhh/areas/lista",
            type: "GET",
            dataSrc: "",
        },

        columns: [
            {
                data: "id_area",
                className: "text-start",
            },
            {
                data: "nombre",
                className: "text-start",

                render: function (data, type, row) {
                    if (type !== "display") {
                        return data;
                    }

                    const nombre = $("<div>")
                        .text(data ?? "")
                        .html()
                        .replace(/"/g, "&quot;");

                    return `
                        <input
                            type="text"
                            class="form-control inputNombreTabla editarCampoArea"
                            data-id="${row.id_area}"
                            data-campo="nombre"
                            maxlength="200"
                            value="${nombre}">
                    `;
                },
            },
            {
                data: "estado",
                className: "text-center",
                orderable: false,

                render: function (data, type, row) {
                    if (type !== "display") {
                        return data;
                    }

                    const checked = Number(data) === 1 ? "checked" : "";

                    return `
                        <div class="form-check form-switch d-flex justify-content-center m-0">
                            <input
                                class="form-check-input editarCampoArea"
                                type="checkbox"
                                role="switch"
                                data-id="${row.id_area}"
                                data-campo="estado"
                                aria-label="Estado del área"
                                ${checked}>
                        </div>
                    `;
                },
            },
        ],

        paging: false,
        language: {
            url: "/js/es-ES.json",
        },
        autoWidth: false,
        scrollX: false,
        scrollY: "58vh",
        info: false,
        searching: false,
        scrollCollapse: true,
    });

    $(document)
        .off("click.seleccionarArea", "#tb_areas tbody tr")
        .on("click.seleccionarArea", "#tb_areas tbody tr", function (e) {
            if ($(e.target).closest(".editarCampoArea, .form-switch").length) {
                return;
            }

            const rowData = tablaArea.row(this).data();

            if (!rowData) return;

            cargarServiciosAreaSeleccionada(rowData.id_area, rowData.nombre);

            cargarTurnosAreaSeleccionada(rowData.id_area, rowData.nombre);

            cargarFuncionesAreaSeleccionada(rowData.id_area, rowData.nombre);
        });
}

/* =========================================================
   CREAR ÁREA
========================================================= */

$(document)
    .off("submit.crearArea", "#formNuevaArea")
    .on("submit.crearArea", "#formNuevaArea", function (e) {
        e.preventDefault();

        const formData = $(this).serialize();

        $.ajax({
            url: "/rrhh/areas/crear",
            method: "POST",
            data: formData,

            success: function (response) {
                if (response.codigo === 1) {
                    Swal.fire({
                        icon: "success",
                        title: "Éxito",
                        text: response.message,
                        confirmButtonColor: "#1DAC8A",
                    });

                    $("#formNuevaArea")[0].reset();
                    $("#tb_areas").DataTable().ajax.reload();
                } else if (response.codigo === 0) {
                    Swal.fire({
                        icon: "warning",
                        title: "Atención",
                        text: response.message,
                        confirmButtonColor: "#1DAC8A",
                    });
                }
            },

            error: function () {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "Ocurrió un error inesperado.",
                    confirmButtonColor: "#1DAC8A",
                });
            },
        });
    });

/* =========================================================
   EDITAR ÁREA DESDE MODAL
========================================================= */

$(document)
    .off("click.editarAreaModal", "#btnEditarArea")
    .on("click.editarAreaModal", "#btnEditarArea", function () {
        const idArea = $("#idAreaEdit").val();
        const nombre = $("#nombreAreaEdit").val();

        $.ajax({
            url: "/rrhh/parametrizacion/editarArea",
            type: "POST",

            data: {
                idArea: idArea,
                nombre: nombre,
                _token: $('meta[name="csrf-token"]').attr("content"),
            },

            success: function (res) {
                if (res.success) {
                    Swal.fire({
                        title: "Éxito",
                        text: "Área actualizada correctamente.",
                        icon: "success",
                        buttonsStyling: false,
                        customClass: {
                            confirmButton: "btn btn-primary",
                        },
                    }).then(() => {
                        $("#modalEdicionArea").modal("hide");
                        $("#tb_areas").DataTable().ajax.reload();
                    });
                }
            },

            error: function () {
                Swal.fire({
                    title: "Error",
                    text: "No se pudo actualizar el área.",
                    icon: "error",
                    buttonsStyling: false,
                    customClass: {
                        confirmButton: "btn btn-primary",
                    },
                });
            },
        });
    });

/* =========================================================
   ELIMINAR ÁREA
========================================================= */

$(document)
    .off("click.eliminarArea", "#btnEliminarArea")
    .on("click.eliminarArea", "#btnEliminarArea", function () {
        const idArea = $("#idAreaEdit").val();

        Swal.fire({
            title: "¿Eliminar área?",
            text: "Esta acción no se puede deshacer",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Aceptar",
            cancelButtonText: "Cancelar",

            customClass: {
                confirmButton: "btn btn-primary me-auto",
                cancelButton: "btn btn-secondary",
            },

            buttonsStyling: false,
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: "/rrhh/areas/" + idArea,
                type: "POST",

                headers: {
                    "X-HTTP-Method-Override": "DELETE",
                    "X-Requested-With": "XMLHttpRequest",
                },

                data: {
                    _token: $('meta[name="csrf-token"]').attr("content"),
                    _method: "DELETE",
                },

                success: function (data) {
                    if (data.success) {
                        Swal.fire({
                            title: "Operación exitosa",
                            text: data.mensaje,
                            icon: "success",

                            customClass: {
                                confirmButton: "btn btn-primary",
                                cancelButton: "btn btn-secondary",
                            },

                            buttonsStyling: false,
                        });

                        $("#modalEdicionArea").modal("hide");
                        $("#tb_areas").DataTable().ajax.reload();
                    } else {
                        Swal.fire({
                            title: "Error",
                            text: data.mensaje,
                            icon: "error",

                            customClass: {
                                confirmButton: "btn btn-primary",
                            },

                            buttonsStyling: false,
                        });
                    }
                },

                error: function (xhr) {
                    if (xhr.status === 401 || xhr.status === 419) {
                        Swal.fire(
                            "Sesión expirada",
                            "Recargá la página",
                            "warning",
                        ).then(() => location.reload());
                    } else {
                        Swal.fire({
                            title: "Error",
                            text: "Error del servidor",
                            icon: "error",

                            customClass: {
                                confirmButton: "btn btn-primary",
                                cancelButton: "btn btn-secondary",
                            },

                            buttonsStyling: false,
                        });
                    }
                },
            });
        });
    });

/* =========================================================
   EVENTO DE EDICIÓN INDEPENDIENTE
========================================================= */

$(document)
    .off("change.editarArea", "#tb_areas .editarCampoArea")
    .on("change.editarArea", "#tb_areas .editarCampoArea", function () {
        console.log("[AREAS] Evento change detectado");

        const $elemento = $(this);
        const idArea = Number($elemento.data("id"));
        const campo = $elemento.data("campo");

        if (!tablaArea || !$.fn.dataTable.isDataTable("#tb_areas")) {
            console.warn("[AREAS] DataTable aún no inicializado");
            return;
        }

        if (
            !Number.isInteger(idArea) ||
            idArea <= 0 ||
            !Object.prototype.hasOwnProperty.call(CAMPOS_EDITABLES_AREA, campo)
        ) {
            console.error("[AREAS] Identificador o campo inválido", {
                idArea,
                campo,
            });

            return;
        }

        const fila = tablaArea.row($elemento.closest("tr"));
        const rowData = fila.data();

        console.log("[AREAS] Datos de la fila:", rowData);

        if (!rowData || Number(rowData.id_area) !== idArea) {
            console.warn("[AREAS] No se encontraron los datos del área");
            return;
        }

        const valorAnterior = rowData[campo];

        const valor =
            campo === "estado"
                ? Number($elemento.is(":checked"))
                : $elemento.val().trim();

        console.log("[AREAS] Datos de actualización:", {
            idArea,
            campo,
            valor,
            valorAnterior,
        });

        /*
         * Validar nombre vacío.
         */

        if (campo === "nombre" && valor === "") {
            console.warn("[AREAS] El nombre no puede estar vacío");

            restaurarCampoArea($elemento, campo, valorAnterior);

            Swal.fire({
                icon: "warning",
                title: "Atención",
                text: "El nombre del área no puede estar vacío.",
                confirmButtonColor: "#1DAC8A",
            });

            return;
        }

        /*
         * Evitar peticiones innecesarias.
         */

        if (String(valor) === String(valorAnterior)) {
            restaurarCampoArea($elemento, campo, valorAnterior);

            console.log("[AREAS] El valor no fue modificado");

            return;
        }

        actualizarCampoArea(idArea, campo, valor, valorAnterior, $elemento);
    });

/* =========================================================
   CONFIRMAR EDICIÓN DE NOMBRE CON ENTER
========================================================= */

$(document)
    .off(
        "keydown.editarNombreArea",
        '#tb_areas .editarCampoArea[data-campo="nombre"]',
    )
    .on(
        "keydown.editarNombreArea",
        '#tb_areas .editarCampoArea[data-campo="nombre"]',
        function (e) {
            if (e.key === "Enter" && !e.isComposing) {
                e.preventDefault();
                this.blur();
            }
        },
    );

/* =========================================================
   ACTUALIZAR CAMPO DEL ÁREA
========================================================= */

function actualizarCampoArea(idArea, campo, valor, valorAnterior, $elemento) {
    $elemento.prop("disabled", true);

    $.ajax({
        url: "/rrhh/areas/actualizarCampo",
        type: "POST",
        dataType: "json",

        data: {
            _token: $('meta[name="csrf-token"]').attr("content"),
            id_area: idArea,
            campo: campo,
            valor: valor,
        },

        beforeSend: function () {
            console.log("[AREAS] Enviando petición AJAX", {
                idArea,
                campo,
                valor,
            });
        },

        success: function (res) {
            console.log("[AREAS] Respuesta del servidor:", res);

            if (!res.success) {
                restaurarCampoArea($elemento, campo, valorAnterior);

                Swal.fire({
                    icon: "warning",
                    title: "Atención",
                    text: res.message || "No se pudo actualizar el área.",
                    confirmButtonColor: "#1DAC8A",
                });

                return;
            }

            /*
             * Buscar nuevamente la fila por ID.
             */

            if (tablaArea && $.fn.dataTable.isDataTable("#tb_areas")) {
                const filaActual = tablaArea.row(function (idx, data) {
                    return Number(data.id_area) === idArea;
                });

                if (filaActual.any()) {
                    /*
                     * Actualizar únicamente la celda modificada.
                     */

                    tablaArea
                        .cell(filaActual.index(), CAMPOS_EDITABLES_AREA[campo])
                        .data(valor);
                } else {
                    console.warn(
                        "[AREAS] El área ya no está en la tabla",
                        idArea,
                    );
                }
            }

            console.log("[AREAS] Campo actualizado correctamente:", campo);
        },

        error: function (xhr) {
            restaurarCampoArea($elemento, campo, valorAnterior);

            console.error("[AREAS] Código HTTP:", xhr.status);
            console.error("[AREAS] Respuesta:", xhr.responseText);

            Swal.fire({
                icon: "error",
                title: "Error",

                text:
                    xhr.responseJSON?.errors?.valor?.[0] ||
                    xhr.responseJSON?.message ||
                    "No se pudo actualizar el área.",

                confirmButtonColor: "#1DAC8A",
            });
        },

        complete: function () {
            $elemento.prop("disabled", false);

            console.log("[AREAS] Petición finalizada");
        },
    });
}

/* =========================================================
   RESTAURAR VALOR ANTERIOR
========================================================= */

function restaurarCampoArea($elemento, campo, valorAnterior) {
    if (campo === "estado") {
        $elemento.prop("checked", Number(valorAnterior) === 1);
    } else {
        $elemento.val(valorAnterior ?? "");
    }
}
