$(document).ready(function () {
    obtenerEstadoMonitoreo();
    setInterval(obtenerEstadoMonitoreo, 60000);
});

$(document).on("click", ".btn-verificar-certificado", function () {
    const idSistema = $(this).data("id");
    const $boton = $(this);

    $boton.prop("disabled", true);

    $boton.html(`
        <i class="fa-solid fa-spinner fa-spin"></i>
    `);

    $.ajax({
        url: "/sistemas/certificados/verificarCertificado",
        type: "POST",
        dataType: "json",
        data: {
            _token: $('meta[name="csrf-token"]').attr("content"),
            id_sistema: idSistema,
        },

        success: function (res) {
            if (res.success) {
                tablaCertificados.ajax.reload(null, false);
            } else {
                console.error(res.mensaje);
                alert(
                    res.mensaje || "No fue posible verificar el certificado.",
                );
            }
        },

        error: function (xhr) {
            console.error("Error verificando SSL:", xhr.responseText);

            alert("Ocurrió un error al verificar el certificado.");
        },

        complete: function () {
            $boton.prop("disabled", false);

            $boton.html(`
                <i class="fa-solid fa-rotate"></i>
            `);
        },
    });
});

function obtenerEstadoMonitoreo() {
    $.ajax({
        url: "/sistemas/certificados/obtenerEstadoMonitoreo",
        type: "GET",
        dataType: "json",

        success: function (res) {
            if (!res.success) return;

            const datos = res.data;
            const indicadores = datos.indicadores;

            if (indicadores) {
                $("#lblTotalVigentes").text(indicadores.vigentes ?? 0);
                $("#lblTotalProxVenc").text(indicadores.advertencias ?? 0);
                $("#lblTotalCriticos").text(indicadores.criticos ?? 0);
                $("#lblTotalVencidos").text(indicadores.vencidos ?? 0);
            }

            $("#lblUltVerif").text(
                datos.ultima_verificacion ?? "Sin verificaciones",
            );

            // Estado del monitoreo
            $("#lblMonitAut").text(datos.texto_estado);

            const $badge = $("#badgeMonitAut");
            const $icono = $("#iconMonitAut");

            // Limpiar clases anteriores.
            $badge.removeClass(
                "bg-success-subtle text-success-emphasis border-success-subtle " +
                    "bg-warning-subtle text-warning-emphasis border-warning-subtle " +
                    "bg-danger-subtle text-danger-emphasis border-danger-subtle " +
                    "bg-secondary-subtle text-secondary-emphasis border-secondary-subtle " +
                    "bg-info-subtle text-info-emphasis border-info-subtle",
            );

            $icono.removeClass(
                "fa-circle-check fa-triangle-exclamation " +
                    "fa-circle-xmark fa-clock fa-spinner fa-spin",
            );

            switch (datos.estado) {
                case "ACTIVO":
                    $badge.addClass(
                        "bg-success-subtle text-success-emphasis border-success-subtle",
                    );
                    $icono.addClass("fa-circle-check");
                    break;

                case "EJECUTANDO":
                    $badge.addClass(
                        "bg-info-subtle text-info-emphasis border-info-subtle",
                    );
                    $icono.addClass("fa-spinner fa-spin");
                    break;

                case "INACTIVO":
                    $badge.addClass(
                        "bg-warning-subtle text-warning-emphasis border-warning-subtle",
                    );
                    $icono.addClass("fa-triangle-exclamation");
                    break;

                case "ERROR":
                    $badge.addClass(
                        "bg-danger-subtle text-danger-emphasis border-danger-subtle",
                    );
                    $icono.addClass("fa-circle-xmark");
                    break;

                default:
                    $badge.addClass(
                        "bg-secondary-subtle text-secondary-emphasis border-secondary-subtle",
                    );
                    $icono.addClass("fa-clock");
                    break;
            }
        },

        error: function (xhr) {
            console.error(
                "Error obteniendo estado del monitoreo SSL:",
                xhr.responseText,
            );

            $("#lblMonitAut").text("Estado no disponible");

            $("#badgeMonitAut")
                .removeClass(
                    "bg-success-subtle text-success-emphasis border-success-subtle " +
                        "bg-warning-subtle text-warning-emphasis border-warning-subtle " +
                        "bg-danger-subtle text-danger-emphasis border-danger-subtle " +
                        "bg-info-subtle text-info-emphasis border-info-subtle",
                )
                .addClass(
                    "bg-secondary-subtle text-secondary-emphasis border-secondary-subtle",
                );

            $("#iconMonitAut")
                .removeClass(
                    "fa-circle-check fa-triangle-exclamation " +
                        "fa-circle-xmark fa-spinner fa-spin",
                )
                .addClass("fa-clock");
        },
    });
}

$("#btnVerificarMonitoreoAhora").on("click", function () {
    const $boton = $(this);
    const htmlOriginal = $boton.html();

    $boton.prop("disabled", true);

    $boton.html(`
        <i class="fa-solid fa-spinner fa-spin me-1"></i>
        Verificando...
    `);

    $.ajax({
        url: "/sistemas/certificados/verificarTodos",
        type: "POST",
        dataType: "json",
        data: {
            _token: $('meta[name="csrf-token"]').attr("content"),
        },

        success: function (res) {
            // Actualizar DataTable, badges y cards.
            tablaCertificados.ajax.reload(null, false);
            obtenerEstadoMonitoreo();

            if (!res.success) {
                console.error(res.message);
                alert(res.message || "La verificación finalizó con errores.");
            }
        },

        error: function (xhr) {
            console.error("Error verificando certificados:", xhr.responseText);
            alert("No fue posible ejecutar la verificación.");
        },

        complete: function () {
            $boton.prop("disabled", false);
            $boton.html(htmlOriginal);
        },
    });
});
