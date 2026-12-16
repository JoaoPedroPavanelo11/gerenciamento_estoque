<?php

namespace App\Assistente\Infraestrutura;

use App\Assistente\Dominio\Portas\BuscaDeProdutos;
use App\Models\Produto;

final class EloquentBuscaDeProdutos implements BuscaDeProdutos
{
    // A comparação é feita no PHP porque o LOWER() do SQLite não converte letras com acento
    public function idsPorNome(int $usuarioId, string $nome): array
    {
        $procurado = mb_strtolower(trim($nome));

        return Produto::where('usuario_id', $usuarioId)
            ->get(['id', 'nome'])
            ->filter(fn (Produto $produto) => mb_strtolower($produto->nome) === $procurado)
            ->pluck('id')
            ->values()
            ->all();
    }
}
