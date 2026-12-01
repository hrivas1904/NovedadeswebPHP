<?php

namespace App\Http\Controllers\Sistemas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CertificadosController extends Controller
{
    public function index()
    {
        return view('sistemas.certificados');
    }
}
