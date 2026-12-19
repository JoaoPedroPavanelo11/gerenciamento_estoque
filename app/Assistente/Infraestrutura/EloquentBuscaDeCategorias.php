<?php

namespace App\Assistente\Infraestrutura;

use App\Assistente\Dominio\Portas\BuscaDeCategorias;
use App\Models\Categoria;

final class EloquentBuscaDeCategorias implements BuscaDeCategorias
{
    public function nomeDaCategoria(int $categoriaId): ?string
    {
        return Categoria::todas()->firstWhere('id', $categoriaId)?->nome;
    }

    public function listar(): array
    {
        return Categoria::todas()
            ->map(fn (Categoria $categoria) => ['id' => $categoria->id, 'nome' => $categoria->nome])
            ->all();
    }
}
