<?php

namespace Tests\Unit\Estoque\EmMemoria;

use App\Estoque\Dominio\Portas\Transacao;

class TransacaoImediata implements Transacao
{
    public function executar(callable $operacao): mixed
    {
        return $operacao();
    }
}
