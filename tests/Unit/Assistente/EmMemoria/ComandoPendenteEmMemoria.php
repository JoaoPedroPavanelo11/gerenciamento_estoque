<?php

namespace Tests\Unit\Assistente\EmMemoria;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\Portas\ComandoPendente;

class ComandoPendenteEmMemoria implements ComandoPendente
{
    public ?Comando $comando = null;

    public function guardar(Comando $comando): void
    {
        $this->comando = $comando;
    }

    public function pegar(): ?Comando
    {
        return $this->comando;
    }

    public function descartar(): void
    {
        $this->comando = null;
    }
}
