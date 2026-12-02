<?php

namespace App\Services\SSL;

use Carbon\Carbon;
use Exception;

class VerificadorSSLService
{
    public function verificar(
        string $dominio,
        int $puerto = 443
    ): array {

        $dominio = strtolower(trim($dominio));

        // Validar destino y resolver IP.
        $ip = $this->resolverDestino($dominio, $puerto);

        // Obtener certificado presentado por el servidor.
        $certificado = $this->obtenerCertificado(
            $ip,
            $dominio,
            $puerto,
            false
        );

        if (!$certificado) {
            throw new Exception(
                'No fue posible obtener el certificado SSL.'
            );
        }

        // Analizar información X.509.
        $datos = openssl_x509_parse($certificado);

        if ($datos === false) {
            throw new Exception(
                'No se pudo analizar el certificado SSL.'
            );
        }

        $fechaEmision = Carbon::createFromTimestamp(
            $datos['validFrom_time_t'],
            'UTC'
        );

        $fechaVencimiento = Carbon::createFromTimestamp(
            $datos['validTo_time_t'],
            'UTC'
        );

        $ahora = Carbon::now('UTC');

        $diasRestantes = (int) $ahora
            ->copy()
            ->startOfDay()
            ->diffInDays(
                $fechaVencimiento->copy()->startOfDay(),
                false
            );

        $diasAdvertencia = config(
            'ssl_monitor.dias_advertencia',
            30
        );

        $diasCritico = config(
            'ssl_monitor.dias_critico',
            7
        );

        // Determinar estado de vencimiento.
        $estado = match (true) {

            $fechaVencimiento->lte($ahora) => 'VENCIDO',

            $diasRestantes <= $diasCritico => 'CRITICO',

            $diasRestantes <= $diasAdvertencia => 'ADVERTENCIA',

            default => 'VIGENTE',
        };

        // Huella única del certificado.
        $huella = openssl_x509_fingerprint(
            $certificado,
            'sha256'
        );

        if ($huella === false) {
            throw new Exception(
                'No fue posible calcular la huella del certificado.'
            );
        }

        // Comprobar confianza, cadena y nombre del dominio.
        $validacion = $this->obtenerCertificado(
            $ip,
            $dominio,
            $puerto,
            true
        );

        $certificadoValido = $validacion !== false;

        return [

            'success' => true,

            'dominio' => $dominio,

            'puerto' => $puerto,

            'titular' => $datos['subject']['CN'] ?? null,

            'emisor' => $datos['issuer']['O']
                ?? $datos['issuer']['CN']
                ?? 'DESCONOCIDO',

            'numero_serie' => $datos['serialNumberHex']
                ?? $datos['serialNumber']
                ?? null,

            'huella_sha256' => strtolower($huella),

            'fecha_emision' => $fechaEmision
                ->format('Y-m-d H:i:s'),

            'fecha_vencimiento' => $fechaVencimiento
                ->format('Y-m-d H:i:s'),

            'dias_restantes' => $diasRestantes,

            'estado_ssl' => $estado,

            'certificado_valido' => $certificadoValido,

            'resultado' => $certificadoValido
                ? 'CORRECTO'
                : 'ERROR',

            'mensaje_error' => $certificadoValido
                ? null
                : 'El certificado no superó la validación TLS de confianza, cadena o dominio.',

            'fecha_verificacion' => Carbon::now('UTC')
                ->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Validar hostname, puerto y dirección de destino.
     */
    private function resolverDestino(
        string $dominio,
        int $puerto
    ): string {

        if ($puerto < 1 || $puerto > 65535) {
            throw new Exception(
                'El puerto indicado no es válido.'
            );
        }

        // Solo hostnames DNS, sin esquemas ni rutas.
        if (
            strlen($dominio) > 253 ||
            !preg_match(
                '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                $dominio
            )
        ) {
            throw new Exception(
                'El dominio ingresado no tiene un formato válido.'
            );
        }

        $permitidos = config(
            'ssl_monitor.allowed_domains',
            []
        );

        $autorizado = false;

        foreach ($permitidos as $permitido) {

            $permitido = strtolower(
                trim($permitido)
            );

            if ($permitido === '') {
                continue;
            }

            if (
                $dominio === $permitido ||
                str_ends_with(
                    $dominio,
                    '.' . $permitido
                )
            ) {
                $autorizado = true;
                break;
            }
        }

        if (!$autorizado) {
            throw new Exception(
                'El dominio no está autorizado para monitoreo.'
            );
        }

        // Resolver registros IPv4.
        $direcciones = gethostbynamel($dominio);

        if (!$direcciones) {
            throw new Exception(
                'No se pudo resolver el dominio.'
            );
        }

        // Validar todas las direcciones obtenidas.
        foreach ($direcciones as $ip) {

            if (!filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_IPV4 |
                    FILTER_FLAG_NO_PRIV_RANGE |
                    FILTER_FLAG_NO_RES_RANGE
            )) {
                throw new Exception(
                    'El dominio resuelve a una dirección no permitida.'
                );
            }
        }

        // Utilizar la IP validada, sin resolver nuevamente
        // el dominio durante la conexión.
        return $direcciones[0];
    }

    /**
     * Establecer conexión TLS y obtener certificado.
     */
    private function obtenerCertificado(
        string $ip,
        string $dominio,
        int $puerto,
        bool $validar
    ): mixed {

        $contexto = stream_context_create([
            'ssl' => [

                'capture_peer_cert' => true,

                'SNI_enabled' => true,

                'SNI_server_name' => $dominio,

                'peer_name' => $dominio,

                'verify_peer' => $validar,

                'verify_peer_name' => $validar,

                'allow_self_signed' => false,
            ],
        ]);

        $timeout = config(
            'ssl_monitor.timeout',
            8
        );

        $conexion = @stream_socket_client(
            "ssl://{$ip}:{$puerto}",
            $errno,
            $error,
            $timeout,
            STREAM_CLIENT_CONNECT,
            $contexto
        );

        if (!$conexion) {

            if ($validar) {
                return false;
            }

            throw new Exception(
                "Error de conexión TLS: {$error}"
            );
        }

        $parametros = stream_context_get_params(
            $conexion
        );

        fclose($conexion);

        return $parametros['options']['ssl']['peer_certificate']
            ?? false;
    }
}
