<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;
use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;
use App\Estoque\Dominio\Produto;

final class CadastrarProduto
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private MovimentacaoRepositorio $movimentacoes,
        private Transacao $transacao,
    ) {}

    public function executar(int $usuarioId, string $nome, float $preco, int $categoriaId, ?string $descricao, int $quantidade, float $custo, int $estoqueMinimo = Produto::ESTOQUE_MINIMO_PADRAO, ?int $fornecedorId = null): Produto
    {
        return $this->transacao->executar(function () use ($usuarioId, $nome, $preco, $categoriaId, $descricao, $quantidade, $custo, $estoqueMinimo, $fornecedorId) {
            $produto = $this->produtos->adicionar(
                Produto::cadastrar($usuarioId, $nome, $preco, $categoriaId, $descricao, $quantidade, $custo, $estoqueMinimo, $fornecedorId)
            );

            if ($produto->quantidade() > 0) {
                $this->movimentacoes->registrar($produto->estoqueInicial());
            }

            return $produto;
        });
    }
}
