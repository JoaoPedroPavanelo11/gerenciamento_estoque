<?php

use App\Http\Controllers\AssistenteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\FornecedorController;
use App\Http\Controllers\HistoricoController;
use App\Http\Controllers\LixeiraController;
use App\Http\Controllers\MovimentacaoController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\RelatorioController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// So quem NAO esta logado acessa login e cadastro
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'entrar'])->middleware('throttle:5,1');
    Route::get('/cadastro', [AuthController::class, 'cadastro']);
    Route::post('/cadastro', [AuthController::class, 'cadastrar']);
});

// Daqui para baixo precisa estar logado
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'sair']);

    Route::get('/produtos', [ProdutoController::class, 'index']);
    Route::get('/produtos/create', [ProdutoController::class, 'create']);
    Route::get('/produtos/exportar', [ProdutoController::class, 'exportar']);
    // Historico do proprio estoque (so o dono ve, quem entra pela chave nao tem acesso)
    Route::get('/produtos/historico', [HistoricoController::class, 'index']);
    Route::post('/produtos', [ProdutoController::class, 'store']);

    Route::get('/produtos/lixeira', [LixeiraController::class, 'index']);
    Route::put('/produtos/lixeira/{id}/restaurar', [LixeiraController::class, 'restaurar'])->whereNumber('id');
    Route::delete('/produtos/lixeira/{id}', [LixeiraController::class, 'excluir'])->whereNumber('id');

    // Produtos antigos que ainda estão sem categoria
    Route::get('/produtos/categorias', [CategoriaController::class, 'organizar']);
    Route::put('/produtos/categorias', [CategoriaController::class, 'salvar']);

    Route::get('/produtos/relatorio', [RelatorioController::class, 'index']);
    Route::post('/produtos/relatorio/pdf', [RelatorioController::class, 'gerar']);
    Route::delete('/produtos/relatorio', [RelatorioController::class, 'limpar']);
    Route::post('/produtos/relatorio/{id}', [RelatorioController::class, 'adicionar'])->whereNumber('id');
    Route::delete('/produtos/relatorio/{id}', [RelatorioController::class, 'remover'])->whereNumber('id');
    Route::get('/produtos/relatorio/{id}/baixar', [RelatorioController::class, 'baixar'])->whereNumber('id');
    Route::get('/produtos/relatorio/{id}/status', [RelatorioController::class, 'status'])->whereNumber('id');

    // whereNumber: so aceita ID numerico (/produtos/abc/edit vira 404 em vez de erro)
    Route::get('/produtos/{id}/edit', [ProdutoController::class, 'edit'])->whereNumber('id');
    Route::put('/produtos/{id}', [ProdutoController::class, 'update'])->whereNumber('id');
    Route::delete('/produtos/{id}', [ProdutoController::class, 'destroy'])->whereNumber('id');

    // Entrada, saída e ajuste de estoque (so o dono do produto)
    Route::get('/produtos/{id}/movimentacoes', [MovimentacaoController::class, 'index'])->whereNumber('id');
    Route::post('/produtos/{id}/movimentacoes', [MovimentacaoController::class, 'store'])->whereNumber('id');
    Route::put('/produtos/{id}/custo', [ProdutoController::class, 'informarCusto'])->whereNumber('id');

    Route::get('/fornecedores', [FornecedorController::class, 'index']);
    Route::get('/fornecedores/create', [FornecedorController::class, 'create']);
    Route::post('/fornecedores', [FornecedorController::class, 'store']);
    Route::get('/fornecedores/{id}/edit', [FornecedorController::class, 'edit'])->whereNumber('id');
    Route::put('/fornecedores/{id}', [FornecedorController::class, 'update'])->whereNumber('id');
    Route::delete('/fornecedores/{id}', [FornecedorController::class, 'destroy'])->whereNumber('id');

    // Assistente da lateral: propõe a ação e só altera o estoque depois do Confirmar
    Route::get('/assistente/opcoes', [AssistenteController::class, 'opcoes']);
    Route::post('/assistente/propor', [AssistenteController::class, 'propor'])->middleware('throttle:30,1');
    Route::post('/assistente/confirmar', [AssistenteController::class, 'confirmar']);
    Route::post('/assistente/cancelar', [AssistenteController::class, 'cancelar']);

    // Estoque de outras empresas (precisa da chave de acesso)
    Route::post('/empresas/acessar', [ProdutoController::class, 'acessar'])->middleware('throttle:10,1');
    Route::get('/empresas/{usuario}/produtos', [ProdutoController::class, 'empresa']);
    Route::post('/chave-acesso/trocar', [ProdutoController::class, 'trocarChave']);
});
