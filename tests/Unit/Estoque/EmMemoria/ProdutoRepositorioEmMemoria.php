<?php

namespace Tests\Unit\Estoque\EmMemoria;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Produto;
use App\Estoque\Dominio\ProdutoNaoEncontrado;

class ProdutoRepositorioEmMemoria implements ProdutoRepositorio
{
    /** @var array<int, Produto> */
    private array $produtos = [];

    /** @var list<int> */
    public array $salvosComHistorico = [];

    private int $proximoId = 1;

    public function __construct(Produto ...$produtos)
    {
        foreach ($produtos as $produto) {
            $this->produtos[$produto->id()] = $produto;
            $this->proximoId = max($this->proximoId, $produto->id() + 1);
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

    public function adicionar(Produto $produto): Produto
    {
        $salvo = new Produto(
            $this->proximoId++,
            $produto->usuarioId(),
            $produto->nome(),
            $produto->quantidade(),
            $produto->custoMedio(),
            $produto->custoPendente(),
            $produto->preco(),
            $produto->descricao(),
            $produto->categoriaId(),
            $produto->estoqueMinimo(),
            $produto->fornecedorId(),
        );

        $this->produtos[$salvo->id()] = clone $salvo;

        return $salvo;
    }

    public function salvar(Produto $produto): void
    {
        $this->produtos[$produto->id()] = clone $produto;
        $this->salvosComHistorico[] = $produto->id();
    }

    public function atualizarSaldo(Produto $produto): void
    {
        $this->produtos[$produto->id()] = clone $produto;
    }

    public function remover(int $id): void
    {
        unset($this->produtos[$id]);
    }

    public function buscar(int $id): ?Produto
    {
        return $this->produtos[$id] ?? null;
    }

    /** @return list<Produto> */
    public function todos(): array
    {
        return array_values($this->produtos);
    }
}
