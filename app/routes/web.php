<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Portal público: conserva la URL original tecnoticias.php?idn=
Route::get('/tecnoticias.php', [\App\Http\Controllers\PortalController::class, 'index'])->name('portal');
Route::get('/portal/buscar', [\App\Http\Controllers\PortalController::class, 'buscar'])->name('portal.buscar');
