<?php

use App\Http\Controllers\Web\Estoque\ImportarController;
use App\Http\Controllers\Web\Estoque\EstoqueConsultaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('estoque')
    ->group(function () {

        Route::get('/consulta', [EstoqueConsultaController::class, 'index'])
            ->name('estoque.consulta');

        Route::get('/buscar', [EstoqueConsultaController::class, 'buscarPorSeuNumero'])
            ->name('estoque.buscarPorSeuNumero');

        Route::get('/importar', [ImportarController::class, 'index'])->name('estoque.importar');

        Route::post('/importar', [ImportarController::class, 'store'])->name('estoque.importa.store');

        Route::get('/importar/progresso', [ImportarController::class, 'progresso'])->name('estoque.importar.progresso');
    });
