<?php

namespace App\Http\Controllers\Sistemas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\QueryException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Services\SSL\MonitoreoSSLService;

class CertificadosController extends Controller
{
    public function index()
    {
        return view('sistemas.certificados');
    }

    public function obtenerMonitoreoSSL(Request $request)
    {
        try {
            $datos = DB::select(
                'CALL SP_OBTENER_MONITOREO_SSL(?, ?)',
                [
                    $request->input('buscador', ''),
                    $request->input('estado', '')
                ]
            );

            return response()->json([
                'success' => true,
                'data' => $datos
            ]);
        } catch (\Throwable $e) {

            Log::error('Error al obtener monitoreo SSL', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'data' => [],
                'message' => 'No fue posible obtener los certificados SSL.'
            ], 500);
        }
    }

    public function verificarCertificado(
        Request $request,
        MonitoreoSSLService $monitor
    ) {
        try {
            $request->validate([
                'id_sistema' => 'required|integer|exists:sistemas,id',
            ]);

            $resultado = $monitor->verificarSistema(
                (int) $request->id_sistema
            );

            return response()->json([
                'success' => $resultado['success'],
                'message' => $resultado['success']
                    ? 'Certificado verificado correctamente.'
                    : ($resultado['mensaje'] ?? 'No fue posible verificar el certificado.'),
                'data' => $resultado,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al verificar certificado SSL', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al verificar el certificado.',
            ], 500);
        }
    }
}
