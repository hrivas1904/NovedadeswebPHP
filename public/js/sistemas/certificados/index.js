let tablaCertificados = null;

$(document).ready(function () {
    tablaCertificados = $("#tbCertificados").DataTable({
        ajax: {
            url: "",
            type: "GET",
            dataType: "json",
            data: {},
        },
        language: {
            url: "/js/es-ES.json",
        },
        scrollX: false,
        scrollY: "56vh",
        scrollCollapse: true,
        autoWidth: true,
        paging: false
    });
});
