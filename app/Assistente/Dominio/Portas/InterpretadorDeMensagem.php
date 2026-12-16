<?php

namespace App\Assistente\Dominio\Portas;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\MensagemNaoEntendida;

interface InterpretadorDeMensagem
{
    /** @throws MensagemNaoEntendida */
    public function interpretar(string $mensagem): Comando;
}
