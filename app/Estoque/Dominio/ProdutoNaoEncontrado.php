<?php

namespace App\Estoque\Dominio;

class ProdutoNaoEncontrado extends \DomainException
{
    public static function comId(int $id): self
    {
        return new self("Produto {$id} não encontrado.");
    }
}
