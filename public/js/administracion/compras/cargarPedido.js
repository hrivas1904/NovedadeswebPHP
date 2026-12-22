document.getElementById("fFecha").value = new Date().toISOString().slice(0, 10);

$(function () {
    cargarCentrosCosto($("#cmbCentroCosto"), null);
    cargarProveedores($("#cmbProveedor"), null);
    cargarProductos(function () {
        agregarLinea();
    });
});

function cargarCentrosCosto(
    selectorCentroCosto,
    contenedorPadre,
    valorSeleccionado = null,
) {
    $.ajax({
        url: "/administracion/compras/centros-costo/listar",
        type: "GET",
        dataType: "json",

        success: function (response) {
            let combo = selectorCentroCosto;

            combo.empty();

            combo.append(
                '<option value="">Seleccione un centro de costo...</option>',
            );

            $.each(response, function (i, item) {
                combo.append(`
                    <option value="${item.id}">
                        ${item.codigo} - ${item.nombre}
                    </option>
                `);
            });

            combo.select2({
                placeholder: "Seleccione un centro de costo...",
                width: "100%",
                dropdownParent: contenedorPadre,
            });

            if (valorSeleccionado) {
                combo.val(valorSeleccionado).trigger("change");
            }
        },

        error: function () {
            Swal.fire(
                "Error",
                "No fue posible cargar los centros de costo.",
                "error",
            );
        },
    });
}

function cargarProveedores(
    selectorProveedor,
    contenedorPadre,
    valorSeleccionado = null,
) {
    $.ajax({
        url: "/administracion/compras/proveedores/listar",
        type: "GET",
        dataType: "json",

        success: function (response) {
            let combo = selectorProveedor;

            combo.empty();

            combo.append(
                '<option value="">Seleccione un proveedor...</option>',
            );

            $.each(response, function (i, item) {
                combo.append(`
                    <option value="${item.id}">
                        ${item.nombre}
                    </option>
                `);
            });

            combo.select2({
                placeholder: "Seleccione un proveedor...",
                allowClear: true,
                width: "100%",
                dropdownParent: contenedorPadre,
            });

            if (valorSeleccionado) {
                combo.val(valorSeleccionado).trigger("change");
            }
        },

        error: function () {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "No fue posible cargar los proveedores.",
            });
        },
    });
}

let PRODUCTOS = [];

function cargarProductos(callback = null) {
    if (cargarProductos.productos?.length > 0) {
        if (typeof callback === "function") {
            callback(cargarProductos.productos);
        }
        return;
    }

    $.ajax({
        url: "/administracion/compras/productos/listar",
        type: "GET",
        dataType: "json",

        success: function (response) {
            cargarProductos.productos = response;

            if (typeof callback === "function") {
                callback(response);
            }
        },

        error: function (xhr) {
            console.error(xhr.responseText);

            Swal.fire({
                icon: "error",
                title: "Error",
                text: "No se pudieron cargar los productos.",
            });
        },
    });
}

cargarProductos.productos = [];

function inicializarSelectProducto(
    selectorProducto,
    contenedorPadre = null,
    valorSeleccionado = null,
) {
    cargarProductos(function (productos) {
        const select = $(selectorProducto);
        if (select.hasClass("select2-hidden-accessible")) {
            select.select2("destroy");
        }

        select.empty();
        select.append('<option value=""></option>');

        productos.forEach(function (item) {
            select.append(`
                <option value="${item.id}">
                    ${item.nombre}
                </option>
            `);
        });

        const config = {
            placeholder: "Seleccione un producto...",
            allowClear: true,
            width: "100%",
        };

        if (contenedorPadre) {
            config.dropdownParent = $(contenedorPadre);
        }

        select.select2(config);

        if (valorSeleccionado !== null && valorSeleccionado !== undefined) {
            select.val(String(valorSeleccionado)).trigger("change.select2");
        }
    });
}

function setPrioridad(valor) {
    document.getElementById("fPrioridad").value = valor;

    document
        .querySelectorAll("#prioridadGroup .prioridad-btn")
        .forEach((btn) => {
            btn.classList.toggle("active", btn.dataset.val === valor);
        });
}

let lineaSeq = 0;

