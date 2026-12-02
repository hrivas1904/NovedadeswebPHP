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
