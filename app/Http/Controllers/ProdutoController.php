<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProdutoController extends Controller
{
    public function index() { return view('produtos.index');}
    public function create() { return view('produtos.create');}
    public function edit($id) { return view('produtos.edit');}
    
}
