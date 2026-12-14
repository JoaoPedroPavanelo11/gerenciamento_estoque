<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoriaController extends Controller
{
    // Produtos de antes da categoria ser obrigatória que ainda têm estoque
    public function organizar(Request $request)
    {
        $produtos = $request->user()->produtos()->semCategoriaComEstoque()->orderBy('nome')->get();

        if ($produtos->isEmpty()) {
            return redirect('/produtos');
        }

        return view('categorias.organizar', ['produtos' => $produtos, 'categorias' => Categoria::todas()]);
    }

    // Recebe categorias[id do produto] = id da categoria. Produto deixado em branco continua pendente
    public function salvar(Request $request)
    {
        $dados = $request->validate(
            [
                'categorias' => 'required|array',
                'categorias.*' => 'nullable|integer|exists:categorias,id',
            ],
            [
                'categorias.required' => 'Escolha a categoria de pelo menos um produto.',
                'categorias.*.integer' => 'Escolha uma categoria da lista.',
                'categorias.*.exists' => 'Escolha uma categoria da lista.',
            ]
        );

        $escolhas = collect($dados['categorias'])->filter();

        if ($escolhas->isEmpty()) {
            return back()->withErrors(['categorias' => 'Escolha a categoria de pelo menos um produto.']);
        }

        // Só produtos do próprio usuário e ainda sem categoria: id de outra empresa é ignorado
        $produtos = $request->user()->produtos()
            ->whereNull('categoria_id')
            ->whereIn('id', $escolhas->keys())
            ->get();

        DB::transaction(function () use ($produtos, $escolhas) {
            foreach ($produtos as $produto) {
                $produto->categoria_id = (int) $escolhas[$produto->id];
                $produto->save();
            }
        });

        $total = $produtos->count();
        $msg = $total === 1 ? '1 produto organizado.' : "{$total} produtos organizados.";

        if ($request->user()->produtos()->semCategoriaComEstoque()->exists()) {
            return redirect('/produtos/categorias')->with('msg', "{$msg} Faltam alguns, escolha a categoria deles abaixo.");
        }

        return redirect('/produtos')->with('msg', "{$msg} Todos os produtos em estoque têm categoria.");
    }
}
