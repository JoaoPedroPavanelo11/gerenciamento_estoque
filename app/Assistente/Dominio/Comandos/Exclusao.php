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
        return "Mandar o produto {$this->produto} para a lixeira. Dá para restaurar em até 30 dias.";
    }
}
