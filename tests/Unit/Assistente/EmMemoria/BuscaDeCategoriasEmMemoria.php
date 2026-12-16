<?php

namespace Tests\Unit\Assistente\EmMemoria;

use App\Assistente\Dominio\Portas\BuscaDeCategorias;

class BuscaDeCategoriasEmMemoria implements BuscaDeCategorias
{
    private array $categorias = [3 => 'Material', 5 => 'Ferramentas'];

    public function nomeDaCategoria(int $categoriaId): ?string
    {
        return $this->categorias[$categoriaId] ?? null;
    }

    public function listar(): array
    {
        $lista = [];

        foreach ($this->categorias as $id => $nome) {
            $lista[] = ['id' => $id, 'nome' => $nome];
        }

        return $lista;
    }
}
