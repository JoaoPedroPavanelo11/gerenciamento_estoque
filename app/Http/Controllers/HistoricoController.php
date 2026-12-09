<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HistoricoController extends Controller
{
    // Painel do dono: mostra so o historico dos produtos do usuario logado.
    // Quem entrou no estoque de outra empresa pela chave de acesso nunca ve o historico dela,
    // porque aqui a busca é sempre pelo $request->user() (o proprio usuario), nunca por outro ID
    public function index(Request $request)
    {
        $historico = $request->user()->historicoProdutos()
            ->orderByDesc('id') // mais recente primeiro
            ->paginate(20);

        return view('historico.index', compact('historico'));
    }
}
