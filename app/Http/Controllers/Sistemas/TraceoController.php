<?php

namespace App\Http\Controllers\Sistemas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TraceoController extends Controller
{
    public function index()
    {
        return view('sistemas.traceo');
    }
}
