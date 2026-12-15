<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;

final class ExcluirProduto
{
    public function __construct(
        private ProdutoRepositorio $produtos,
    ) {}

    public function executar(int $produtoId): void
    {
        $this->produtos->remover($produtoId);
    }
}
