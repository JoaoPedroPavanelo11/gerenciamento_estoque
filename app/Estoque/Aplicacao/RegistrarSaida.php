<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\Movimentacao;
use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;
use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;

final class RegistrarSaida
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private MovimentacaoRepositorio $movimentacoes,
        private Transacao $transacao,
    ) {}

    public function executar(int $produtoId, int $quantidade, Motivo $motivo, ?float $valorUnitario = null, ?string $observacao = null): Movimentacao
    {
        return $this->transacao->executar(function () use ($produtoId, $quantidade, $motivo, $valorUnitario, $observacao) {
            $produto = $this->produtos->buscarParaAtualizar($produtoId);

            $movimentacao = $produto->saida($quantidade, $motivo, $valorUnitario, $observacao);

            $this->produtos->atualizarSaldo($produto);
            $this->movimentacoes->registrar($movimentacao);

            return $movimentacao;
        });
    }
}
