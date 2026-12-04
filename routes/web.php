<?php

//esto trae las herramientas que se van a usar
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PanelController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\RecuperarContrasenaController;
use App\Http\Controllers\EditarUsuarioController;

//Solo para quien no ha iniciado sesión
Route::middleware('guest')->group(function(){
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
    ->name('login.enviar')
    ->middleware('throttle:5,1'); //maximo 5 intentos en un minuto

    Route::get('/registro', [AuthController::class, 'mostrarRegistro'])->name('registro');
    Route::post('/registro', [AuthController::class, 'registro'])->name('registro.enviar');

    //Rutas para recuperar contraseña
    Route::get('/olvide-contrasena', [RecuperarContrasenaController::class, 'mostrarSolicitud'])->name('password.request');
    Route::post('/olvide-contrasena', [RecuperarContrasenaController::class, 'enviarEnlace'])->name('password.email')
    ->middleware('throttle:3,1'); //maximo 5 intentos en un minuto
    Route::get('/restablecer-contrasena/{token}', [RecuperarContrasenaController::class, 'mostrarRestablecer'])->name('password.reset');
    Route::post('/restablecer-contrasena', [RecuperarContrasenaController::class, 'restablecer'])->name('password.update');
});


//Solo para quien si ha iniciado sesión
Route::middleware('auth')->group(function(){
    Route::get('/', [PanelController::class, 'index'])->name('panel');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::patch('/perfil', [EditarUsuarioController::class, 'editarPerfil'])->name('perfil.actualizar');
    
    Route::get('/tareas', [TareaController::class, 'index']);
    Route::post('/tareas', [TareaController::class, 'store']);
    Route::put('/tareas/{id}', [TareaController::class, 'update']);
    Route::patch('/tareas/{id}/estado', [TareaController::class, 'actualizarEstado']);
    Route::delete('/tareas/{id}', [TareaController::class, 'destroy']);

    Route::get('/categorias', [CategoriaController::class, 'index']);
    Route::post('/categorias', [CategoriaController::class, 'store']);
    Route::put('/categorias/{id}', [CategoriaController::class, 'update']);
    Route::delete('/categorias/{id}', [CategoriaController::class, 'destroy']);
});