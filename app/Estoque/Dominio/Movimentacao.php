<?php

namespace App\Estoque\Dominio;

final class Movimentacao
{
    public function __construct(
        public readonly int $produtoId,
        public readonly int $usuarioId,
        public readonly string $produtoNome,
        public readonly TipoMovimentacao $tipo,
        public readonly Motivo $motivo,
        public readonly int $quantidade,
        public readonly int $saldoAnterior,
        public readonly int $saldoPosterior,
        public readonly float $custoUnitario,
        public readonly ?float $valorUnitario = null,
        public readonly ?string $observacao = null,
    ) {
        if (! $motivo->servePara($tipo)) {
            throw new \InvalidArgumentException("O motivo {$motivo->value} não vale para {$tipo->value}.");
        }
    }

    public function lucro(): ?float
    {
        if ($this->valorUnitario === null) {
            return null;
        }

        return ($this->valorUnitario - $this->custoUnitario) * $this->quantidade;
    }
}
