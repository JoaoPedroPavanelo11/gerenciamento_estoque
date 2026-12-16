<?php

namespace App\Assistente\Dominio\Comandos;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\Reais;

final readonly class Edicao implements Comando
{
    public function __construct(
        public int $produtoId,
        public string $produto,
        public string $nome,
        public float $preco,
        public int $categoriaId,
        public string $categoria,
        public ?string $descricao = null,
    ) {}

    public function descrever(): string
    {
        return "Editar o produto {$this->produto}: nome {$this->nome}, preço ".Reais::formatar($this->preco)
            .", categoria {$this->categoria}.";
    }
}
