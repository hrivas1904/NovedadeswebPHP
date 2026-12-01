<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo }}</title>
</head>

<body style="margin:0; padding:0; background-color:#f4f6f8;
             font-family:Arial,Helvetica,sans-serif; color:#334155;">

    <table width="100%" cellpadding="0" cellspacing="0"
        style="background-color:#f4f6f8;">

        <tr>
            <td align="center" style="padding:30px 15px;">

                <table width="600" cellpadding="0" cellspacing="0"
                    style="width:100%; max-width:600px;
                           background-color:#ffffff;
                           border:1px solid #e2e8f0;">

                    {{-- Encabezado institucional --}}
                    <tr>
                        <td style="background-color:#00558C;
                                   padding:25px;
                                   color:#ffffff;">

                            <h2 style="margin:0; font-size:20px;">
                                Hospital Privado Tres Cerritos
                            </h2>

                            <p style="margin:8px 0 0;
                                      font-size:13px;
                                      color:#e2e8f0;">
                                Sistema de Gestión | {{ $modulo }}
                            </p>

                        </td>
                    </tr>

                    {{-- Contenido --}}
                    <tr>
                        <td style="padding:30px;">

                            <h2 style="margin:0 0 20px;
                                       font-size:21px;
                                       color:#00558C;">
                                {{ $titulo }}
                            </h2>

                            <p style="margin:0 0 20px;
                                      font-size:15px;
                                      line-height:1.6;">
                                {!! nl2br(e($mensaje)) !!}
                            </p>

                            {{-- Información adicional --}}
                            @if (!empty($datos))

                            <table width="100%" cellpadding="0" cellspacing="0"
                                style="border:1px solid #e2e8f0;
                                           margin-bottom:20px;
                                           font-size:14px;">

                                @foreach ($datos as $etiqueta => $valor)

                                <tr>
                                    <td style="padding:12px;
                                                       width:40%;
                                                       background-color:#f8fafc;
                                                       border-bottom:1px solid #e2e8f0;
                                                       font-weight:bold;">

                                        {{ $etiqueta }}

                                    </td>

                                    <td style="padding:12px;
                                                       border-bottom:1px solid #e2e8f0;">

                                        {{ $valor }}

                                    </td>
                                </tr>

                                @endforeach

                            </table>

                            @endif

                            {{-- Botón opcional --}}
                            @if (!empty($url))

                            <table width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="padding:10px 0;">

                                        <a href="{{ $url }}"
                                            style="display:inline-block;
                                                       background-color:#00558C;
                                                       color:#ffffff;
                                                       text-decoration:none;
                                                       padding:12px 25px;
                                                       border-radius:5px;
                                                       font-size:14px;
                                                       font-weight:bold;">

                                            {{ $textoBoton }}

                                        </a>

                                    </td>
                                </tr>
                            </table>

                            @endif

                        </td>
                    </tr>

                    {{-- Pie de página --}}
                    <tr>
                        <td style="padding:20px;
                                   background-color:#f8fafc;
                                   border-top:1px solid #e2e8f0;
                                   text-align:center;
                                   color:#64748b;
                                   font-size:12px;
                                   line-height:1.6;">

                            <p style="margin:0 0 8px;">
                                Este correo fue generado automáticamente
                                por el Sistema de Gestión de HP3C.
                            </p>

                            <p style="margin:0 0 8px;">
                                Por favor, no responda a este mensaje.
                            </p>

                            <p style="margin:0;">
                                &copy; {{ date('Y') }}
                                Hospital Privado Tres Cerritos
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>

    </table>

</body>

</html>