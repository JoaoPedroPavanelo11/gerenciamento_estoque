<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProdutoResource;
use Illuminate\Http\Request;

class ProdutoController extends Controller
{
    public function index(Request $request)
    {
        $busca = $request->string('busca')->trim()->lower()->value();

        $produtos = $request->user()->produtos()
            ->with(['categoria', 'fornecedor'])
            ->when($busca !== '', fn ($query) => $query->whereRaw('LOWER(nome) LIKE ?', ["%{$busca}%"]))
            ->when($request->boolean('estoque_baixo'), fn ($query) => $query->whereColumn('quantidade', '<', 'estoque_minimo'))
            ->orderBy('nome')
            ->paginate(20);

        return ProdutoResource::collection($produtos);
    }

    public function show(Request $request, int $id)
    {
        $produto = $request->user()->produtos()->with(['categoria', 'fornecedor'])->findOrFail($id);

        return new ProdutoResource($produto);
    }
}
