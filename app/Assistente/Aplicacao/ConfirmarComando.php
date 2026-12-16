<?php

namespace App\Assistente\Aplicacao;

use App\Assistente\Dominio\Comandos\Ajuste;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Edicao;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\Comandos\Exclusao;
use App\Assistente\Dominio\Comandos\Saida;
use App\Assistente\Dominio\NadaParaConfirmar;
use App\Assistente\Dominio\Portas\ComandoPendente;
use App\Estoque\Aplicacao\AjustarEstoque;
use App\Estoque\Aplicacao\CadastrarProduto;
use App\Estoque\Aplicacao\EditarProduto;
use App\Estoque\Aplicacao\ExcluirProduto;
use App\Estoque\Aplicacao\RegistrarEntrada;
use App\Estoque\Aplicacao\RegistrarSaida;
use App\Estoque\Dominio\Motivo;

// Executa o comando confirmado usando os mesmos casos de uso das telas do estoque
final class ConfirmarComando
{
    public const OBSERVACAO = 'Registrado pelo assistente';

    public function __construct(
        private ComandoPendente $pendente,
        private IdentificarNomes $nomes,
        private RegistrarEntrada $registrarEntrada,
        private RegistrarSaida $registrarSaida,
        private AjustarEstoque $ajustarEstoque,
        private CadastrarProduto $cadastrarProduto,
        private EditarProduto $editarProduto,
        private ExcluirProduto $excluirProduto,
    ) {}

    public function executar(int $usuarioId): string
    {
        $comando = $this->pendente->pegar()
            ?? throw new NadaParaConfirmar('Não há nenhuma ação esperando confirmação.');

        $this->pendente->descartar();

        return match (true) {
            $comando instanceof Entrada => $this->entrada($comando),
            $comando instanceof Saida => $this->saida($comando),
            $comando instanceof Ajuste => $this->ajuste($comando),
            $comando instanceof Cadastro => $this->cadastro($usuarioId, $comando),
            $comando instanceof Edicao => $this->edicao($usuarioId, $comando),
            $comando instanceof Exclusao => $this->exclusao($comando),
        };
    }

    private function entrada(Entrada $comando): string
    {
        $movimentacao = $this->registrarEntrada->executar(
            $comando->produtoId,
            $comando->quantidade,
            Motivo::Compra,
            $comando->custoUnitario,
            self::OBSERVACAO,
        );

        return "Entrada registrada. Agora há {$movimentacao->saldoPosterior} un. de {$movimentacao->produtoNome}.";
    }

    private function saida(Saida $comando): string
    {
        $movimentacao = $this->registrarSaida->executar(
            $comando->produtoId,
            $comando->quantidade,
            Motivo::Venda,
            $comando->valorUnitario,
            self::OBSERVACAO,
        );

        return "Saída registrada. Agora há {$movimentacao->saldoPosterior} un. de {$movimentacao->produtoNome}.";
    }

    private function ajuste(Ajuste $comando): string
    {
        $movimentacao = $this->ajustarEstoque->executar($comando->produtoId, $comando->saldoContado, self::OBSERVACAO);

        if ($movimentacao === null) {
            return "O estoque de {$comando->produto} já estava em {$comando->saldoContado} un. Nada mudou.";
        }

        return "Estoque ajustado. Agora há {$movimentacao->saldoPosterior} un. de {$movimentacao->produtoNome}.";
    }

    private function cadastro(int $usuarioId, Cadastro $comando): string
    {
        // Confere de novo: o nome pode ter sido usado em outra aba depois da proposta
        $this->nomes->garantirNomeLivre($usuarioId, $comando->nome);

        $produto = $this->cadastrarProduto->executar(
            usuarioId: $usuarioId,
            nome: $comando->nome,
            preco: $comando->preco,
            categoriaId: $comando->categoriaId,
            descricao: null,
            quantidade: $comando->quantidade,
            custo: $comando->custo,
        );

        return "{$produto->nome()} cadastrado com {$produto->quantidade()} un.";
    }

    private function edicao(int $usuarioId, Edicao $comando): string
    {
        $this->nomes->garantirNomeLivreAoRenomear($usuarioId, $comando->produto, $comando->nome);

        $produto = $this->editarProduto->executar(
            $comando->produtoId,
            $comando->nome,
            $comando->preco,
            $comando->categoriaId,
            $comando->descricao,
        );

        return "{$produto->nome()} foi atualizado.";
    }

    private function exclusao(Exclusao $comando): string
    {
        $this->excluirProduto->executar($comando->produtoId);

        return "{$comando->produto} foi excluído.";
    }
}
