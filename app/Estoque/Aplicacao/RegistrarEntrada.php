<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\Movimentacao;
use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;
use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;

final class RegistrarEntrada
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private MovimentacaoRepositorio $movimentacoes,
        private Transacao $transacao,
    ) {}

    public function executar(int $produtoId, int $quantidade, Motivo $motivo, ?float $custoUnitario = null, ?string $observacao = null): Movimentacao
    {
        return $this->transacao->executar(function () use ($produtoId, $quantidade, $motivo, $custoUnitario, $observacao) {
            $produto = $this->produtos->buscarParaAtualizar($produtoId);

            $movimentacao = $produto->entrada($quantidade, $motivo, $custoUnitario, $observacao);

            $this->produtos->atualizarSaldo($produto);
            $this->movimentacoes->registrar($movimentacao);

            return $movimentacao;
        });
    }
}