function agregarLinea(prefill = null) {
    lineaSeq++;

    const id = "ln" + lineaSeq;

    const tr = document.createElement("tr");
    tr.id = id;

    tr.innerHTML = `
        <td class="ps-4">
            <select
                id="producto_${id}"
                class="form-select form-select-sm">
            </select>
        </td>

        <td>
            <input type="text"
                class="form-control form-control-sm descripcion-item"
                id="desc_${id}"
                data-editado-manualmente="false">
        </td>

        <td>
            <input type="number"
                class="form-control form-control-sm"
                id="cant_${id}"
                value="1">
        </td>

        <td>
            <input type="number"
                class="form-control form-control-sm"
                id="precio_${id}">
        </td>

        <td class="text-center">
            <button
                type="button"
                class="btn btn-sm btn-outline-danger"
                onclick="quitarLinea('${id}')">

                <i class="fa-solid fa-trash"></i>
            </button>
        </td>
    `;

    document.getElementById("lineasBody").appendChild(tr);

    const select = $("#producto_" + id);

    const modalPadre = select.closest(".modal");

    inicializarSelectProducto(
        select,
        modalPadre.length ? modalPadre : null,
        prefill?.producto_id ?? null,
    );

    select.on("change", function () {
        const descripcionItem = $("#desc_" + id);
        const descripcionGeneral = $("#fDescripcion").val().trim();

        if (
            descripcionItem.val().trim() === "" &&
            descripcionItem.attr("data-editado-manualmente") !== "true"
        ) {
            descripcionItem.val(descripcionGeneral);
        }
    });

    if (prefill) {
        $("#desc_" + id).val(prefill.desc || "");
        $("#cant_" + id).val(prefill.cant ?? 1);
        $("#precio_" + id).val(prefill.precio ?? "");
    }
}

function quitarLinea(id) {
    const tr = document.getElementById(id);
    if (tr) tr.remove();
}

function leerLineas() {
    const out = [];
    document.querySelectorAll("#lineasBody tr").forEach((tr) => {
        const id = tr.id;
        const producto_id = $("#producto_" + id).val();
        const descripcion = $("#desc_" + id)
            .val()
            .trim();
        const cantidad = parseFloat($("#cant_" + id).val());
        const precioRaw = $("#precio_" + id)
            .val()
            .trim();
        const precio = precioRaw === "" ? "" : parseFloat(precioRaw); // string vacío, no null
        if (!producto_id) return;
        out.push({
            producto_id: producto_id,
            descripcion_item: descripcion,
            cantidad: cantidad,
            precio: precio,
        });
    });
    return out;
}

let archivosSeleccionados = []; // File[] reales, para mandar en el FormData

const TIPOS_PERMITIDOS = [
    ".pdf",
    ".jpg",
    ".jpeg",
    ".png",
    ".webp",
    ".xlsx",
    ".xls",
    ".doc",
    ".docx",
];
const TAMANIO_MAX = 3 * 1024 * 1024; // 3 MB

function onAdjuntosSeleccionados(event) {
    const nuevos = Array.from(event.target.files);

    nuevos.forEach((file) => {
        const ext = "." + file.name.split(".").pop().toLowerCase();

        if (!TIPOS_PERMITIDOS.includes(ext)) {
            Swal.fire(
                "Atención",
                `"${file.name}" no es un tipo de archivo permitido.`,
                "warning",
            );
            return;
        }
        if (file.size > TAMANIO_MAX) {
            Swal.fire(
                "Atención",
                `"${file.name}" supera los 3 MB permitidos.`,
                "warning",
            );
            return;
        }
        archivosSeleccionados.push(file);
    });

    event.target.value = ""; // permite volver a elegir el mismo archivo si lo saca y lo re-agrega
    renderAdjuntosList();
}

function quitarAdjunto(index) {
    archivosSeleccionados.splice(index, 1);
    renderAdjuntosList();
}

function renderAdjuntosList() {
    const cont = document.getElementById("adjuntosList");
    cont.innerHTML = "";

    archivosSeleccionados.forEach((file, i) => {
        const kb = (file.size / 1024).toFixed(0);
        const div = document.createElement("div");
        div.className =
            "d-flex align-items-center justify-content-between border rounded px-2 py-1 mb-1";
        div.innerHTML = `
      <span class="text-truncate" style="max-width: 80%;">
        <i class="fa-regular fa-file me-1"></i>${file.name} <small class="text-muted">(${kb} KB)</small>
      </span>
      <button type="button" class="btn btn-sm btn-outline-danger" onclick="quitarAdjunto(${i})">
        <i class="fa-solid fa-xmark"></i>
      </button>
    `;
        cont.appendChild(div);
    });
}

