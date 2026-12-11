function formatearFechaLarga(fecha) {
    if (!fecha) return "";
    const meses = [
        "enero",
        "febrero",
        "marzo",
        "abril",
        "mayo",
        "junio",
        "julio",
        "agosto",
        "septiembre",
        "octubre",
        "noviembre",
        "diciembre",
    ];
    const [anio, mes, dia] = String(fecha).substring(0, 10).split("-");
    return `${parseInt(dia)} de ${meses[parseInt(mes) - 1]} de ${anio}`;
}

function formatearCuil(cuil) {
    const c = String(cuil || "").replace(/\D/g, "");
    return c.length === 11
        ? `${c.slice(0, 2)}-${c.slice(2, 10)}-${c.slice(10)}`
        : c;
}

function generarConstanciaTrabajo({ nombre, cuil, fechaIngreso, puesto }) {
    return `
        <div class="row align-items-center mb-4">
            <div class="col-6">
                <h4 style="font-family: Cambria; color: #1DAC8A;">Medicina Humana</h4>
            </div>
            <div class="col-6 text-end">
                <img src="${logoHp3c}" height="40" alt="Logo de la empresa">
            </div>
        </div>

        <div class="text-center fw-bolder my-4">
            <h5 style="text-decoration: underline;">CONSTANCIA DE TRABAJO</h5>
        </div>

        <div class="row d-flex justify-content-center">
            <p style="text-align: justify; line-height: 1.8;">
                Por medio de la presente, se deja constancia de que
                <strong>${escaparHtml(nombre)}</strong>, CUIL N° <strong>${escaparHtml(cuil)}</strong>,
                se desempeña en relación de dependencia como <strong>${escaparHtml(puesto)}</strong>
                en las instalaciones del Hospital Privado Tres Cerritos SRL,
                desde el día <strong>${formatearFechaLarga(fechaIngreso)}</strong>.
            </p>
            <p style="text-align: justify; line-height: 1.8;">
                Se extiende la presente a solicitud de la persona interesada,
                para ser presentada ante las autoridades que así lo requieran.
            </p>
        </div>

        <div class="row d-flex mt-5">
            <div class="col-4 ms-auto text-center">
                <img src="${firma}" height="60" alt="Firma de Recursos Humanos">
                <p>Francisco Fernández Ovide <br/>Jefe de Recursos Humanos</p>
            </div>
        </div>
    `;
}

$(document).on("click", "#btnGenerarConstancia", function () {
    const d = typeof snapshotLegajo !== "undefined" ? snapshotLegajo : null;

    // validaciones antes de generar
    const faltan = [];
    if (!d) faltan.push("datos del legajo");
    else {
        if (d.tipo_vinculo !== "DEPENDENCIA") {
            Swal.fire(
                "Constancia de trabajo",
                "Solo se emite para personal en relación de dependencia.",
                "info",
            );
            return;
        }
        if (d.estado === "BAJA") {
            Swal.fire(
                "Constancia de trabajo",
                "El colaborador está de baja: esta constancia es para personal activo.",
                "info",
            );
            return;
        }
        if (!d.cuil) faltan.push("CUIL");
        if (!d.fecha_ingreso) faltan.push("fecha de ingreso");
        if (!d.puesto || d.puesto === "Puesto a asignar") faltan.push("puesto");
    }
    if (faltan.length) {
        Swal.fire(
            "Faltan datos",
            "Para generar la constancia completá: " + faltan.join(", ") + ".",
            "warning",
        );
        return;
    }

    const html = generarConstanciaTrabajo({
        nombre: `${d.nombre} ${d.apellido}`.trim(),
        cuil: formatearCuil(d.cuil),
        fechaIngreso: d.fecha_ingreso,
        puesto: d.puesto, // si tiene más de uno, salen concatenados ("A / B")
    });

    const $cont = $("#contenedorConstancia").removeClass("d-none").html(html);
    const $btn = $(this).prop("disabled", true);

    setTimeout(() => {
        html2pdf()
            .set({
                margin: 0.5,
                filename: `constancia_trabajo_${d.legajo || d.id_personal}.pdf`,
                image: { type: "jpeg", quality: 1 },
                html2canvas: { scale: 3, useCORS: true },
                jsPDF: {
                    unit: "in",
                    format: "letter",
                    orientation: "portrait",
                },
            })
            .from($cont[0])
            .save()
            .then(() => $cont.addClass("d-none").empty())
            .catch(() =>
                Swal.fire(
                    "Error",
                    "No se pudo generar la constancia.",
                    "error",
                ),
            )
            .finally(() => $btn.prop("disabled", false));
    }, 300);
});
