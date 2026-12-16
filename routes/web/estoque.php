<?php

use App\Http\Controllers\Web\Estoque\EstoqueConsultaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('estoque')
    ->group(function () {

        Route::get('/consulta', [EstoqueConsultaController::class, 'index'])
            ->name('estoque.consulta');

        Route::get('/buscar', [EstoqueConsultaController::class, 'buscarPorSeuNumero'])
            ->name('estoque.buscarPorSeuNumero');
    });
