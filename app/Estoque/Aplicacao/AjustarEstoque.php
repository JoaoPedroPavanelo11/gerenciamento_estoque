<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Movimentacao;
use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;
use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;

final class AjustarEstoque
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private MovimentacaoRepositorio $movimentacoes,
        private Transacao $transacao,
    ) {}

    public function executar(int $produtoId, int $saldoContado, ?string $observacao = null): ?Movimentacao
    {
        return $this->transacao->executar(function () use ($produtoId, $saldoContado, $observacao) {
            $produto = $this->produtos->buscarParaAtualizar($produtoId);

            $movimentacao = $produto->ajustarPara($saldoContado, $observacao);

            if ($movimentacao === null) {
                return null;
            }

            $this->produtos->atualizarSaldo($produto);
            $this->movimentacoes->registrar($movimentacao);

            return $movimentacao;
        });
    }
}
