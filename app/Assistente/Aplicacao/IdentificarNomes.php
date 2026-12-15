<?php

namespace App\Assistente\Aplicacao;

use App\Assistente\Dominio\NomeNaoIdentificado;
use App\Assistente\Dominio\Portas\BuscaDeCategorias;
use App\Assistente\Dominio\Portas\BuscaDeProdutos;

// Troca os nomes digitados no chat pelos ids que os casos de uso do estoque usam
final class IdentificarNomes
{
    public function __construct(
        private BuscaDeProdutos $produtos,
        private BuscaDeCategorias $categorias,
    ) {}

    public function produto(int $usuarioId, string $nome): int
    {
        $ids = $this->produtos->idsPorNome($usuarioId, $nome);

        if ($ids === []) {
            throw new NomeNaoIdentificado("Não encontrei nenhum produto chamado \"{$nome}\" no seu estoque.");
        }

        if (count($ids) > 1) {
            throw new NomeNaoIdentificado("Há mais de um produto chamado \"{$nome}\". Faça essa ação pela tela do produto.");
        }

        return $ids[0];
    }

    public function garantirNomeLivre(int $usuarioId, string $nome): void
    {
        if ($this->produtos->idsPorNome($usuarioId, $nome) !== []) {
            throw new NomeNaoIdentificado("Já existe um produto chamado \"{$nome}\" no seu estoque.");
        }
    }

    public function categoria(string $nome): int
    {
        return $this->categorias->idPorNome($nome)
            ?? throw new NomeNaoIdentificado("Não conheço a categoria \"{$nome}\". As categorias são: ".implode(', ', $this->categorias->nomes()).'.');
    }
}
