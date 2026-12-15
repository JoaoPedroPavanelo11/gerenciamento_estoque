<?php
namespace App\Estoque\Dominio;

class Produto
{

    public function __construct(
        private int $quantidade,
        private float $custoMedio,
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
    
    public function entrada(int $quantidade, float $custoUnitario): void
    {
        if($quantidade <= 0){
            throw new \InvalidArgumentException('A quantidade precisa ser maior que 0');
        }

        $this->custoMedio = $this->calculoCustoMedio($quantidade, $custoUnitario);
        $this->quantidade = $this->quantidade + $quantidade;

    }

    private function calculoCustoMedio (int $quantidade, float $custoUnitario): float
    {
        $valorEmEstoque = $this->quantidade * $this->custoMedio;
        $valorDaEntrada = $quantidade * $custoUnitario;

        return ($valorEmEstoque + $valorDaEntrada) / ($quantidade + $this->quantidade);
    }
}
