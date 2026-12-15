<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\ComandoDeProduto;
use App\Assistente\Dominio\Reais;

final readonly class Entrada implements ComandoDeProduto
{
    public function __construct(
        public string $produto,
        public int $quantidade,
        public ?float $custoUnitario = null,
    ) {}

    public function produto(): string
    {
        return $this->produto;
    }

    public function descrever(): string
    {
        $custo = $this->custoUnitario === null
            ? 'pelo custo médio atual'
            : 'a '.Reais::formatar($this->custoUnitario).' cada';

        return "Registrar a entrada de {$this->quantidade} un. de {$this->produto}, {$custo}.";
    }
}
