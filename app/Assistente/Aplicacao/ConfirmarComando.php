<?php

namespace App\Assistente\Aplicacao;

use App\Assistente\Dominio\Comandos\Ajuste;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\Comandos\Exclusao;
use App\Assistente\Dominio\Comandos\Saida;
use App\Assistente\Dominio\NadaParaConfirmar;
use App\Assistente\Dominio\Portas\ComandoPendente;
use App\Estoque\Aplicacao\AjustarEstoque;
use App\Estoque\Aplicacao\CadastrarProduto;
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
        private ExcluirProduto $excluirProduto,
    ) {}

    public function executar(int $usuarioId): string
    {
        $comando = $this->pendente->pegar()
            ?? throw new NadaParaConfirmar('Não há nenhuma ação esperando confirmação.');

        $this->pendente->descartar();

        return match (true) {
            $comando instanceof Entrada => $this->entrada($usuarioId, $comando),
            $comando instanceof Saida => $this->saida($usuarioId, $comando),
            $comando instanceof Ajuste => $this->ajuste($usuarioId, $comando),
            $comando instanceof Cadastro => $this->cadastro($usuarioId, $comando),
            $comando instanceof Exclusao => $this->exclusao($usuarioId, $comando),
        };
    }

    private function entrada(int $usuarioId, Entrada $comando): string
    {
        $movimentacao = $this->registrarEntrada->executar(
            $this->nomes->produto($usuarioId, $comando->produto),
            $comando->quantidade,
            Motivo::Compra,
            $comando->custoUnitario,
            self::OBSERVACAO,
        );

        return "Entrada registrada. Agora há {$movimentacao->saldoPosterior} un. de {$movimentacao->produtoNome}.";
    }

    private function saida(int $usuarioId, Saida $comando): string
    {
        $movimentacao = $this->registrarSaida->executar(
            $this->nomes->produto($usuarioId, $comando->produto),
            $comando->quantidade,
            Motivo::Venda,
            $comando->valorUnitario,
            self::OBSERVACAO,
        );

        return "Saída registrada. Agora há {$movimentacao->saldoPosterior} un. de {$movimentacao->produtoNome}.";
    }

    private function ajuste(int $usuarioId, Ajuste $comando): string
    {
        $movimentacao = $this->ajustarEstoque->executar(
            $this->nomes->produto($usuarioId, $comando->produto),
            $comando->saldoContado,
            self::OBSERVACAO,
        );

        if ($movimentacao === null) {
            return "O estoque de {$comando->produto} já estava em {$comando->saldoContado} un. Nada mudou.";
        }

        return "Estoque ajustado. Agora há {$movimentacao->saldoPosterior} un. de {$movimentacao->produtoNome}.";
    }

    private function cadastro(int $usuarioId, Cadastro $comando): string
    {
        $this->nomes->garantirNomeLivre($usuarioId, $comando->nome);

        $produto = $this->cadastrarProduto->executar(
            usuarioId: $usuarioId,
            nome: $comando->nome,
            preco: $comando->preco,
            categoriaId: $this->nomes->categoria($comando->categoria),
            descricao: null,
            quantidade: $comando->quantidade,
            custo: $comando->custo,
        );

        return "{$produto->nome()} cadastrado com {$produto->quantidade()} un.";
    }

    private function exclusao(int $usuarioId, Exclusao $comando): string
    {
        $this->excluirProduto->executar($this->nomes->produto($usuarioId, $comando->produto));

        return "{$comando->produto} foi para a lixeira.";
    }
}
