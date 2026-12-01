<?php

namespace App\Services;

use App\Mail\NotificacionEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class NotificacionEmailService
{
    public static function enviar(array $parametros): array
    {
        $idNotificacion = null;

        try {

            // VALIDACIÓN DE PARÁMETROS
            $datos = Validator::make($parametros, [
                'modulo'        => 'required|string|max:50',
                'evento'        => 'required|string|max:100',
                'referencia_id' => 'nullable|integer|min:0',
                'destinatario'  => 'required|email|max:255',
                'asunto'        => 'required|string|max:255',
                'titulo'        => 'required|string|max:255',
                'mensaje'       => 'required|string',
                'datos'         => 'nullable|array',
                'datos.*'       => 'nullable|string|max:1000',
                'url'           => 'nullable|url:http,https|max:512',
                'texto_boton'   => 'nullable|string|max:100',
            ])->validate();

            /*
            |--------------------------------------------------------------------------
            | MODO DE PRUEBA
            |--------------------------------------------------------------------------
            |
            | Cuando está habilitado, todas las notificaciones se envían
            | exclusivamente al correo definido en MAIL_TEST_ADDRESS.
            |
            */

            if (config('mail.test_mode')) {

                $destinatarioOriginal = $datos['destinatario'];

                $destinatarioPrueba = config('mail.test_address');

                if (!filter_var(
                    $destinatarioPrueba,
                    FILTER_VALIDATE_EMAIL
                )) {
                    throw new \RuntimeException(
                        'El correo configurado para el modo de prueba no es válido.'
                    );
                }

                // Reemplazar destinatario
                $datos['destinatario'] = $destinatarioPrueba;

                // Identificar el correo como prueba
                $datos['asunto'] = mb_substr(
                    '[PRUEBA] ' . $datos['asunto'],
                    0,
                    255
                );

                // Identificar el destinatario original
                $datos['mensaje'] =
                    "MODO DE PRUEBA\n"
                    . "Destinatario original: {$destinatarioOriginal}\n\n"
                    . $datos['mensaje'];
            }

            /*
            |--------------------------------------------------------------------------
            | REGISTRAR NOTIFICACIÓN
            |--------------------------------------------------------------------------
            */

            $idNotificacion = DB::table('notificaciones_email')
                ->insertGetId([
                    'modulo'        => $datos['modulo'],
                    'evento'        => $datos['evento'],
                    'referencia_id' => $datos['referencia_id'] ?? null,
                    'destinatario'  => $datos['destinatario'],
                    'asunto'        => $datos['asunto'],
                    'titulo'        => $datos['titulo'],
                    'mensaje'       => $datos['mensaje'],
                    'datos'         => json_encode(
                        $datos['datos'] ?? [],
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    ),
                    'url'           => $datos['url'] ?? null,
                    'texto_boton'   => $datos['texto_boton'] ?? null,
                    'estado'        => 'PENDIENTE',
                ]);

            /*
            |--------------------------------------------------------------------------
            | ENVIAR CORREO ELECTRÓNICO
            |--------------------------------------------------------------------------
            */

            $resultado = Mail::to($datos['destinatario'])
                ->send(new NotificacionEmail($datos));

            if ($resultado === null) {
                throw new \RuntimeException(
                    'El envío del correo no se completó.'
                );
            }
        } catch (Throwable $e) {

            /*
            |--------------------------------------------------------------------------
            | REGISTRAR ERROR DE ENVÍO
            |--------------------------------------------------------------------------
            */

            if ($idNotificacion !== null) {

                try {

                    DB::table('notificaciones_email')
                        ->where('id', $idNotificacion)
                        ->update([
                            'estado'       => 'ERROR',
                            'ultimo_error' => $e->getMessage(),
                        ]);
                } catch (Throwable $errorAuditoria) {

                    Log::error('Error actualizando auditoría de correo', [
                        'id_notificacion' => $idNotificacion,
                        'error'           => $errorAuditoria->getMessage(),
                    ]);
                }
            }

            Log::error('Error enviando notificación por correo', [
                'id_notificacion' => $idNotificacion,
                'modulo'          => $parametros['modulo'] ?? null,
                'evento'          => $parametros['evento'] ?? null,
                'error'           => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'id'      => $idNotificacion,
                'mensaje' => 'No se pudo enviar el correo electrónico.',
                'error'   => $e->getMessage(),
                'archivo' => $e->getFile(),
                'linea'   => $e->getLine(),
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | ACTUALIZAR AUDITORÍA DEL ENVÍO EXITOSO
        |--------------------------------------------------------------------------
        */

        $auditoriaOk = true;

        try {

            DB::table('notificaciones_email')
                ->where('id', $idNotificacion)
                ->update([
                    'estado'       => 'ENVIADO',
                    'fecha_envio'  => now(),
                    'ultimo_error' => null,
                ]);
        } catch (Throwable $e) {

            $auditoriaOk = false;

            Log::error('Correo enviado, pero no se actualizó su auditoría', [
                'id_notificacion' => $idNotificacion,
                'error'           => $e->getMessage(),
            ]);
        }

        return [
            'success'   => true,
            'id'        => $idNotificacion,
            'auditoria' => $auditoriaOk,
            'mensaje'   => 'Correo enviado correctamente.',
        ];
    }
}
