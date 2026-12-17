<?php

use App\Http\Controllers\Web\Estoque\EnviarController;
use App\Http\Controllers\Web\Estoque\EstoqueConsultaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('estoque')
    ->group(function () {

        Route::get('/consulta', [EstoqueConsultaController::class, 'index'])
            ->name('estoque.consulta');

        Route::get('/buscar', [EstoqueConsultaController::class, 'buscarPorSeuNumero'])
            ->name('estoque.buscarPorSeuNumero');

        Route::get('/enviar', [EnviarController::class, 'index'])->name('estoque.enviar');

        Route::post('/enviar', [EnviarController::class, 'store'])->name('estoque.enviar.store');
        
        Route::get('/enviar/progresso', [EnviarController::class, 'progresso'])->name('estoque.enviar.progresso');
    });
