<?php

namespace App\Estoque\Aplicacao;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;
use App\Estoque\Dominio\ProdutoNaoEncontrado;

final class OrganizarCategorias
{
    public function __construct(
        private ProdutoRepositorio $produtos,
        private Transacao $transacao,
    ) {}

    /**
     * Produto de outro usuário, que não existe ou que já tem categoria é ignorado.
     *
     * @param  array<int, int>  $categoriaPorProduto  id do produto => id da categoria
     * @return int quantos produtos foram organizados
     */
    public function executar(int $usuarioId, array $categoriaPorProduto): int
    {
        return $this->transacao->executar(function () use ($usuarioId, $categoriaPorProduto) {
            $organizados = 0;

            foreach ($categoriaPorProduto as $produtoId => $categoriaId) {
                try {
                    $produto = $this->produtos->buscarParaAtualizar($produtoId);
                } catch (ProdutoNaoEncontrado) {
                    continue;
                }

                if ($produto->usuarioId() !== $usuarioId || $produto->temCategoria()) {
                    continue;
                }

                $produto->definirCategoria($categoriaId);
                $this->produtos->salvar($produto);
                $organizados++;
            }

            return $organizados;
        });
    }
}
