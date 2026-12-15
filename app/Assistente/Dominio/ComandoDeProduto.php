<?php

namespace App\Assistente\Dominio;

// Comando que mexe num produto que já existe, informado pelo nome
interface ComandoDeProduto extends Comando
{
    public function produto(): string;
}
