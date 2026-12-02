<?php

namespace App\Services\SSL;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class MonitoreoSSLService
{
    public function verificarSistema(int $idSistema): array
    {
        $sistema = DB::table('sistemas')
            ->where('id', $idSistema)
            ->where('estado', 1)
            ->whereNull('deleted_at')
            ->first();

        if (!$sistema) {
            throw new Exception(
                'El sistema no existe o se encuentra inactivo.'
            );
        }

        $fechaVerificacion = now('UTC')
            ->format('Y-m-d H:i:s');

        try {

            // Consultar certificado real.
            $verificador = new VerificadorSSLService();

            $resultado = $verificador->verificar(
                $sistema->dominio,
                (int) ($sistema->puerto ?: 443)
            );

            $idCertificado = DB::transaction(function () use (
                $sistema,
                $resultado
            ) {

                // Buscar certificado por huella digital.
                $certificado = DB::table('certificadosxsistemas')
                    ->where('id_sistema', $sistema->id)
                    ->where(
                        'huella_sha256',
                        $resultado['huella_sha256']
                    )
                    ->whereNull('deleted_at')
                    ->first();

                if ($certificado) {

                    $idCertificado = $certificado->id;
                } else {

                    // Certificado nuevo o renovado.
                    $idCertificado = DB::table(
                        'certificadosxsistemas'
                    )->insertGetId([

                        'id_sistema' => $sistema->id,

                        'emisor' => $resultado['emisor'],

                        'titular' => $resultado['titular'],

                        'numero_serie' => $resultado['numero_serie'],

                        'huella_sha256' => $resultado['huella_sha256'],

                        'fecha_emision' => $resultado['fecha_emision'],

                        'fecha_vencimiento' => $resultado['fecha_vencimiento'],

                        'origen' => 'AUTOMATICO',

                        'fecha_deteccion' => now('UTC'),

                        'created_at' => now('UTC'),
                    ]);
                }

                // Registrar verificación.
                DB::table('verificaciones_ssl')->insert([

                    'id_sistema' => $sistema->id,

                    'id_certificado' => $idCertificado,

                    'fecha_verificacion' => $resultado['fecha_verificacion'],

                    'resultado' => $resultado['resultado'],

                    'dias_restantes' => $resultado['dias_restantes'],

                    'mensaje_error' => $resultado['mensaje_error'],

                    'created_at' => now('UTC'),
                ]);

                return $idCertificado;
            });

            return [

                'success' => true,

                'id_sistema' => $sistema->id,

                'sistema' => $sistema->nombre,

                'id_certificado' => $idCertificado,

                'resultado' => $resultado,
            ];
        } catch (\Throwable $e) {

            Log::error(
                'Error verificando certificado SSL',
                [
                    'id_sistema' => $sistema->id,
                    'dominio' => $sistema->dominio,
                    'error' => $e->getMessage(),
                ]
            );

            // Conservar información anterior del certificado.
            // Registrar únicamente el fallo de verificación.
            DB::table('verificaciones_ssl')->insert([

                'id_sistema' => $sistema->id,

                'id_certificado' => null,

                'fecha_verificacion' => $fechaVerificacion,

                'resultado' => 'ERROR',

                'dias_restantes' => null,

                'mensaje_error' => $e->getMessage(),

                'created_at' => now('UTC'),
            ]);

            return [

                'success' => false,

                'id_sistema' => $sistema->id,

                'sistema' => $sistema->nombre,

                'mensaje' => $e->getMessage(),
            ];
        }
    }
}
