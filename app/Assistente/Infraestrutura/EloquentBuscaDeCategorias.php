<?php

namespace App\Assistente\Infraestrutura;

use App\Assistente\Dominio\Portas\BuscaDeCategorias;
use App\Models\Categoria;
use Illuminate\Support\Str;

final class EloquentBuscaDeCategorias implements BuscaDeCategorias
{
    // Mesmo slug que a migration de categorias gera, por isso "eletrica" acha "Elétrica"
    public function idPorNome(string $nome): ?int
    {
        return Categoria::where('slug', Str::slug(str_replace('/', ' ', $nome)))->value('id');
    }

    public function nomes(): array
    {
        return Categoria::todas()->pluck('nome')->all();
    }
}
