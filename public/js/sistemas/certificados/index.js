let tablaCertificados = null;

$(document).ready(function () {
    tablaCertificados = $("#tbCertificados").DataTable({
        ajax: {
            url: "/sistemas/certificados/obtenerMonitoreoSSL",
            type: "GET",
            dataType: "json",
            data: function (d) {
                d.buscador = $("#inputBuscador").val();
                d.estado = $("#selectorEstado").val();
            },
            dataSrc: "data",
        },

        columns: [
            {
                data: "sistema",
                defaultContent: "-",
            },
            {
                data: "dominio",
                defaultContent: "-",
            },
            {
                data: "puerto",
                className: "text-center",
            },
            {
                data: "emisor",
                defaultContent: "-",
            },
            {
                data: "fecha_vencimiento",
                render: function (data, type) {
                    if (!data) return "-";

                    if (type === "sort" || type === "type") {
                        return data;
                    }

                    const fecha = data.substring(0, 10);
                    const [anio, mes, dia] = fecha.split("-");

                    return `${dia}/${mes}/${anio}`;
                },
            },
            {
                data: "dias_restantes",
                className: "text-center",
                render: function (data, type) {
                    if (data === null || data === undefined) {
                        return "-";
                    }

                    if (type !== "display") {
                        return Number(data);
                    }

                    const dias = Number(data);

                    let clase = "bg-success-subtle text-success-emphasis";

                    if (dias < 0) {
                        clase = "bg-danger text-white";
                    } else if (dias <= 7) {
                        clase = "bg-danger-subtle text-danger-emphasis";
                    } else if (dias <= 30) {
                        clase = "bg-warning-subtle text-warning-emphasis";
                    }

                    return `
                        <span class="badge ${clase} px-2 py-1">
                            ${dias} días
                        </span>
                    `;
                },
            },
            {
                data: "estado_ssl",
                className: "text-center",
                render: function (data, type) {
                    if (type !== "display") {
                        return data ?? "";
                    }

                    const estados = {
                        VIGENTE: {
                            clase: "bg-success",
                            texto: "Vigente",
                        },
                        ADVERTENCIA: {
                            clase: "bg-warning text-dark",
                            texto: "Advertencia",
                        },
                        CRITICO: {
                            clase: "bg-danger",
                            texto: "Crítico",
                        },
                        VENCIDO: {
                            clase: "bg-dark",
                            texto: "Vencido",
                        },
                        ERROR: {
                            clase: "bg-danger",
                            texto: "Error",
                        },
                        "SIN VERIFICAR": {
                            clase: "bg-secondary",
                            texto: "Sin verificar",
                        },
                        "SIN CERTIFICADO": {
                            clase: "bg-secondary",
                            texto: "Sin certificado",
                        },
                    };

                    const estado = estados[data] ?? {
                        clase: "bg-secondary",
                        texto: "Desconocido",
                    };

                    return `
                        <span class="badge ${estado.clase} px-3 py-2">
                            ${estado.texto}
                        </span>
                    `;
                },
            },
            {
                data: "ultima_verificacion",
                render: function (data, type) {
                    if (!data) return "-";

                    if (type === "sort" || type === "type") {
                        return data;
                    }

                    const [fecha, hora] = data.split(" ");
                    const [anio, mes, dia] = fecha.split("-");

                    return `${dia}/${mes}/${anio} ${hora.substring(0, 5)}`;
                },
            },
            {
                data: "id_sistema",
                orderable: false,
                searchable: false,
                className: "text-center",
                render: function (data, type) {
                    if (type !== "display") {
                        return data;
                    }

                    return `
                        <div class="d-flex justify-content-center gap-1">

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-primary btn-ver-certificado"
                                data-id="${data}"
                                title="Ver certificado"
                            >
                                <i class="fa-solid fa-eye"></i>
                            </button>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-secondary btn-verificar-certificado"
                                data-id="${data}"
                                title="Verificar ahora"
                            >
                                <i class="fa-solid fa-rotate"></i>
                            </button>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-secondary btn-editar-sistema"
                                data-id="${data}"
                                title="Editar sistema"
                            >
                                <i class="fa-solid fa-pen"></i>
                            </button>

                        </div>
                    `;
                },
            },
        ],

        language: {
            url: "/js/es-ES.json",
        },

        scrollX: false,
        scrollY: "56vh",
        scrollCollapse: true,
        autoWidth: true,
        paging: false,

        order: [],
    });
});

$("#inputBuscador").on("input", function () {
    tablaCertificados.ajax.reload();
});

$("#selectorEstado").on("change", function () {
    tablaCertificados.ajax.reload();
});
