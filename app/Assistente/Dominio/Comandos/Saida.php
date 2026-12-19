<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\Reais;

final readonly class Saida implements Comando
{
    public function __construct(
        public int $produtoId,
        public string $produto,
        public int $quantidade,
        public ?float $valorUnitario = null,
    ) {}

    public function descrever(): string
    {
        $valor = $this->valorUnitario === null
            ? 'sem valor de venda'
            : 'vendidas a '.Reais::formatar($this->valorUnitario).' cada';

        return "Registrar a saída (venda) de {$this->quantidade} un. de {$this->produto}, {$valor}.";
    }
}
