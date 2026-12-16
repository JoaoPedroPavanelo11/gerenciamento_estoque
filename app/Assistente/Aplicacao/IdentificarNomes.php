<?php

namespace App\Assistente\Aplicacao;

use App\Assistente\Dominio\NomeNaoIdentificado;
use App\Assistente\Dominio\Portas\BuscaDeCategorias;
use App\Assistente\Dominio\Portas\BuscaDeProdutos;

// Confere os ids escolhidos nas listas e devolve os nomes, usados para descrever o comando
final class IdentificarNomes
{
    public function __construct(
        private BuscaDeProdutos $produtos,
        private BuscaDeCategorias $categorias,
    ) {}

    public function produto(int $usuarioId, int $produtoId): string
    {
        return $this->produtos->nomeDoProduto($usuarioId, $produtoId)
            ?? throw new NomeNaoIdentificado('Não encontrei esse produto no seu estoque.');
    }

    public function garantirNomeLivre(int $usuarioId, string $nome): void
    {
        if ($this->produtos->existeProdutoChamado($usuarioId, $nome)) {
            throw new NomeNaoIdentificado("Já existe um produto chamado \"{$nome}\" no seu estoque.");
        }
    }

    // Manter o mesmo nome (ou só trocar maiúsculas) não conta como repetido
    public function garantirNomeLivreAoRenomear(int $usuarioId, string $nomeAtual, string $nomeNovo): void
    {
        if (mb_strtolower(trim($nomeAtual)) !== mb_strtolower(trim($nomeNovo))) {
            $this->garantirNomeLivre($usuarioId, $nomeNovo);
        }
    }

    public function categoria(int $categoriaId): string
    {
        return $this->categorias->nomeDaCategoria($categoriaId)
            ?? throw new NomeNaoIdentificado('Essa categoria não existe.');
    }
}
