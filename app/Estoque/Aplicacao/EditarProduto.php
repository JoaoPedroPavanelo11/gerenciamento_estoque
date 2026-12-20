<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;
use App\Estoque\Dominio\Produto;

final class EditarProduto
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private Transacao $transacao,
    ) {}

    public function executar(int $produtoId, string $nome, float $preco, int $categoriaId, ?string $descricao, int $estoqueMinimo, ?int $fornecedorId): Produto
    {
        return $this->transacao->executar(function () use ($produtoId, $nome, $preco, $categoriaId, $descricao, $estoqueMinimo, $fornecedorId) {
            $produto = $this->produtos->buscarParaAtualizar($produtoId);

            $produto->editar($nome, $preco, $categoriaId, $descricao, $estoqueMinimo, $fornecedorId);

            $this->produtos->salvar($produto);

            return $produto;
        });
    }
}
