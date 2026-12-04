<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produto;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProdutoController extends Controller
{
    public function index()
    {

        $produtos = Produto::all();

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
