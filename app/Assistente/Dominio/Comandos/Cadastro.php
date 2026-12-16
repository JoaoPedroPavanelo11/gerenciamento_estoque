<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\Reais;

final readonly class Cadastro implements Comando
{
    public function __construct(
        public string $nome,
        public float $preco,
        public float $custo,
        public string $categoria,
        public int $quantidade = 0,
    ) {}

    public function descrever(): string
    {
        return "Cadastrar o produto {$this->nome}: preço ".Reais::formatar($this->preco)
            .', custo '.Reais::formatar($this->custo)
            .", {$this->quantidade} un., categoria {$this->categoria}.";
    }
}
