<?php

namespace App\Services\Compras;

use App\Services\NotificacionEmailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;

class NotificacionPedidoCompraService
{
    private const ID_ADMINISTRACION = 6;
    private const ID_GERENTE = 5;

    private const MODULO = 'COMPRAS';

    /*
    |--------------------------------------------------------------------------
    | PEDIDO REGISTRADO
    |--------------------------------------------------------------------------
    */

    public static function pedidoRegistrado(int $pedidoId): void
    {
        try {

            $pedido = self::obtenerPedido($pedidoId);

            switch ($pedido->autorizacion) {

                case 'PENDIENTE':

                    self::notificar(
                        $pedido,
                        self::ID_ADMINISTRACION,
                        'NUEVO_PEDIDO',
                        'Nuevo pedido de compra',
                        'Nuevo pedido pendiente de autorización',
                        'Se ha registrado un nuevo pedido de compra que requiere su revisión y autorización.'
                    );

                    break;

                case 'APROBADA':

                    self::notificar(
                        $pedido,
                        $pedido->solicitante_id,
                        'PEDIDO_AUTOAPROBADO',
                        'Pedido de compra aprobado',
                        'Tu pedido fue aprobado automáticamente',
                        'Tu pedido de compra ha sido aprobado automáticamente por el sistema.'
                    );

                    self::notificarMercadoLibre($pedido, 'PEDIDO_AUTOAPROBADO_ML');

                    break;

                case 'REQUIERE AUTORIZACIÓN GERENTE':

                    self::notificarDerivacion($pedido, true);

                    break;
            }
        } catch (Throwable $e) {

            self::registrarError(
                $pedidoId,
                'PEDIDO_REGISTRADO',
                $e
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | APROBACIÓN ADMINISTRATIVA
    |--------------------------------------------------------------------------
    */

    public static function pedidoAprobado(int $pedidoId): void
    {
        try {

            $pedido = self::obtenerPedido($pedidoId);

            switch ($pedido->autorizacion) {

                case 'APROBADA':

                    self::notificar(
                        $pedido,
                        $pedido->solicitante_id,
                        'PEDIDO_APROBADO_ADMINISTRACION',
                        'Pedido de compra aprobado',
                        'Tu pedido de compra fue aprobado',
                        'Tu pedido de compra ha sido aprobado por Administración.'
                    );

                    self::notificarMercadoLibre($pedido, 'PEDIDO_APROBADO_ADMINISTRACION_ML');

                    break;

                case 'REQUIERE AUTORIZACIÓN GERENTE':

                    self::notificarDerivacion($pedido);

                    break;
            }
        } catch (Throwable $e) {

            self::registrarError(
                $pedidoId,
                'PEDIDO_APROBADO',
                $e
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | APROBACIÓN GERENCIAL
    |--------------------------------------------------------------------------
    */

    public static function pedidoAprobadoGerente(int $pedidoId): void
    {
        try {

            $pedido = self::obtenerPedido($pedidoId);

            if (
                $pedido->autorizacion !== 'APROBADA' ||
                $pedido->autorizacion_gerente !== 'APROBADA'
            ) {
                return;
            }

            self::notificar(
                $pedido,
                $pedido->solicitante_id,
                'PEDIDO_APROBADO_GERENCIA',
                'Pedido de compra aprobado por Gerencia',
                'Tu pedido fue aprobado por Gerencia',
                'Gerencia ha aprobado tu pedido de compra.'
            );

            self::notificarMercadoLibre($pedido, 'PEDIDO_APROBADO_GERENCIA_ML');
        } catch (Throwable $e) {

            self::registrarError(
                $pedidoId,
                'PEDIDO_APROBADO_GERENCIA',
                $e
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PEDIDO RECHAZADO
    |--------------------------------------------------------------------------
    */

    public static function pedidoRechazado(int $pedidoId): void
    {
        try {

            $pedido = self::obtenerPedido($pedidoId);

            if ($pedido->autorizacion !== 'RECHAZADA') {
                return;
            }

            $datosAdicionales = [];

            $motivo = trim((string) $pedido->motivoRechazo);

            if (
                $motivo !== '' &&
                strtolower($motivo) !== 'null'
            ) {
                $datosAdicionales['Motivo del rechazo'] = $motivo;
            }

            self::notificar(
                $pedido,
                $pedido->solicitante_id,
                'PEDIDO_RECHAZADO',
                'Pedido de compra rechazado',
                'Tu pedido de compra fue rechazado',
                'Tu pedido de compra ha sido rechazado.',
                $datosAdicionales
            );
        } catch (Throwable $e) {

            self::registrarError(
                $pedidoId,
                'PEDIDO_RECHAZADO',
                $e
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | DERIVACIÓN A GERENCIA
    |--------------------------------------------------------------------------
    */

    private static function notificarDerivacion(
        object $pedido,
        bool $automatica = false
    ): void {

        // NOTIFICAR AL GERENTE
        self::notificar(
            $pedido,
            self::ID_GERENTE,
            $automatica
                ? 'PEDIDO_AUTODERIVADO_GERENCIA'
                : 'PEDIDO_PENDIENTE_GERENCIA',
            'Pedido pendiente de autorización gerencial',
            'Nuevo pedido pendiente de autorización',
            'Se ha derivado un pedido de compra a Gerencia para su revisión y autorización.'
        );

        // NOTIFICAR AL SOLICITANTE
        self::notificar(
            $pedido,
            $pedido->solicitante_id,
            $automatica
                ? 'PEDIDO_AUTODERIVADO_SOLICITANTE'
                : 'PEDIDO_DERIVADO_SOLICITANTE',
            'Pedido de compra derivado a Gerencia',
            'Tu pedido fue derivado a Gerencia',
            'Tu pedido de compra fue derivado a Gerencia y se encuentra pendiente de autorización.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | COMPRA POR MERCADO LIBRE
    |--------------------------------------------------------------------------
    | Un pedido aprobado con mercadoLibre = 1 también se avisa a quien hace
    | las compras por ML (config mail.compras_mercado_libre).
    */

    private static function notificarMercadoLibre(object $pedido, string $evento): void
    {
        if ((int) $pedido->mercadoLibre !== 1) {
            return;
        }

        $destinatario = config('mail.compras_mercado_libre');

        if (!filter_var($destinatario, FILTER_VALIDATE_EMAIL)) {

            Log::warning(
                'Sin correo válido para compras por Mercado Libre',
                [
                    'modulo' => self::MODULO,
                    'evento' => $evento,
                    'pedido_id' => $pedido->id
                ]
            );

            return;
        }

        self::enviarCorreo(
            $pedido,
            $destinatario,
            $evento,
            'Pedido aprobado para comprar por Mercado Libre',
            'Pedido aprobado para comprar por Mercado Libre',
            'Se aprobó un pedido de compra que se gestiona por Mercado Libre.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER INFORMACIÓN DEL PEDIDO
    |--------------------------------------------------------------------------
    */

    private static function obtenerPedido(int $pedidoId): object
    {
        $pedido = DB::table('pedidos_compras as pc')
            ->join(
                'users as u',
                'u.id',
                '=',
                'pc.solicitante_id'
            )
            ->select(
                'pc.id',
                'pc.fecha',
                'pc.prioridad',
                'pc.moneda',
                'pc.solicitante_id',
                'pc.autorizacion',
                'pc.autorizacion_gerente',
                'pc.requiere_aprobacion_gerente',
                'pc.motivoRechazo',
                'pc.mercadoLibre',
                'u.name as solicitante_nombre',
                'u.surname as solicitante_apellido'
            )
            ->where('pc.id', $pedidoId)
            ->first();

        if (!$pedido) {

            throw new \RuntimeException(
                "No se encontró el pedido de compra #{$pedidoId}."
            );
        }

        // OBTENER IMPORTE TOTAL
        $importes = DB::table('detalle_pedidos_compras')
            ->where('pedido_compra_id', $pedidoId)
            ->selectRaw("
                COUNT(*) AS cantidad_items,

                ROUND(
                    COALESCE(SUM(cantidad * precio), 0),
                    2
                ) AS importe_total,

                COALESCE(
                    SUM(
                        CASE
                            WHEN precio IS NULL THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS items_sin_precio
            ")
            ->first();

        $pedido->importe_total = $importes->importe_total;
        $pedido->items_sin_precio = $importes->items_sin_precio;
        $pedido->cantidad_items = $importes->cantidad_items;

        return $pedido;
    }

    /*
    |--------------------------------------------------------------------------
    | ENVIAR NOTIFICACIÓN A UN USUARIO
    |--------------------------------------------------------------------------
    */

    private static function notificar(
        object $pedido,
        int $usuarioId,
        string $evento,
        string $asunto,
        string $titulo,
        string $mensaje,
        array $datosAdicionales = []
    ): void {

        try {

            $usuario = DB::table('users')
                ->select('id', 'name', 'email')
                ->where('id', $usuarioId)
                ->first();

            // VALIDAR CORREO DEL DESTINATARIO
            if (
                !$usuario ||
                !filter_var(
                    $usuario->email,
                    FILTER_VALIDATE_EMAIL
                )
            ) {

                Log::warning(
                    'Usuario sin correo electrónico válido',
                    [
                        'modulo' => self::MODULO,
                        'evento' => $evento,
                        'pedido_id' => $pedido->id,
                        'usuario_id' => $usuarioId
                    ]
                );

                return;
            }

            self::enviarCorreo(
                $pedido,
                $usuario->email,
                $evento,
                $asunto,
                $titulo,
                $mensaje,
                $datosAdicionales
            );
        } catch (Throwable $e) {

            self::registrarError(
                $pedido->id,
                $evento,
                $e
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ENVIAR EL CORREO A UNA DIRECCIÓN
    |--------------------------------------------------------------------------
    */

    private static function enviarCorreo(
        object $pedido,
        string $destinatario,
        string $evento,
        string $asunto,
        string $titulo,
        string $mensaje,
        array $datosAdicionales = []
    ): void {

        try {

            // CONSTRUIR INFORMACIÓN DEL CORREO
            $datos = array_merge(
                self::obtenerDatosCorreo($pedido),
                $datosAdicionales
            );

            // ENVIAR MEDIANTE EL SERVICIO GENÉRICO
            $resultado = NotificacionEmailService::enviar([
                'modulo' => self::MODULO,
                'evento' => $evento,
                'referencia_id' => $pedido->id,
                'destinatario' => $destinatario,

                'asunto' => "HP3C - {$asunto} #{$pedido->id}",

                'titulo' => $titulo,

                'mensaje' => $mensaje,

                'datos' => $datos,

                'url' => url('/administracion/panelAdminView'),

                'texto_boton' => 'Ver pedidos de compras'
            ]);

            // REGISTRAR RESULTADO DEL SERVICIO
            if (!$resultado['success']) {

                Log::warning(
                    'No se pudo enviar la notificación de compra',
                    [
                        'pedido_id' => $pedido->id,
                        'destinatario' => $destinatario,
                        'evento' => $evento,
                        'resultado' => $resultado
                    ]
                );
            }
        } catch (Throwable $e) {

            self::registrarError(
                $pedido->id,
                $evento,
                $e
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CONSTRUIR INFORMACIÓN DEL CORREO
    |--------------------------------------------------------------------------
    */

    private static function obtenerDatosCorreo(
        object $pedido
    ): array {

        $apellido = trim(
            (string) $pedido->solicitante_apellido
        );

        if (strtolower($apellido) === 'null') {
            $apellido = '';
        }

        $solicitante = trim(
            $pedido->solicitante_nombre . ' ' . $apellido
        );

        return [
            'Número de pedido' => (string) $pedido->id,

            'Fecha de solicitud' => Carbon::parse(
                $pedido->fecha
            )->format('d/m/Y'),

            'Solicitante' => $solicitante,

            'Prioridad' => $pedido->prioridad,

            'Importe total' => self::formatearImporte($pedido),

            'Estado' => $pedido->autorizacion,

            'Compra por Mercado Libre' => (int) $pedido->mercadoLibre === 1 ? 'Sí' : 'No'
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | FORMATEAR IMPORTE
    |--------------------------------------------------------------------------
    */

    private static function formatearImporte(
        object $pedido
    ): string {

        if (
            $pedido->cantidad_items == 0 ||
            $pedido->items_sin_precio > 0
        ) {
            return 'Pendiente de cotización';
        }

        return $pedido->moneda . ' ' . number_format(
            (float) $pedido->importe_total,
            2,
            ',',
            '.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR ERRORES
    |--------------------------------------------------------------------------
    */

    private static function registrarError(
        int $pedidoId,
        string $evento,
        Throwable $e
    ): void {

        Log::error(
            'Error en notificación de pedido de compra',
            [
                'modulo' => self::MODULO,
                'pedido_id' => $pedidoId,
                'evento' => $evento,
                'error' => $e->getMessage()
            ]
        );
    }
}
