<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\api\CharlaController;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\ReservaController;
use App\Http\Controllers\api\AsistenciaController;

Route::get('/charlas', [CharlaController::class, 'index']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/reserva', [ReservaController::class, 'reserva']);
Route::get('/reserva/{id_usuario}', [ReservaController::class, 'reserva']);
Route::post('/ReservaCharla', [ReservaController::class, 'ReservaCharla']);
Route::delete('/cancelarReserva/{id_reserva}', [ReservaController::class, 'cancelarReserva']);
Route::get('/asistencias/{id_usuario}', [AsistenciaController::class, 'asistencias']);
Route::post('/asistencias', [AsistenciaController::class, 'registrarAsistencia']);
Route::post('/register/solicitar', [AuthController::class, 'solicitarRegistro'])
    ->middleware('throttle:5,1');
Route::post('/register/verificar', [AuthController::class, 'verificarRegistro'])
    ->middleware('throttle:10,1');