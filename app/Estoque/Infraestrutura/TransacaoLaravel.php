<?php

namespace App\Estoque\Infraestrutura;

use App\Estoque\Dominio\Portas\Transacao;
use Illuminate\Support\Facades\DB;

class TransacaoLaravel implements Transacao
{
    public function executar(callable $operacao): mixed
    {
        return DB::transaction($operacao);
    }
}
