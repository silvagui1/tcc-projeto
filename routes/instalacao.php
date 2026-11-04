<?php

use App\Http\Controllers\InstalacaoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Instalação pelo navegador
|--------------------------------------------------------------------------
|
| Primeiro acesso numa hospedagem sem terminal: cria as tabelas e o
| administrador. Só funciona enquanto não existe nenhum admin (ver
| App\Http\Middleware\VerificarInstalacao e InstalacaoController).
|
*/

Route::get('/instalar', [InstalacaoController::class, 'form'])->name('instalar');
Route::post('/instalar', [InstalacaoController::class, 'instalar'])->middleware('throttle:10,1')->name('instalar.salvar');
