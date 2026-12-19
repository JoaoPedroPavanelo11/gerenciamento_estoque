<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\Comando;

final readonly class Ajuste implements Comando
{
    public function __construct(
        public int $produtoId,
        public string $produto,
        public int $saldoContado,
    ) {}

    public function descrever(): string
    {
        return "Ajustar o estoque de {$this->produto} para {$this->saldoContado} un.";
    }
}