// Evita el doble envío: mientras se registra un pedido, el botón queda bloqueado
let enviandoPedido = false;
const HTML_BTN_ENVIAR_PEDIDO =
    '<i class="fa-solid fa-paper-plane me-1"></i> Enviar pedido';

function bloquearEnvioPedido(bloquear) {
    enviandoPedido = bloquear;

    $("#btnEnviarPedido")
        .prop("disabled", bloquear)
        .html(
            bloquear
                ? '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Enviando…'
                : HTML_BTN_ENVIAR_PEDIDO,
        );
}

function enviarPedido(desdeModal = false) {
    if (enviandoPedido) {
        return;
    }

    const lineas = leerLineas();

    if (lineas.length === 0) {
        Swal.fire("Atención", "Debe agregar al menos un producto.", "warning");
        return;
    }

    const campoDescripcion = $("#fDescripcion");

    if (campoDescripcion.length === 0 || !campoDescripcion.val().trim()) {
        Swal.fire({
            title: "Atención!",
            text: "Campo descripción obligatorio.",
            icon: "warning",
            timer: 1500,
            showConfirmButton: false,
        });
        return;
    }

    const centroCosto = desdeModal
        ? $("#cmbCentroCostoModal").val()
        : $("#cmbCentroCosto").val();

    const proveedor = desdeModal
        ? $("#cmbProveedorModal").val()
        : $("#cmbProveedor").val();

    const moneda = desdeModal ? $("#fMonedaModal").val() : $("#fMoneda").val();

    // Cotización del dólar oficial
    const cotizacionUsd = $("#inputCotizacionDolar").val();
    const fechaCotizacion = $("#inputFechaCotizacion").val();

    // Validación para pedidos en USD
    if (moneda === "USD") {
        if (
            !cotizacionUsd ||
            !Number.isFinite(Number(cotizacionUsd)) ||
            Number(cotizacionUsd) <= 0 ||
            !fechaCotizacion
        ) {
            Swal.fire({
                icon: "warning",
                title: "Cotización no disponible",
                text: "No se pudo obtener una cotización válida del dólar. Verificá la información antes de registrar el pedido.",
            });
            return;
        }
    }

    //es mercado libre
    const mercadoLibre = $("#fMercadoLibre").val();

    const formData = new FormData();

    formData.append("fecha", $("#fFecha").val());
    formData.append("prioridad", $("#fPrioridad").val());
    formData.append("solicitante_id", $("#fUserId").val());
    formData.append("centro_costo_id", centroCosto || "");
    formData.append("proveedor_id", proveedor || "");
    formData.append("moneda", moneda);
    formData.append("descripcion", $("#fDescripcion").val());
    formData.append("mercadoLibre", $("#fMercadoLibre").val());

    // Agregar cotización solamente cuando la moneda sea USD
    if (moneda === "USD") {
        formData.append("cotizacion_usd", cotizacionUsd);
        formData.append("fecha_cotizacion", fechaCotizacion);
    }

    // Registrar productos
    lineas.forEach((item, i) => {
        formData.append(`detalle[${i}][producto_id]`, item.producto_id);

        formData.append(`detalle[${i}][cantidad]`, item.cantidad);

        formData.append(`detalle[${i}][precio]`, item.precio ?? "");

        formData.append(
            `detalle[${i}][descripcion_item]`,
            item.descripcion_item || "",
        );
    });

    // Registrar adjuntos
    archivosSeleccionados.forEach((file, i) => {
        formData.append(`adjuntos[${i}]`, file);
    });

    bloquearEnvioPedido(true);

    $.ajax({
        url: "/administracion/compras/guardar",
        type: "POST",

        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },

        data: formData,
        processData: false,
        contentType: false,

        success: function (response) {
            Swal.fire({
                icon: "success",
                title: "¡Operación exitosa!",
                text: "Pedido registrado correctamente.",
                timer: 1500,
                showConfirmButton: false,
            }).then(() => {
                if (desdeModal) {
                    $("#modalCargaPedido").modal("hide");

                    // El modal se reutiliza: el botón vuelve a quedar disponible
                    bloquearEnvioPedido(false);

                    $("#tablaPedidosCompras")
                        .DataTable()
                        .ajax.reload(null, false);
                } else {
                    window.location.href = "/administracion/panelAdminView";
                }
            });
        },

        error: function (xhr) {
            console.error(xhr.responseText);

            bloquearEnvioPedido(false);

            const errores = xhr.responseJSON?.errors;

            const mensaje = errores
                ? Object.values(errores).flat().join("\n")
                : (xhr.responseJSON?.mensaje ??
                  "No fue posible registrar el pedido.");

            Swal.fire({
                icon: "error",
                title: "Ocurrió un error",
                text: mensaje,
            });
        },
    });
}

