<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\ComandoDeProduto;

final readonly class Ajuste implements ComandoDeProduto
{
    public function __construct(
        public string $produto,
        public int $saldoContado,
    ) {}

    public function produto(): string
    {
        return $this->produto;
    }

    public function descrever(): string
    {
        return "Ajustar o estoque de {$this->produto} para {$this->saldoContado} un.";
    }
}
