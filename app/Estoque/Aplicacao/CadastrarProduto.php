<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;
use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;
use App\Estoque\Dominio\Produto;

final class CadastrarProduto
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private MovimentacaoRepositorio $movimentacoes,
        private Transacao $transacao,
    ) {}

    public function executar(int $usuarioId, string $nome, float $preco, int $categoriaId, ?string $descricao, int $quantidade, float $custo): Produto
    {
        return $this->transacao->executar(function () use ($usuarioId, $nome, $preco, $categoriaId, $descricao, $quantidade, $custo) {
            $produto = $this->produtos->adicionar(
                Produto::cadastrar($usuarioId, $nome, $preco, $categoriaId, $descricao, $quantidade, $custo)
            );

            if ($produto->quantidade() > 0) {
                $this->movimentacoes->registrar($produto->estoqueInicial());
            }

            return $produto;
        });
    }
}
