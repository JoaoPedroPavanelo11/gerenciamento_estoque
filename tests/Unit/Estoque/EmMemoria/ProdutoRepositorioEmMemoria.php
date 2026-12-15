<?php

namespace Tests\Unit\Estoque\EmMemoria;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Produto;
use App\Estoque\Dominio\ProdutoNaoEncontrado;

class ProdutoRepositorioEmMemoria implements ProdutoRepositorio
{
    /** @var array<int, Produto> */
    private array $produtos = [];

    public function __construct(Produto ...$produtos)
    {
        foreach ($produtos as $produto) {
            $this->produtos[$produto->id()] = $produto;
        }
    }

    // Devolve uma cópia: o que for alterado só "grava" se o caso de uso chamar salvar(), igual ao banco
    public function buscarParaAtualizar(int $id): Produto
    {
        if (! isset($this->produtos[$id])) {
            throw ProdutoNaoEncontrado::comId($id);
        }

        return clone $this->produtos[$id];
    }

    public function salvar(Produto $produto): void
    {
        $this->produtos[$produto->id()] = clone $produto;
    }

    public function buscar(int $id): Produto
    {
        return $this->produtos[$id];
    }
}
