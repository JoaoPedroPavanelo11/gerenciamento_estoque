<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\ComandoDeProduto;

final readonly class Exclusao implements ComandoDeProduto
{
    public function __construct(
        public string $produto,
    ) {}

    public function produto(): string
    {
        return $this->produto;
    }

    public function descrever(): string
    {
        return "Mandar o produto {$this->produto} para a lixeira. Dá para restaurar em até 30 dias.";
    }
}
