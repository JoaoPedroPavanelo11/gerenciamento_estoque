<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produto;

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
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'preco' => 'required|numeric|min:0',
            'descricao' => 'nullable|string',
            'quantidade' => 'required|integer|min:0',
        ]);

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
    public function edit($id)
    {
        return view('produtos.edit');
    }
}
