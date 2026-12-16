<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\Comando;

final readonly class Exclusao implements Comando
{
    public function __construct(
        public int $produtoId,
        public string $produto,
    ) {}

    public function descrever(): string
    {
        return "Excluir o produto {$this->produto} permanentemente. Isso não pode ser desfeito.";
    }
}
