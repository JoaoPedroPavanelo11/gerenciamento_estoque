<?php

namespace Tests\Unit\Assistente\EmMemoria;

use App\Assistente\Dominio\Portas\BuscaDeProdutos;
use App\Estoque\Dominio\Produto;
use Tests\Unit\Estoque\EmMemoria\ProdutoRepositorioEmMemoria;

class BuscaDeProdutosEmMemoria implements BuscaDeProdutos
{
    public function __construct(
        private ProdutoRepositorioEmMemoria $produtos,
    ) {}

    public function nomeDoProduto(int $usuarioId, int $produtoId): ?string
    {
        $produto = $this->produtos->buscar($produtoId);

        return $produto?->usuarioId() === $usuarioId ? $produto->nome() : null;
    }

    public function existeProdutoChamado(int $usuarioId, string $nome): bool
    {
        foreach ($this->doUsuario($usuarioId) as $produto) {
            if (mb_strtolower($produto->nome()) === mb_strtolower(trim($nome))) {
                return true;
            }
        }

        return false;
    }

    public function listar(int $usuarioId): array
    {
        return array_map(fn (Produto $produto) => [
            'id' => $produto->id(),
            'nome' => $produto->nome(),
            'quantidade' => $produto->quantidade(),
            'preco' => $produto->preco(),
            'custoMedio' => $produto->custoMedio(),
            'categoriaId' => $produto->categoriaId(),
            'descricao' => $produto->descricao(),
        ], $this->doUsuario($usuarioId));
    }

    /** @return list<Produto> */
    private function doUsuario(int $usuarioId): array
    {
        return array_values(array_filter(
            $this->produtos->todos(),
            fn (Produto $produto) => $produto->usuarioId() === $usuarioId,
        ));
    }
}
