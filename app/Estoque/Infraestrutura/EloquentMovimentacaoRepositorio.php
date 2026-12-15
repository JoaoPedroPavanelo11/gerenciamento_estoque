<?php

namespace App\Estoque\Infraestrutura;

use App\Estoque\Dominio\Movimentacao;
use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;
use App\Models\Movimentacao as MovimentacaoModel;

class EloquentMovimentacaoRepositorio implements MovimentacaoRepositorio
{
    public function registrar(Movimentacao $movimentacao): void
    {
        $modelo = new MovimentacaoModel([
            'produto_id' => $movimentacao->produtoId,
            'produto_nome' => $movimentacao->produtoNome,
            'tipo' => $movimentacao->tipo->value,
            'motivo' => $movimentacao->motivo->value,
            'quantidade' => $movimentacao->quantidade,
            'saldo_anterior' => $movimentacao->saldoAnterior,
            'saldo_posterior' => $movimentacao->saldoPosterior,
            'custo_unitario' => $movimentacao->custoUnitario,
            'valor_unitario' => $movimentacao->valorUnitario,
            'observacao' => $movimentacao->observacao,
        ]);

        $modelo->usuario_id = $movimentacao->usuarioId;
        $modelo->save();
    }
}
