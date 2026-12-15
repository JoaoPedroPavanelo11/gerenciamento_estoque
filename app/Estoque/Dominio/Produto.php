<?php

namespace App\Estoque\Dominio;

class Produto
{
    public function __construct(
        private int $id,
        private int $usuarioId,
        private string $nome,
        private int $quantidade,
        private float $custoMedio,
        private bool $custoPendente = false,
    ) {}

    // Getters
    public function id(): int
    {
        return $this->id;
    }

    public function quantidade(): int
    {
        return $this->quantidade;
    }

    public function custoMedio(): float
    {
        return $this->custoMedio;
    }

    public function custoPendente(): bool
    {
        return $this->custoPendente;
    }

    public function entrada(int $quantidade, Motivo $motivo, ?float $custoUnitario = null, ?string $observacao = null): Movimentacao
    {
        if ($quantidade <= 0) {
            throw new \InvalidArgumentException('A quantidade precisa ser maior que zero.');
        }

        $custoUnitario ??= $this->custoMedio;
        $saldoAnterior = $this->quantidade;

        $this->custoMedio = $this->calculoCustoMedio($quantidade, $custoUnitario);
        $this->quantidade = $this->quantidade + $quantidade;

        return $this->movimentacao(TipoMovimentacao::Entrada, $motivo, $quantidade, $saldoAnterior, $custoUnitario, null, $observacao);
    }

    public function saida(int $quantidade, Motivo $motivo, ?float $valorUnitario = null, ?string $observacao = null): Movimentacao
    {
        if ($quantidade <= 0) {
            throw new \InvalidArgumentException('A quantidade precisa ser maior que zero.');
        } elseif ($quantidade > $this->quantidade) {
            throw new SaldoInsuficiente("Saldo insuficiente: há apenas {$this->quantidade} unidades.");
        }

        $saldoAnterior = $this->quantidade;

        $this->quantidade = $this->quantidade - $quantidade;
        if ($this->quantidade === 0) {
            $this->custoPendente = false;
        }

        return $this->movimentacao(TipoMovimentacao::Saida, $motivo, $quantidade, $saldoAnterior, $this->custoMedio, $valorUnitario, $observacao);
    }

    public function ajustarPara(int $saldoContado, ?string $observacao = null): ?Movimentacao
    {
        if ($saldoContado < 0) {
            throw new \InvalidArgumentException('O saldo contado não pode ser negativo.');
        }

        $diferenca = $saldoContado - $this->quantidade;

        if ($diferenca > 0) {
            return $this->entrada($diferenca, Motivo::Ajuste, observacao: $observacao);
        }

        if ($diferenca < 0) {
            return $this->saida(abs($diferenca), Motivo::Ajuste, observacao: $observacao);
        }

        return null;
    }

    // O produto já foi cadastrado com a quantidade: aqui só fica registrado de onde ela veio, sem somar de novo
    public function estoqueInicial(): Movimentacao
    {
        if ($this->quantidade <= 0) {
            throw new \InvalidArgumentException('Produto sem quantidade não tem estoque inicial.');
        }

        return $this->movimentacao(TipoMovimentacao::Entrada, Motivo::EstoqueInicial, $this->quantidade, 0, $this->custoMedio, null, null);
    }

    private function calculoCustoMedio(int $quantidade, float $custoUnitario): float
    {
        $valorEmEstoque = $this->quantidade * $this->custoMedio;
        $valorDaEntrada = $quantidade * $custoUnitario;

        return ($valorEmEstoque + $valorDaEntrada) / ($quantidade + $this->quantidade);
    }

    private function movimentacao(TipoMovimentacao $tipo, Motivo $motivo, int $quantidade, int $saldoAnterior, float $custoUnitario, ?float $valorUnitario, ?string $observacao): Movimentacao
    {
        return new Movimentacao(
            $this->id,
            $this->usuarioId,
            $this->nome,
            $tipo,
            $motivo,
            $quantidade,
            $saldoAnterior,
            $this->quantidade,
            $custoUnitario,
            $valorUnitario,
            $observacao,
        );
    }
}
