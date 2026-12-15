<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Movimentacao;
use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;
use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;

final class RegistrarEstoqueInicial
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private MovimentacaoRepositorio $movimentacoes,
        private Transacao $transacao,
    ) {}

    public function executar(int $produtoId): Movimentacao
    {
        return $this->transacao->executar(function () use ($produtoId) {
            $produto = $this->produtos->buscarParaAtualizar($produtoId);

            $movimentacao = $produto->estoqueInicial();

            $this->movimentacoes->registrar($movimentacao);

            return $movimentacao;
        });
    }
}
