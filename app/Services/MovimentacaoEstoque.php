<?php

namespace App\Services;

use App\Models\Movimentacao;
use App\Models\Produto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovimentacaoEstoque
{
    public function entrada(Produto $produto, int $quantidade, string $motivo, ?float $custoUnitario = null, ?string $observacao = null): Movimentacao
    {
        $this->exigirQuantidadePositiva($quantidade);

        return DB::transaction(function () use ($produto, $quantidade, $motivo, $custoUnitario, $observacao) {
            $produto = $this->travar($produto);
            $saldoAnterior = $produto->quantidade;
            $custoUnitario ??= (float) $produto->custo_medio;

            $produto->custo_medio = $this->novoCustoMedio($produto, $quantidade, $custoUnitario);
            $produto->quantidade = $saldoAnterior + $quantidade;
            // Quietly: a mudança já fica registrada em movimentacoes, não precisa duplicar no histórico
            $produto->saveQuietly();

            return $this->registrar($produto, Movimentacao::ENTRADA, $motivo, $quantidade, $saldoAnterior, $custoUnitario, null, $observacao);
        });
    }

    // O produto acabou de ser cadastrado já com a quantidade. Aqui só fica registrado de onde ela veio
    // (saldo 0 -> quantidade), sem somar de novo. Assim o histórico do cadastro mostra a quantidade certa.
    public function estoqueInicial(Produto $produto, ?float $custoUnitario = null): Movimentacao
    {
        return DB::transaction(function () use ($produto, $custoUnitario) {
            $produto = $this->travar($produto);
            $custoUnitario ??= 0;

            $produto->custo_medio = $custoUnitario;
            $produto->saveQuietly();

            return $this->registrar($produto, Movimentacao::ENTRADA, 'estoque_inicial', $produto->quantidade, 0, $custoUnitario, null, null);
        });
    }

    public function saida(Produto $produto, int $quantidade, string $motivo, ?float $valorUnitario = null, ?string $observacao = null): Movimentacao
    {
        $this->exigirQuantidadePositiva($quantidade);

        return DB::transaction(function () use ($produto, $quantidade, $motivo, $valorUnitario, $observacao) {
            $produto = $this->travar($produto);
            $saldoAnterior = $produto->quantidade;

            if ($quantidade > $saldoAnterior) {
                throw ValidationException::withMessages([
                    'quantidade' => "Saldo insuficiente: há apenas {$saldoAnterior} unidades.",
                ]);
            }

            $produto->quantidade = $saldoAnterior - $quantidade;

            // Sem unidades, não sobra nada com custo desconhecido para corrigir
            if ($produto->quantidade === 0) {
                $produto->custo_pendente = false;
            }

            $produto->saveQuietly();

            return $this->registrar($produto, Movimentacao::SAIDA, $motivo, $quantidade, $saldoAnterior, (float) $produto->custo_medio, $valorUnitario, $observacao);
        });
    }

    public function ajustarPara(Produto $produto, int $saldoContado, ?string $observacao = null): ?Movimentacao
    {
        return DB::transaction(function () use ($produto, $saldoContado, $observacao) {
            $produto = $this->travar($produto);
            $diferenca = $saldoContado - $produto->quantidade;

            if ($diferenca > 0) {
                return $this->entrada($produto, $diferenca, 'ajuste', observacao: $observacao);
            }

            if ($diferenca < 0) {
                return $this->saida($produto, abs($diferenca), 'ajuste', observacao: $observacao);
            }

            return null;
        });
    }

    // Busca o produto de novo travando a linha: outra requisição só lê o saldo depois que esta terminar
    private function travar(Produto $produto): Produto
    {
        return Produto::whereKey($produto->id)->lockForUpdate()->firstOrFail();
    }

    private function exigirQuantidadePositiva(int $quantidade): void
    {
        if ($quantidade <= 0) {
            throw ValidationException::withMessages([
                'quantidade' => 'A quantidade precisa ser maior que zero.',
            ]);
        }
    }

    private function novoCustoMedio(Produto $produto, int $quantidade, float $custoUnitario): float
    {
        $valorEmEstoque = $produto->quantidade * (float) $produto->custo_medio;
        $valorDaEntrada = $quantidade * $custoUnitario;

        return ($valorEmEstoque + $valorDaEntrada) / ($produto->quantidade + $quantidade);
    }

    private function registrar(Produto $produto, string $tipo, string $motivo, int $quantidade, int $saldoAnterior, float $custoUnitario, ?float $valorUnitario, ?string $observacao): Movimentacao
    {
        $movimentacao = new Movimentacao([
            'produto_id' => $produto->id,
            'produto_nome' => $produto->nome,
            'tipo' => $tipo,
            'motivo' => $motivo,
            'quantidade' => $quantidade,
            'saldo_anterior' => $saldoAnterior,
            'saldo_posterior' => $produto->quantidade,
            'custo_unitario' => $custoUnitario,
            'valor_unitario' => $valorUnitario,
            'observacao' => $observacao,
        ]);

        $movimentacao->usuario_id = $produto->usuario_id;
        $movimentacao->save();

        return $movimentacao;
    }
}
