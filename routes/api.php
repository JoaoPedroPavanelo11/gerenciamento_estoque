<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MovimentacaoController;
use App\Http\Controllers\Api\ProdutoController;
use Illuminate\Support\Facades\Route;

// Todas as rotas daqui começam com /api (o Laravel coloca o prefixo sozinho)

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/produtos', [ProdutoController::class, 'index']);
    Route::get('/produtos/{id}', [ProdutoController::class, 'show'])->whereNumber('id');
    Route::post('/produtos/{id}/movimentacoes', [MovimentacaoController::class, 'store'])->whereNumber('id');
});