function actualizarVisibilidadCotizacion() {
    const moneda = $("#fMonedaModal").val();

    if (moneda === "USD") {
        $("#cotizacionDolar").removeClass("d-none");
    } else {
        $("#cotizacionDolar").addClass("d-none");
        $("#inputCotizacionDolar").val("");
    }
}

function actualizarVisibilidadCotizacion() {
    const moneda = $("#fMonedaModal").val();

    $("#cotizacionDolar").toggleClass("d-none", moneda !== "USD");
}

$(document).ready(function () {
    $("#fMonedaModal").on("change", function () {
        actualizarVisibilidadCotizacion();
    });

    $("#modalCargaPedido").on("show.bs.modal", function () {
        actualizarVisibilidadCotizacion();

        $.ajax({
            url: "/administracion/obtenerValorDolarOficial",
            type: "GET",
            dataType: "json",
        })
            .done(function (res) {
                $("#inputCotizacionDolar").val(res.venta);

                // Convertir fecha UTC a fecha y hora de Argentina
                const fecha = new Date(res.fechaActualizacion);

                const fechaArgentina = new Intl.DateTimeFormat("sv-SE", {
                    timeZone: "America/Argentina/Buenos_Aires",
                    year: "numeric",
                    month: "2-digit",
                    day: "2-digit",
                    hour: "2-digit",
                    minute: "2-digit",
                    second: "2-digit",
                    hourCycle: "h23",
                })
                    .format(fecha)
                    .replace(" ", " ");

                $("#inputFechaCotizacion").val(fechaArgentina);
            })
            .fail(function (xhr) {
                console.error("Error al obtener cotización:", xhr);

                $("#inputCotizacionDolar").val("");
                $("#inputFechaCotizacion").val("");
            });
    });
});

function cancelarEdicion() {
    Swal.fire({
        title: "¿Limpiar el formulario?",
        text: "Se perderán todos los datos ingresados.",
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Sí, limpiar",
        cancelButtonText: "Cancelar",
        customClass: {
            confirmButton: "btn btn-primary me-2",
            cancelButton: "btn btn-secondary",
        },
        buttonsStyling: false,
    }).then((result) => {
        if (!result.isConfirmed) return;

        // Fecha
        $("#fFecha").val("");

        // Combos
        $("#cmbCentroCosto").val(null).trigger("change");
        $("#cmbProveedor").val(null).trigger("change");

        // Prioridad (Media por defecto)
        setPrioridad("");

        // Moneda ARS por defecto
        $("#fMoneda, #fMonedaModal").val("ARS");

        // Descripción
        $("#fDescripcion").val("");

        // Productos
        $("#lineasBody").empty();
        agregarLinea();

        // Adjuntos
        $("#fAdjuntos").val("");
        $("#adjuntosList").empty();

        // Si manejás un array de adjuntos
        if (typeof archivosAdjuntos !== "undefined") {
            archivosAdjuntos = [];
        }

        // Scroll al inicio
        window.scrollTo({
            top: 0,
            behavior: "smooth",
        });

        Swal.fire({
            icon: "success",
            title: "Se ha reestablecido el formulario!",
            text: "Puede comenzar un nuevo pedido.",
            timer: 1500,
            showConfirmButton: false,
        });
    });
}

$("#modalCargaPedido").on("hidden.bs.modal", function () {
    // Limpiar campos del formulario
    $(this).find("input, textarea").not('[type="hidden"]').val("");
    $(this).find("select").val("").trigger("change");

    // Limpiar cotización
    $("#inputCotizacionDolar").val("");
    $("#inputFechaCotizacion").val("");
    $("#cotizacionDolar").addClass("d-none");

    // Limpiar archivos seleccionados
    archivosSeleccionados = [];

    // Limpiar input de archivos
    $(this).find('input[type="file"]').val("");

    // Limpiar productos cargados
    $("#tablaDetallePedido tbody").empty();
});
