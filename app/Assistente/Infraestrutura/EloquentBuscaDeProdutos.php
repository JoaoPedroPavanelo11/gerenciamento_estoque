<?php

namespace App\Assistente\Infraestrutura;

use App\Assistente\Dominio\Portas\BuscaDeProdutos;
use App\Models\Produto;

final class EloquentBuscaDeProdutos implements BuscaDeProdutos
{
    public function nomeDoProduto(int $usuarioId, int $produtoId): ?string
    {
        return Produto::where('usuario_id', $usuarioId)->whereKey($produtoId)->value('nome');
    }

    // A comparação é feita no PHP porque o LOWER() do SQLite não converte letras com acento
    public function existeProdutoChamado(int $usuarioId, string $nome): bool
    {
        $procurado = mb_strtolower(trim($nome));

        return Produto::where('usuario_id', $usuarioId)
            ->pluck('nome')
            ->contains(fn (string $existente) => mb_strtolower($existente) === $procurado);
    }

    public function listar(int $usuarioId): array
    {
        return Produto::where('usuario_id', $usuarioId)
            ->orderBy('nome')
            ->get(['id', 'nome', 'quantidade', 'preco', 'custo_medio', 'categoria_id', 'descricao'])
            ->map(fn (Produto $produto) => [
                'id' => $produto->id,
                'nome' => $produto->nome,
                'quantidade' => $produto->quantidade,
                'preco' => (float) $produto->preco,
                'custoMedio' => (float) $produto->custo_medio,
                'categoriaId' => $produto->categoria_id,
                'descricao' => $produto->descricao,
            ])
            ->all();
    }
}
