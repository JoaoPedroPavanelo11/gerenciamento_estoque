<?php

namespace App\Assistente\Dominio\Portas;

interface BuscaDeCategorias
{
    public function nomeDaCategoria(int $categoriaId): ?string;

    /** @return list<array{id: int, nome: string}> */
    public function listar(): array;
}
