<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\SSL\MonitoreoSSLService;

class VerificarCertificadosSSL extends Command
{
    protected $signature = 'ssl:verificar
                            {id? : ID del sistema a verificar}';

    protected $description = 'Verifica los certificados SSL/TLS de los sistemas activos';

    public function handle(
        MonitoreoSSLService $monitor
    ): int {

        $idSistema = $this->argument('id');

        $query = DB::table('sistemas')
            ->where('estado', 1)
            ->whereNull('deleted_at');

        if ($idSistema !== null) {

            $query->where('id', $idSistema);
        }

        $sistemas = $query
            ->orderBy('id')
            ->get();

        if ($sistemas->isEmpty()) {

            $this->warn(
                'No se encontraron sistemas activos para verificar.'
            );

            return self::SUCCESS;
        }

        $correctos = 0;
        $errores = 0;

        foreach ($sistemas as $sistema) {

            $this->line(
                "Verificando: {$sistema->nombre}"
            );

            try {

                $resultado = $monitor->verificarSistema(
                    $sistema->id
                );

                if (
                    $resultado['success'] &&
                    $resultado['resultado']['resultado'] === 'CORRECTO'
                ) {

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

                $this->error(
                    "ERROR - {$sistema->dominio}: {$e->getMessage()}"
                );
            }
        }

        $this->newLine();

        $this->info(
            "Verificación finalizada. Correctos: {$correctos} | Errores: {$errores}"
        );

        return $errores === 0
            ? self::SUCCESS
            : self::FAILURE;
    }
}
