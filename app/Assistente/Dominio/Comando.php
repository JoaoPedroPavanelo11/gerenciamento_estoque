<?php

namespace App\Assistente\Dominio;

interface Comando
{
    // Frase mostrada ao usuário antes de ele confirmar
    public function descrever(): string;
}
