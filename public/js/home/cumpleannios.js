//----------------------------------------------------
// CUMPLEAÑOS
// Usa los helpers existentes: obtenerDia(), obtenerMes()
//----------------------------------------------------

const DIAS_VENTANA_CUMPLEANNIOS = 30; // cuántos días hacia adelante mostrar

// Date -> "YYYY-MM-DD" (local), para poder pasarlo a obtenerDia / obtenerMes
function fechaAString(fecha) {
    const mm = String(fecha.getMonth() + 1).padStart(2, "0");
    const dd = String(fecha.getDate()).padStart(2, "0");
    return `${fecha.getFullYear()}-${mm}-${dd}`;
}

// Próxima ocurrencia del cumple (hoy incluido), días que faltan y edad que cumple.
// Se parsea con split (como obtenerDia/obtenerMes) para evitar el corrimiento UTC de new Date("YYYY-MM-DD").
function calcularProximoCumple(fechaNacimiento, hoy) {
    const [anio, mes, dia] = fechaNacimiento
        .substring(0, 10)
        .split("-")
        .map(Number);

    // 29/02 en año no bisiesto -> 28/02
    const armarFecha = (a) =>
        new Date(a, mes - 1, Math.min(dia, new Date(a, mes, 0).getDate()));

    let anioCumple = hoy.getFullYear();
    let fecha = armarFecha(anioCumple);

    if (fecha < hoy) {
        anioCumple++;
        fecha = armarFecha(anioCumple);
    }

    return {
        fechaCumple: fechaAString(fecha),
        diasFaltantes: Math.round((fecha - hoy) / (1000 * 60 * 60 * 24)),
        edad: anioCumple - anio,
    };
}

function badgeDias(dias) {
    if (dias === 0) return `<span class="badge bg-success">HOY</span>`;
    if (dias === 1)
        return `<span class="badge bg-warning text-dark">MAÑANA</span>`;
    return `<span class="badge bg-primary">EN ${dias} DÍAS</span>`;
}

function escaparHtml(texto) {
    return String(texto ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function obtenerCumpleannios() {
    $.ajax({
        url: "/cumpleannios",
        type: "GET",
        success: function (res) {
            if (!res.success) {
                Swal.fire({
                    title: "Error",
                    text: "Error de conexión",
                    icon: "error",
                    confirmButtonColor: "#1DAC8A",
                });
                return;
            }

            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);

            // próximo cumple de cada persona, filtrado por ventana y ordenado por cercanía
            const cumples = res.data
                .filter((p) => p.fechaNacimiento)
                .map((p) => ({
                    ...p,
                    ...calcularProximoCumple(p.fechaNacimiento, hoy),
                }))
                .filter((p) => p.diasFaltantes <= DIAS_VENTANA_CUMPLEANNIOS)
                .sort(
                    (a, b) =>
                        a.diasFaltantes - b.diasFaltantes ||
                        a.nombreCompleto.localeCompare(b.nombreCompleto),
                );

            if (cumples.length === 0) {
                $("#divProximoCumpleannios").html("");
                $("#divCardCumpleannios").html(`
                    <p class="text-muted text-center small mb-0">
                        No hay cumpleaños en los próximos ${DIAS_VENTANA_CUMPLEANNIOS} días.
                    </p>
                `);
                return;
            }

            //----------------------------------------------------
            // CARD DESTACADA (todos los que cumplen en la fecha más cercana)
            //----------------------------------------------------
            const diasMasCercano = cumples[0].diasFaltantes;
            const destacados = cumples.filter(
                (c) => c.diasFaltantes === diasMasCercano,
            );
            const fechaDestacada = destacados[0].fechaCumple;

            const nombresDestacados = destacados
                .map(
                    (c) => `
                    <h6 class="fw-bold mt-2 mb-0" style="color:var(--color-default)">
                        <i class="fa-solid fa-cake-candles me-1"></i>
                        ${escaparHtml(c.nombreCompleto)}
                    </h6>
                    <small class="text-muted">
                        Cumple ${c.edad} años${c.servicio ? " · " + escaparHtml(c.servicio) : ""}
                    </small>
                `,
                )
                .join("");

            $("#divProximoCumpleannios").html(`
                <div class="card border-0 shadow-sm mb-2"
                    style="background:#f7fffd;border-left:5px solid #00558C;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                ${badgeDias(diasMasCercano)}
                                ${nombresDestacados}
                            </div>
                            <div style="width:65px;background:#00558C;color:white;border-radius:10px;"
                                class="text-center p-2 flex-shrink-0">
                                <h2 class="mb-0 fw-bold">${obtenerDia(fechaDestacada)}</h2>
                                <small>${obtenerMes(fechaDestacada)}</small>
                            </div>
                        </div>
                    </div>
                </div>
            `);

            //----------------------------------------------------
            // LISTADO
            //----------------------------------------------------
            let html = "";

            cumples.forEach(function (c) {
                const destacado = c.diasFaltantes === diasMasCercano;

                html += `
                    <div class="d-flex align-items-start gap-2 mb-2 empleado-box p-2
                        ${destacado ? "evento-destacado" : ""}">

                        <div>
                            <div class="feriado-date-box">
                                <span class="feriado-date-day">${obtenerDia(c.fechaCumple)}</span>
                                <span class="feriado-date-month">${obtenerMes(c.fechaCumple)}</span>
                            </div>
                        </div>

                        <div class="flex-grow-1 min-width-0">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-1" style="color:var(--color-default)">
                                        ${escaparHtml(c.nombreCompleto)}
                                    </h6>
                                    <small class="text-muted">
                                        Cumple ${c.edad} años${c.servicio ? " · " + escaparHtml(c.servicio) : ""}
                                    </small>
                                </div>
                                ${badgeDias(c.diasFaltantes)}
                            </div>
                        </div>
                    </div>
                `;
            });

            $("#divCardCumpleannios").html(html);
        },

        error: function () {
            Swal.fire({
                title: "Error",
                text: "Error de conexión",
                icon: "error",
                confirmButtonColor: "#1DAC8A",
            });
        },
    });
}
