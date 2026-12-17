<?php

namespace App\Http\Controllers;

class PanelController extends Controller
{
    // Por ahora solo la bienvenida; el listado de noticias va en el siguiente paso
    public function index()
    {
        return view('panel.index');
    }
}
