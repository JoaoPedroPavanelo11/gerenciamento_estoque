<?php

namespace App\Estoque\Dominio\Portas;

use App\Estoque\Dominio\Movimentacao;

interface MovimentacaoRepositorio
{
    public function registrar(Movimentacao $movimentacao): void;
}
