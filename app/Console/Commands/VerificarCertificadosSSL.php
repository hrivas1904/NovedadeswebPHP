<?php

namespace App\Console\Commands;

use App\Services\SSL\MonitoreoSSLService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VerificarCertificadosSSL extends Command
{
    protected $signature = 'ssl:verificar
        {id? : ID del sistema}
        {--automatico : Registra la ejecución programada}';

    protected $description = 'Verifica certificados SSL/TLS';

    public function handle(MonitoreoSSLService $monitor): int
    {
        $idSistema = $this->argument('id');
        $automatico = (bool) $this->option('automatico');

        $idEjecucion = null;
        $correctos = 0;
        $errores = 0;
        $total = 0;
        $mensajeError = null;

        try {
            // Registrar inicio solamente para ejecuciones automáticas.
            if ($automatico) {
                $idEjecucion = DB::table(
                    'ssl_ejecuciones_automaticas'
                )->insertGetId([
                    'fecha_inicio' => now('UTC'),
                    'estado' => 'EJECUTANDO',
                    'created_at' => now('UTC'),
                ]);
            }

            $query = DB::table('sistemas')
                ->where('estado', 1)
                ->whereNull('deleted_at');

            if ($idSistema !== null) {
                $query->where('id', (int) $idSistema);
            }

            $sistemas = $query->orderBy('id')->get();
            $total = $sistemas->count();

            if ($total === 0) {
                $this->warn('No hay sistemas para verificar.');
            }

            foreach ($sistemas as $sistema) {
                $this->line(
                    "Verificando: {$sistema->nombre}"
                );

                try {
                    $resultado = $monitor->verificarSistema(
                        $sistema->id
                    );

                    $valido = $resultado['success']
                        && (
                            $resultado['resultado']['resultado']
                            ?? null
                        ) === 'CORRECTO';

                    if ($valido) {
                        $correctos++;
                        $this->info(
                            "OK - {$sistema->dominio}"
                        );
                    } else {
                        $errores++;

                        $this->error(
                            "ERROR - {$sistema->dominio}"
                        );
                    }
                } catch (\Throwable $e) {
                    $errores++;

                    Log::error('Error monitoreo SSL', [
                        'id_sistema' => $sistema->id,
                        'error' => $e->getMessage(),
                    ]);

                    $this->error(
                        "ERROR - {$sistema->dominio}"
                    );
                }
            }
        } catch (\Throwable $e) {
            $mensajeError = $e->getMessage();

            Log::error('Error general monitoreo SSL', [
                'error' => $mensajeError,
            ]);

            $this->error($mensajeError);
        }

        $exitoso = $mensajeError === null
            && $total > 0
            && $errores === 0;

        if ($automatico && $idEjecucion !== null) {
            try {
                DB::table('ssl_ejecuciones_automaticas')
                    ->where('id', $idEjecucion)
                    ->update([
                        'fecha_fin' => now('UTC'),
                        'estado' => $exitoso
                            ? 'FINALIZADO'
                            : 'ERROR',
                        'total_sistemas' => $total,
                        'verificaciones_correctas' => $correctos,
                        'verificaciones_error' => $errores,
                        'mensaje_error' => $mensajeError,
                    ]);
            } catch (\Throwable $e) {
                Log::error(
                    'No se pudo cerrar ejecución SSL',
                    ['error' => $e->getMessage()]
                );

                return self::FAILURE;
            }
        }

        $this->info(
            "Finalizado. Correctos: {$correctos} | "
                . "Errores: {$errores}"
        );

        return $exitoso
            ? self::SUCCESS
            : self::FAILURE;
    }
}
