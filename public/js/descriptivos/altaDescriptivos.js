$(document).ready(function () {
    obtenerAreasSelector($("#selectAreaDescriptivo"));
    obtenerServiciosSelector($("#selectServicioDescriptivo"));
    obtenerPuestosTrabajoSelector($("#selectPuestoDescriptivo"));
});

$(document).on("change", "#selectPuestoDescriptivo", function () {
    const $nombre = $("#inputNombrePuestoDescriptivo");
    if ($(this).val() && !$nombre.val().trim()) {
        $nombre.val($(this).find("option:selected").text().trim());
    }
});

$(document).on("submit", "#formAltaDescriptivo", function (e) {
    e.preventDefault();
    const $form = $(this);
    const $btn = $form.find('button[type="submit"]');
    const esEdicion = !!$("#hiddenIdDescriptivoEdicion").val();

    $btn.prop("disabled", true);

    $.ajax({
        url: esEdicion
            ? "/rrhh/descriptivos/editarDescriptivo"
            : "/rrhh/descriptivos/altaDescriptivo",
        type: "POST",
        dataType: "json",
        data: $form.serialize(),
        success: function (res) {
            Swal.fire({
                icon: "success",
                title: "Descriptivo creado",
                text: res.message,
            });
            $("#modalAltaDescriptivo").modal("hide");
            $form[0].reset();
            $("#divCompetenciasGenericas, #divCompetenciasEspecificas").empty();
            tablaDescriptivos.ajax.reload(null, false);
            if (esEdicion) verDetalleDescriptivo(res.data.id_descriptivo);
        },
        error: function (xhr) {
            const r = xhr.responseJSON;
            let msg = "No se pudo guardar el descriptivo.";
            if (r && r.errors) msg = Object.values(r.errors)[0][0];
            else if (r && r.message) msg = r.message;
            Swal.fire("Error", msg, "error");
        },
        complete: function () {
            $btn.prop("disabled", false);
        },
    });
});

$(document).on("click", ".btn-nueva-version-descriptivo", function () {
    const dt = $(this).closest("table").DataTable();
    const row = dt.row($(this).closest("tr")).data();
    const id = row.id;
    const version = Number(row.version);
    const puesto = row.nombre_puesto;

    Swal.fire({
        title: "Generar nueva versión",
        html: `Se creará la <b>versión ${version + 1}</b> de <b>${puesto}</b> en borrador, 
               copiando la versión ${version} publicada.<br>
               <small class="text-muted">La v${version} sigue vigente hasta que se publique la nueva.</small>`,
        input: "textarea",
        inputPlaceholder: "Motivo del cambio",
        inputAttributes: { maxlength: 500 },
        showCancelButton: true,
        confirmButtonText: "Generar",
        cancelButtonText: "Cancelar",
        confirmButtonColor: "var(--color-accent-green)",
        cancelButtonColor: "var(--color-default)",
        showLoaderOnConfirm: true,
        inputValidator: (v) =>
            !v.trim() ? "Indicá el motivo del cambio." : null,
        preConfirm: (motivo) =>
            $.ajax({
                url: "/rrhh/descriptivos/generarNuevaVersion",
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr(
                        "content",
                    ),
                },
                data: { id_descriptivo: id, motivo: motivo.trim() },
            }).catch((xhr) => {
                Swal.showValidationMessage(
                    xhr.responseJSON?.message ||
                        "No se pudo generar la nueva versión.",
                );
            }),
        allowOutsideClick: () => !Swal.isLoading(),
    }).then((r) => {
        if (!r.isConfirmed) return;
        Swal.fire(
            "Listo",
            `Se creó la versión ${version + 1} en borrador.`,
            "success",
        );
        dt.ajax.reload(null, false);
    });
});
