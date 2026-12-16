<?php

namespace App\Assistente\Dominio\Portas;

interface BuscaDeCategorias
{
    // Ignora maiúsculas e acentos: "eletrica" acha "Elétrica"
    public function idPorNome(string $nome): ?int;

    /** @return list<string> */
    public function nomes(): array;
}
