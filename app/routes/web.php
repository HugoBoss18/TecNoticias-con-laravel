<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PortalController;
use App\Http\Middleware\ExigirCambioPassword;
use Illuminate\Support\Facades\Route;

// ---------- Portal público (URL original) ----------
Route::get('/tecnoticias.php', [PortalController::class, 'index'])->name('portal');
Route::get('/portal/buscar', [PortalController::class, 'buscar'])->name('portal.buscar');

// ---------- Login (URL original) ----------
Route::middleware('guest')->group(function () {
    Route::get('/login.php', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('/login.php', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

// ---------- Panel (requiere sesión) ----------
Route::middleware(['auth', ExigirCambioPassword::class])->group(function () {
    Route::get('/', [PanelController::class, 'index'])->name('panel');
    Route::get('/panel/buscar', [PanelController::class, 'buscar'])->name('panel.buscar');

    Route::get('/cambiar-password', [PasswordController::class, 'editar'])->name('password.editar');
    Route::put('/cambiar-password', [PasswordController::class, 'actualizar'])->name('password.actualizar');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
