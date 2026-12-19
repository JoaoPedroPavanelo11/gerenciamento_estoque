<?php

namespace App\Assistente\Aplicacao;

use App\Assistente\Dominio\Portas\BuscaDeCategorias;
use App\Assistente\Dominio\Portas\BuscaDeProdutos;

// O que aparece nas listas do assistente
final class ListarOpcoes
{
    public function __construct(
        private BuscaDeProdutos $produtos,
        private BuscaDeCategorias $categorias,
    ) {}

    public function executar(int $usuarioId): array
    {
        return [
            'produtos' => $this->produtos->listar($usuarioId),
            'categorias' => $this->categorias->listar(),
        ];
    }
}
