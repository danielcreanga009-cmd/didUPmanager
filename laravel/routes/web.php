<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompitiController;
use App\Http\Controllers\VotiController;
use App\Http\Controllers\AuthController;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::middleware('auth')->group(function () {

    Route::get('/compiti', [CompitiController::class, 'compiti']);

    Route::get('/voti', [VotiController::class, 'voti'])->name('voti');

    Route::get('/api/voti', [VotiController::class, 'getVoti']);

    Route::get('/voti/esporta/mensile', [VotiController::class, 'esportaVotiMensili'])->name('voti.esporta.mensile');

    Route::get('/voti/{materia}', [VotiController::class, 'votiMateria']);

    Route::get('/api/voti/{materia}', [VotiController::class, 'getVotiMateria']);

    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');


});


Route::get('/login', [AuthController::class, 'login'])->name('login');

Route::post('/login', [AuthController::class, 'checkAccount'])->name('checkAccount');

