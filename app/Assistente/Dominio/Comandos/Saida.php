<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\ComandoDeProduto;
use App\Assistente\Dominio\Reais;

final readonly class Saida implements ComandoDeProduto
{
    public function __construct(
        public string $produto,
        public int $quantidade,
        public ?float $valorUnitario = null,
    ) {}

    public function produto(): string
    {
        return $this->produto;
    }

    public function descrever(): string
    {
        $valor = $this->valorUnitario === null
            ? 'sem valor de venda'
            : 'vendidas a '.Reais::formatar($this->valorUnitario).' cada';

        return "Registrar a saída (venda) de {$this->quantidade} un. de {$this->produto}, {$valor}.";
    }
}
