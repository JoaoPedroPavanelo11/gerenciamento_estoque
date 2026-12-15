<?php

namespace Tests\Unit\Assistente\EmMemoria;

use App\Assistente\Dominio\Portas\BuscaDeCategorias;

class BuscaDeCategoriasEmMemoria implements BuscaDeCategorias
{
    private array $categorias = ['Material' => 3, 'Ferramentas' => 5];

    public function idPorNome(string $nome): ?int
    {
        foreach ($this->categorias as $categoria => $id) {
            if (mb_strtolower($categoria) === mb_strtolower($nome)) {
                return $id;
            }
        }

        return null;
    }

    public function nomes(): array
    {
        return array_keys($this->categorias);
    }
}
