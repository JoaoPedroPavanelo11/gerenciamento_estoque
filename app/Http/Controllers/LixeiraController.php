<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LixeiraController extends Controller
{
    public function index(Request $request)
    {
        $produtos = $request->user()->produtos()
            ->onlyTrashed()
            ->with('categoria')
            ->latest('deleted_at')
            ->get();

        return view('lixeira.index', ['produtos' => $produtos]);
    }

    public function restaurar(Request $request, int $id)
    {
        $produto = $request->user()->produtos()->onlyTrashed()->findOrFail($id);

        $produto->restore();

        return redirect('/produtos/lixeira')->with('msg', "\"{$produto->nome}\" voltou para o estoque.");
    }

    public function excluir(Request $request, int $id)
    {
        $produto = $request->user()->produtos()->onlyTrashed()->findOrFail($id);

        $produto->forceDelete();

        return redirect('/produtos/lixeira')->with('msg', "\"{$produto->nome}\" foi apagado de vez.");
    }
}
