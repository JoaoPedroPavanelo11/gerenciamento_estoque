<?php
namespace App\Estoque\Dominio;

class Produto
{

    public function __construct(
        private int $quantidade,
        private float $custoMedio,
        private bool $custoPendente = false, // false é o valor padrão
    ) {}

    //Getters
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
    
    public function entrada(int $quantidade, float $custoUnitario): void
    {
        if($quantidade <= 0){
            throw new \InvalidArgumentException('A quantidade precisa ser maior que 0');
        }

        $this->custoMedio = $this->calculoCustoMedio($quantidade, $custoUnitario);
        $this->quantidade = $this->quantidade + $quantidade;

    }

    public function saida(int $quantidade): void
    {
        if($quantidade <= 0){
            throw new \InvalidArgumentException('A quantidade precisa ser maior que 0');
        }else if($quantidade > $this->quantidade){
            throw new SaldoInsuficiente("Saldo insuficiente: há apenas {$this->quantidade} unidades.");
        }

        $this->quantidade = $this->quantidade - $quantidade;
        if($this->quantidade === 0){
            $this->custoPendente = false;
        }
    }

    private function calculoCustoMedio (int $quantidade, float $custoUnitario): float
    {
        $valorEmEstoque = $this->quantidade * $this->custoMedio;
        $valorDaEntrada = $quantidade * $custoUnitario;

        return ($valorEmEstoque + $valorDaEntrada) / ($quantidade + $this->quantidade);
    }
}
