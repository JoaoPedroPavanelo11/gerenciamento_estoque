<?php

namespace App\Assistente\Aplicacao;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\ComandoDeProduto;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Portas\ComandoPendente;
use App\Assistente\Dominio\Portas\InterpretadorDeMensagem;

// Entende a mensagem e guarda o comando. Nada muda no estoque até o usuário confirmar
final class ProporComando
{
    public function __construct(
        private InterpretadorDeMensagem $interpretador,
        private IdentificarNomes $nomes,
        private ComandoPendente $pendente,
    ) {}

    public function executar(int $usuarioId, string $mensagem): string
    {
        $this->pendente->descartar();

        $comando = $this->interpretador->interpretar($mensagem);
        $this->conferirNomes($usuarioId, $comando);

        $this->pendente->guardar($comando);

        return $comando->descrever();
    }

    private function conferirNomes(int $usuarioId, Comando $comando): void
    {
        if ($comando instanceof ComandoDeProduto) {
            $this->nomes->produto($usuarioId, $comando->produto());
        }

        if ($comando instanceof Cadastro) {
            $this->nomes->garantirNomeLivre($usuarioId, $comando->nome);
            $this->nomes->categoria($comando->categoria);
        }
    }
}
