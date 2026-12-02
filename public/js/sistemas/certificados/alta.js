$("#btnNuevoSistema").on("click", function () {
    $("#formNuevoSistema")[0].reset();
    $("#errorNuevoSistema").addClass("d-none").text("");

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById("modalNuevoSistema"),
    ).show();
});

$("#formNuevoSistema").on("submit", function (e) {
    e.preventDefault();

    const $boton = $("#btnGuardarSistema");
    const htmlOriginal = $boton.html();

    $("#errorNuevoSistema").addClass("d-none").text("");

    $boton.prop("disabled", true);

    $boton.html(`
        <i class="fa-solid fa-spinner fa-spin me-1"></i>
        Registrando...
    `);

    $.ajax({
        url: "/sistemas/certificados/nuevoSistema",
        type: "POST",
        dataType: "json",

        data: {
            _token: $('meta[name="csrf-token"]').attr("content"),
            nombre: $("#nombreSistema").val().trim(),
            dominio: $("#dominioSistema").val().trim(),
            puerto: $("#puertoSistema").val(),
        },

        headers: {
            Accept: "application/json",
        },

        success: function (res) {
            if (!res.success) {
                $("#errorNuevoSistema").text(res.message).removeClass("d-none");

                return;
            }

            // Cerrar modal.
            bootstrap.Modal.getInstance(
                document.getElementById("modalNuevoSistema"),
            )?.hide();

            // Limpiar formulario.
            $("#formNuevoSistema")[0].reset();

            // Actualizar DataTable.
            tablaCertificados.ajax.reload(null, false);

            // Actualizar badges y cards.
            obtenerEstadoMonitoreo();

            if (res.verificacion_exitosa) {
                console.log(res.message);
            } else {
                console.warn(res.message);

                alert(
                    "El sistema fue registrado, pero su certificado " +
                        "no pudo verificarse correctamente. " +
                        "Podés volver a comprobarlo desde la tabla.",
                );
            }
        },

        error: function (xhr) {
            console.error("Error registrando sistema:", xhr.responseText);

            const respuesta = xhr.responseJSON;

            const errores = respuesta?.errors
                ? Object.values(respuesta.errors).flat().join("\n")
                : respuesta?.message || "No fue posible registrar el sistema.";

            $("#errorNuevoSistema")
                .text(errores)
                .css("white-space", "pre-line")
                .removeClass("d-none");
        },

        complete: function () {
            $boton.prop("disabled", false);
            $boton.html(htmlOriginal);
        },
    });
});
