<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produto;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProdutoController extends Controller
{
    public function index(Request $request)
    {

        $query = Produto::query();
        if($request->filled('busca')){
            $query->where('nome', 'like', '%' .$request->input('busca'). '%');
        }

        $situacao = $request->input('situacao', []);
        //Função para filtrar o produto , ele precisa bater com pelo menos 1 situação marcada
        $query->where(function ($q) use ($situacao) {

            if(in_array('esgotado', $situacao)){
                $q->orWhere('quantidade', 0);
            }

            if(in_array('em_estoque', $situacao)){
                $q->orWhere('quantidade', '>=', 10);
            }

            if(in_array('baixo', $situacao)){
                $q->orWhere('quantidade', [1, 9]);
            }
        });
          
        if($request->filled('preco_max')){
            $query->where('preco', '<=', $request->input('preco_max'));
        }

        $produtos = $query->get();

        return view('produtos.index', compact('produtos'));

        // compact('produtos') pega a variavel $produtos e envia para view
    }

    public function create()
    {
        return view('produtos.create');
    }

    public function store(Request $request)
    {
        //Validação para pegar os dados do formulario
        $validated = $request->validate(
            [
                'nome' => 'required|string|max:255',
                'preco' => 'required|numeric|min:0',
                'descricao' => 'nullable|string',
                'quantidade' => 'required|integer|min:0',
            ],
            [
                //Isso aqui é para as mensagens de erro do formulario terem uma especificação
                'nome.required' => 'O campo deve ter um nome!',
                'preco.required' => 'Deve informar um preço!',
                'quantidade.required' => 'Deve informar uma quantidade!',

                'nome.max' => 'The nome field must not be greater than 255 characters.',
                'preco.numeric' => 'The preco field must be a number.',
                'preco.min' => 'Preço minimo maior que 0!',
                'quantidade.integer' => 'The quantidade field must be a integer.',
                'quantidade.min' => 'The quantidade field must be at least 0.'
            ]
        );

        //Cria um model produtos
        $produtos = new Produto();

        //Pega todos os dados do formulario e passa para salvar no model
        $produtos->nome = $request->input('nome');
        $produtos->descricao = $request->input('descricao');
        $produtos->preco = $request->input('preco');
        $produtos->quantidade = $request->input('quantidade');

        //Salva tudo
        $produtos->save();

        //Redireciona para lista e tambem uma mensagem falando que foi criado com sucesso
        return redirect('/produtos')->with('msg', 'Produto cadastrado com sucesso!');
    }
    public function update(Request $request, $id)
    {
        $request->validate([
            'nome' => 'required|string|max:255',
            'preco' => 'required|numeric|min:0',
            'quantidade' => 'required|integer|min:0',
            'descricao' => 'nullable|string'
        ]);

        $produto = Produto::findOrFail($request->$id); //Procura o produto pelo ID e se nao achar retorna uma pagina de erro

        $produto->nome = $request->input('nome');
        $produto->descricao = $request->input('descricao');
        $produto->preco = $request->input('preco');
        $produto->quantidade = $request->input('quantidade');
        $produto->save();

        return redirect('/produtos')->with('msg', 'Produto atualizado!');
    }
}
