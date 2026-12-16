<?php

namespace App\Assistente\Aplicacao;

use App\Assistente\Dominio\Comando;
use App\Assistente\Dominio\Comandos\Ajuste;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Edicao;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\Comandos\Exclusao;
use App\Assistente\Dominio\Comandos\Saida;
use App\Assistente\Dominio\Portas\ComandoPendente;

// Monta o comando com as respostas do usuário e guarda. Nada muda no estoque até ele confirmar
final class ProporComando
{
    public function __construct(
        private IdentificarNomes $nomes,
        private ComandoPendente $pendente,
    ) {}

    public function entrada(int $usuarioId, int $produtoId, int $quantidade, ?float $custoUnitario): string
    {
        return $this->guardar(fn () => new Entrada($produtoId, $this->nomes->produto($usuarioId, $produtoId), $quantidade, $custoUnitario));
    }

    public function saida(int $usuarioId, int $produtoId, int $quantidade, ?float $valorUnitario): string
    {
        return $this->guardar(fn () => new Saida($produtoId, $this->nomes->produto($usuarioId, $produtoId), $quantidade, $valorUnitario));
    }

    public function ajuste(int $usuarioId, int $produtoId, int $saldoContado): string
    {
        return $this->guardar(fn () => new Ajuste($produtoId, $this->nomes->produto($usuarioId, $produtoId), $saldoContado));
    }

    public function exclusao(int $usuarioId, int $produtoId): string
    {
        return $this->guardar(fn () => new Exclusao($produtoId, $this->nomes->produto($usuarioId, $produtoId)));
    }

    public function cadastro(int $usuarioId, string $nome, int $quantidade, float $preco, float $custo, int $categoriaId): string
    {
        return $this->guardar(function () use ($usuarioId, $nome, $quantidade, $preco, $custo, $categoriaId) {
            $this->nomes->garantirNomeLivre($usuarioId, $nome);

            return new Cadastro($nome, $quantidade, $preco, $custo, $categoriaId, $this->nomes->categoria($categoriaId));
        });
    }

    public function edicao(int $usuarioId, int $produtoId, string $nome, float $preco, int $categoriaId, ?string $descricao): string
    {
        return $this->guardar(function () use ($usuarioId, $produtoId, $nome, $preco, $categoriaId, $descricao) {
            $nomeAtual = $this->nomes->produto($usuarioId, $produtoId);
            $this->nomes->garantirNomeLivreAoRenomear($usuarioId, $nomeAtual, $nome);

            return new Edicao($produtoId, $nomeAtual, $nome, $preco, $categoriaId, $this->nomes->categoria($categoriaId), $descricao);
        });
    }

    // Descarta a proposta anterior antes, para um erro não deixar ela esperando confirmação
    private function guardar(callable $montarComando): string
    {
        $this->pendente->descartar();

        /** @var Comando $comando */
        $comando = $montarComando();
        $this->pendente->guardar($comando);

        return $comando->descrever();
    }
}
