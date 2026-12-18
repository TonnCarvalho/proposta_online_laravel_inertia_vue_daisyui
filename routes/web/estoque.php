<?php

use App\Http\Controllers\Web\Estoque\ImportarController;
use App\Http\Controllers\Web\Estoque\EstoqueConsultaController;
use App\Http\Controllers\Web\Estoque\HistoricoEstoqueController;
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

        Route::post('/historico', [HistoricoEstoqueController::class, 'store'])
            ->name('estoque.historico.store');

        Route::get('/historico/{seuNumero}', [HistoricoEstoqueController::class, 'index'])
            ->where('seuNumero', '[A-Za-z0-9-]+')
            ->name('estoque.historico.index');

        Route::get('/historico/{seuNumero}/{arquivo}', [HistoricoEstoqueController::class, 'download'])
            ->where('seuNumero', '[A-Za-z0-9-]+')
            ->where('arquivo', '[A-Za-z0-9_-]+\.xlsx')
            ->name('estoque.historico.download');

        Route::delete('/historico/{seuNumero}/{arquivo}', [HistoricoEstoqueController::class, 'destroy'])
            ->where('seuNumero', '[A-Za-z0-9-]+')
            ->where('arquivo', '[A-Za-z0-9_-]+\.xlsx')
            ->name('estoque.historico.destroy');
    });
