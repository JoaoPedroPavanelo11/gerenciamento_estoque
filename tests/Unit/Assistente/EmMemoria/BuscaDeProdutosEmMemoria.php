<?php

namespace Tests\Unit\Assistente\EmMemoria;

use App\Assistente\Dominio\Portas\BuscaDeProdutos;
use Tests\Unit\Estoque\EmMemoria\ProdutoRepositorioEmMemoria;

class BuscaDeProdutosEmMemoria implements BuscaDeProdutos
{
    public function __construct(
        private ProdutoRepositorioEmMemoria $produtos,
    ) {}

    public function idsPorNome(int $usuarioId, string $nome): array
    {
        $ids = [];

        foreach ($this->produtos->todos() as $produto) {
            if ($produto->usuarioId() === $usuarioId && mb_strtolower($produto->nome()) === mb_strtolower($nome)) {
                $ids[] = $produto->id();
            }
        }

        return $ids;
    }
}
