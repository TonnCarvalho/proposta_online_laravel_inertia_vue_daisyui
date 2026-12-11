<?php
use App\Http\Controllers\Web\Estoque\EstoqueController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('estoque')
    ->group(function () {

        Route::get('/', [EstoqueController::class, 'index'])
            ->name('estoque.index');
    });