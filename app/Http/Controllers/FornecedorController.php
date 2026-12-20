<?php

namespace App\Http\Controllers;

use App\Http\Requests\FornecedorRequest;
use Illuminate\Http\Request;

class FornecedorController extends Controller
{
    public function index(Request $request)
    {
        $fornecedores = $request->user()->fornecedores()
            ->withCount('produtos')
            ->orderBy('nome')
            ->get();

        return view('fornecedores.index', ['fornecedores' => $fornecedores]);
    }

    public function create()
    {
        return view('fornecedores.create');
    }

    public function store(FornecedorRequest $request)
    {
        $fornecedor = $request->user()->fornecedores()->create($request->validated());

        return redirect('/fornecedores')->with('msg', "\"{$fornecedor->nome}\" cadastrado.");
    }

    public function edit(Request $request, int $id)
    {
        $fornecedor = $request->user()->fornecedores()->findOrFail($id);

        return view('fornecedores.edit', ['fornecedor' => $fornecedor]);
    }

    public function update(FornecedorRequest $request, int $id)
    {
        $fornecedor = $request->user()->fornecedores()->findOrFail($id);

        $fornecedor->update($request->validated());

        return redirect('/fornecedores')->with('msg', "\"{$fornecedor->nome}\" atualizado.");
    }

    // Os produtos dele continuam no estoque, só ficam sem fornecedor (nullOnDelete na migration)
    public function destroy(Request $request, int $id)
    {
        $fornecedor = $request->user()->fornecedores()->findOrFail($id);

        $fornecedor->delete();

        return redirect('/fornecedores')->with('msg', "\"{$fornecedor->nome}\" foi excluído.");
    }
}
