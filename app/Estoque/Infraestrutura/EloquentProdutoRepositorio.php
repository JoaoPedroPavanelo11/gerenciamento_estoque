<?php

namespace App\Estoque\Infraestrutura;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Produto;
use App\Estoque\Dominio\ProdutoNaoEncontrado;
use App\Models\Produto as ProdutoModel;

class EloquentProdutoRepositorio implements ProdutoRepositorio
{
    public function buscarParaAtualizar(int $id): Produto
    {
        $modelo = ProdutoModel::whereKey($id)->whereNotNull('usuario_id')->lockForUpdate()->first();

        if ($modelo === null) {
            throw ProdutoNaoEncontrado::comId($id);
        }

        return new Produto(
            $modelo->id,
            $modelo->usuario_id,
            $modelo->nome,
            $modelo->quantidade,
            (float) $modelo->custo_medio,
            $modelo->custo_pendente,
        );
    }

    // Update direto, sem disparar o ProdutoObserver: a mudança de saldo já fica registrada em movimentacoes
    public function salvar(Produto $produto): void
    {
        ProdutoModel::whereKey($produto->id())->update([
            'quantidade' => $produto->quantidade(),
            'custo_medio' => $produto->custoMedio(),
            'custo_pendente' => $produto->custoPendente(),
        ]);
    }
}
