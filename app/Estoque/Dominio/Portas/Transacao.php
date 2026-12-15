<?php

namespace App\Estoque\Dominio\Portas;

interface Transacao
{
    /**
     * @template T
     *
     * @param  callable(): T  $operacao
     * @return T
     */
    public function executar(callable $operacao): mixed;
}
