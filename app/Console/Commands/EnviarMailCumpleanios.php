<?php

namespace App\Console\Commands;

use App\Mail\CumpleaniosMail;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Mailable;

class EnviarMailCumpleanios extends Command
{
    protected $signature = 'cumpleanios:enviar-mail
                            {--fecha= : Fecha a procesar (AAAA-MM-DD). Por defecto, hoy}
                            {--simular : Muestra a quién le llegaría, sin enviar}';

    protected $description = 'Envía el saludo de cumpleaños a los colaboradores que cumplen años';

    public function handle()
    {
        $fecha = $this->option('fecha')
            ? Carbon::createFromFormat('Y-m-d', $this->option('fecha'))
            : now('America/Argentina/Salta');

        $personas = DB::select('CALL SP_CUMPLEANIOS_DEL_DIA(?)', [$fecha->toDateString()]);
        $enviados = 0;

        foreach ($personas as $p) {
            $nombre = mb_convert_case(mb_strtolower($p->nombre), MB_CASE_TITLE, 'UTF-8');

            if (!filter_var($p->correo, FILTER_VALIDATE_EMAIL)) {
                $this->warn("Legajo {$p->legajo}: sin correo válido.");
                continue;
            }

            if ($this->option('simular')) {
                $this->line("Legajo {$p->legajo} · {$p->apellido}, {$nombre} · {$p->correo}");
                continue;
            }

            try {
                Mail::to($p->correo)->send(new CumpleaniosMail($nombre));

                DB::statement('CALL SP_REGISTRAR_MAIL_CUMPLEANIOS(?, ?, ?)', [
                    $p->id_personal,
                    $fecha->year,
                    $p->correo,
                ]);

                $enviados++;
            } catch (\Throwable $e) {
                Log::error("Mail de cumpleaños, legajo {$p->legajo}: " . $e->getMessage());
                $this->error("Legajo {$p->legajo}: no se pudo enviar.");
            }
        }

        $this->info($fecha->toDateString() . ': ' . count($personas) . " cumpleaños, {$enviados} enviados.");

        return self::SUCCESS;
    }
}
