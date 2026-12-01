<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produto;

class ProdutoController extends Controller
{
    public function index() { 

    $produtos = Produto::all();

    return view('produtos.index', compact('produtos'));

    // compact('produtos') pega a variavel $produtos e envia para view
    }

    public function create() { return view('produtos.create');}


    public function edit($id) { return view('produtos.edit');}
    
}
