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
        return "Excluir o produto {$this->produto} permanentemente. Isso não pode ser desfeito.";
    }
}
