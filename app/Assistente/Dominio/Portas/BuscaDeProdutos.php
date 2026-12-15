<?php

namespace App\Assistente\Dominio\Portas;

interface BuscaDeProdutos
{
    /**
     * Sem diferenciar maiúsculas e minúsculas, e só entre os produtos do usuário.
     *
     * @return list<int>
     */
    public function idsPorNome(int $usuarioId, string $nome): array;
}
