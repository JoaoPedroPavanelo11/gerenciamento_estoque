<?php

namespace Tests\Unit\Estoque\EmMemoria;

use App\Estoque\Dominio\Movimentacao;
use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;

class MovimentacaoRepositorioEmMemoria implements MovimentacaoRepositorio
{
    /** @var list<Movimentacao> */
    public array $registradas = [];

    public function registrar(Movimentacao $movimentacao): void
    {
        $this->registradas[] = $movimentacao;
    }
}
