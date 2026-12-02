$(document).on("click", ".btn-ver-certificado", function () {
    const idSistema = $(this).data("id");

    $.ajax({
        url: "/sistemas/certificados/obtenerDetalleCertificado",
        type: "GET",
        dataType: "json",
        data: {
            id_sistema: idSistema,
        },

        success: function (res) {
            if (!res.success) {
                alert(res.message || "No fue posible obtener el detalle.");
                return;
            }

            const detalle = res.data.detalle;
            const historial = res.data.historial;

            const texto = (valor) =>
                valor === null || valor === undefined || valor === ""
                    ? "-"
                    : String(valor);

            // SISTEMA
            $("#detSistema").text(texto(detalle.sistema));
            $("#detDominio").text(
                `${texto(detalle.dominio)}:${texto(detalle.puerto)}`,
            );

            // CERTIFICADO
            $("#detEmisor").text(texto(detalle.emisor));
            $("#detTitular").text(texto(detalle.titular));
            $("#detFechaEmision").text(texto(detalle.fecha_emision));
            $("#detFechaVencimiento").text(texto(detalle.fecha_vencimiento));
            $("#detUltimaVerificacion").text(
                texto(detalle.ultima_verificacion),
            );
            $("#detNumeroSerie").text(texto(detalle.numero_serie));
            $("#detHuella").text(texto(detalle.huella_sha256));
            $("#detOrigen").text(texto(detalle.origen));
            $("#detFechaDeteccion").text(texto(detalle.fecha_deteccion));

            $("#detDiasRestantes").text(
                detalle.dias_restantes === null
                    ? "-"
                    : `${detalle.dias_restantes} días`,
            );

            // ESTADO
            const estados = {
                VIGENTE: ["bg-success", "Vigente"],
                ADVERTENCIA: ["bg-warning text-dark", "Advertencia"],
                CRITICO: ["bg-danger", "Crítico"],
                VENCIDO: ["bg-dark", "Vencido"],
                ERROR: ["bg-danger", "Error"],
                "SIN CERTIFICADO": ["bg-secondary", "Sin certificado"],
                "SIN VERIFICAR": ["bg-secondary", "Sin verificar"],
            };

            const [clase, etiqueta] = estados[detalle.estado_ssl] ?? [
                "bg-secondary",
                "Desconocido",
            ];

            $("#detEstado")
                .removeClass(
                    "bg-success bg-warning bg-danger bg-dark bg-secondary text-dark",
                )
                .addClass(clase)
                .text(etiqueta);

            // ERROR DE ÚLTIMA VERIFICACIÓN
            if (detalle.resultado_verificacion === "ERROR") {
                $("#detMensajeError").text(
                    detalle.mensaje_error ||
                        "La última comprobación presentó un error.",
                );

                $("#divDetalleError").removeClass("d-none");
            } else {
                $("#divDetalleError").addClass("d-none");
                $("#detMensajeError").text("");
            }

            // HISTORIAL
            const $tbody = $("#tbHistorialSSL");
            $tbody.empty();

            if (!historial || historial.length === 0) {
                $tbody.append(
                    $("<tr>").append(
                        $("<td>", {
                            colspan: 4,
                            class: "text-center text-muted",
                            text: "No existen verificaciones registradas.",
                        }),
                    ),
                );
            } else {
                historial.forEach(function (item) {
                    const correcto = item.resultado === "CORRECTO";

                    const $estado = $("<span>")
                        .addClass(
                            "badge " + (correcto ? "bg-success" : "bg-danger"),
                        )
                        .text(correcto ? "Correcto" : "Error");

                    const $fila = $("<tr>");

                    $fila.append(
                        $("<td>").text(texto(item.fecha_verificacion)),
                    );

                    $fila.append($("<td>").append($estado));

                    $fila.append(
                        $("<td>").text(
                            item.dias_restantes === null
                                ? "-"
                                : `${item.dias_restantes} días`,
                        ),
                    );

                    $fila.append(
                        $("<td>")
                            .addClass("text-break")
                            .text(texto(item.mensaje_error)),
                    );

                    $tbody.append($fila);
                });
            }

            // ABRIR MODAL
            const modal = bootstrap.Modal.getOrCreateInstance(
                document.getElementById("modalDetalleCertificado"),
            );

            modal.show();
        },

        error: function (xhr) {
            console.error("Error obteniendo detalle SSL:", xhr.responseText);

            alert("Ocurrió un error al obtener el detalle del certificado.");
        },
    });
});
