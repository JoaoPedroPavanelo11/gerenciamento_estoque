<?php

namespace App\Assistente\Dominio\Portas;

use App\Assistente\Dominio\Comando;

// O comando que espera o usuário clicar em Confirmar ou Cancelar
interface ComandoPendente
{
    public function guardar(Comando $comando): void;

    public function pegar(): ?Comando;

    public function descartar(): void;
}
