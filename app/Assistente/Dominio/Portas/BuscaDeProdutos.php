<?php

namespace App\Assistente\Dominio\Portas;

// Sempre só entre os produtos do usuário
interface BuscaDeProdutos
{
    public function nomeDoProduto(int $usuarioId, int $produtoId): ?string;

    // Sem diferenciar maiúsculas e minúsculas
    public function existeProdutoChamado(int $usuarioId, string $nome): bool;

    /** @return list<array{id: int, nome: string, quantidade: int, preco: float, custoMedio: float, categoriaId: ?int, descricao: ?string}> */
    public function listar(int $usuarioId): array;
}
