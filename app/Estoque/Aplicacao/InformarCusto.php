<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;

final class InformarCusto
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private Transacao $transacao,
    ) {}

    public function executar(int $produtoId, float $custo): void
    {
        $this->transacao->executar(function () use ($produtoId, $custo) {
            $produto = $this->produtos->buscarParaAtualizar($produtoId);

            $produto->informarCusto($custo);

            $this->produtos->salvar($produto);
        });
    }
}
