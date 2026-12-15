<?php

namespace App\Estoque\Dominio;

enum Motivo: string
{
    case Compra = 'compra';
    case DevolucaoCliente = 'devolucao_cliente';
    case EstoqueInicial = 'estoque_inicial';
    case Venda = 'venda';
    case Perda = 'perda';
    case UsoInterno = 'uso_interno';
    case DevolucaoFornecedor = 'devolucao_fornecedor';
    case Ajuste = 'ajuste';

    public function servePara(TipoMovimentacao $tipo): bool
    {
        return match ($this) {
            self::Ajuste => true,
            self::Compra, self::DevolucaoCliente, self::EstoqueInicial => $tipo === TipoMovimentacao::Entrada,
            self::Venda, self::Perda, self::UsoInterno, self::DevolucaoFornecedor => $tipo === TipoMovimentacao::Saida,
        };
    }
}
