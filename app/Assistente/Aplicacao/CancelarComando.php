<?php

namespace App\Assistente\Aplicacao;

use App\Assistente\Dominio\Portas\ComandoPendente;

final class CancelarComando
{
    public function __construct(
        private ComandoPendente $pendente,
    ) {}

    public function executar(): string
    {
        $this->pendente->descartar();

        return 'Tudo bem, nada foi alterado.';
    }
}
