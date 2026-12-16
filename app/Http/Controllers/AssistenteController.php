<?php

namespace App\Http\Controllers;

use App\Assistente\Aplicacao\CancelarComando;
use App\Assistente\Aplicacao\ConfirmarComando;
use App\Assistente\Aplicacao\ListarOpcoes;
use App\Assistente\Aplicacao\ProporComando;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// O assistente da lateral do estoque. As respostas são JSON, lidas pelo assistente.js
class AssistenteController extends Controller
{
    public function opcoes(Request $request, ListarOpcoes $opcoes): JsonResponse
    {
        return response()->json($opcoes->executar($request->user()->id));
    }

    public function propor(Request $request, ProporComando $propor): JsonResponse
    {
        $dados = $this->validar($request);
        $usuarioId = $request->user()->id;

        return $this->responder(fn () => match ($dados['acao']) {
            'entrada' => $propor->entrada($usuarioId, $dados['produto_id'], $dados['quantidade'], $dados['valor'] ?? null),
            'saida' => $propor->saida($usuarioId, $dados['produto_id'], $dados['quantidade'], $dados['valor'] ?? null),
            'ajuste' => $propor->ajuste($usuarioId, $dados['produto_id'], $dados['quantidade']),
            'exclusao' => $propor->exclusao($usuarioId, $dados['produto_id']),
            'cadastro' => $propor->cadastro($usuarioId, $dados['nome'], $dados['quantidade'], $dados['preco'], $dados['custo'], $dados['categoria_id']),
            'edicao' => $propor->edicao($usuarioId, $dados['produto_id'], $dados['nome'], $dados['preco'], $dados['categoria_id'], $dados['descricao'] ?? null),
        }, aguardaConfirmacao: true);
    }

    public function confirmar(Request $request, ConfirmarComando $confirmar): JsonResponse
    {
        return $this->responder(fn () => $confirmar->executar($request->user()->id), alterouEstoque: true);
    }

    public function cancelar(CancelarComando $cancelar): JsonResponse
    {
        return $this->responder(fn () => $cancelar->executar());
    }

    // Cada ação usa só os seus campos: o exclude_* tira os outros da validação
    private function validar(Request $request): array
    {
        $quantidadeMinima = in_array($request->input('acao'), ['entrada', 'saida']) ? 1 : 0;

        return $request->validate(
            [
                'acao' => 'required|in:entrada,saida,ajuste,exclusao,cadastro,edicao',
                'produto_id' => 'exclude_if:acao,cadastro|required|integer',
                'quantidade' => "exclude_if:acao,exclusao,edicao|required|integer|min:{$quantidadeMinima}|max:9999999",
                'valor' => 'exclude_unless:acao,entrada,saida|nullable|numeric|min:0',
                'nome' => 'exclude_unless:acao,cadastro,edicao|required|string|max:255',
                'preco' => 'exclude_unless:acao,cadastro,edicao|required|numeric|min:0',
                'custo' => 'exclude_unless:acao,cadastro|required|numeric|min:0',
                'categoria_id' => 'exclude_unless:acao,cadastro,edicao|required|integer',
                'descricao' => 'exclude_unless:acao,edicao|nullable|string|max:1000',
            ],
            [
                'acao.required' => 'Escolha o que você quer fazer.',
                'acao.in' => 'Escolha o que você quer fazer.',
                'produto_id.required' => 'Escolha o produto.',
                'produto_id.integer' => 'Escolha um produto da lista.',
                'quantidade.required' => 'Informe a quantidade.',
                'quantidade.integer' => 'A quantidade precisa ser um número inteiro.',
                'quantidade.min' => $quantidadeMinima === 1 ? 'A quantidade precisa ser maior que zero.' : 'A quantidade não pode ser negativa.',
                'quantidade.max' => 'A quantidade é grande demais.',
                'valor.numeric' => 'O valor precisa ser um número (ex: 10,50).',
                'valor.min' => 'O valor não pode ser negativo.',
                'nome.required' => 'Informe o nome do produto.',
                'nome.max' => 'O nome pode ter no máximo 255 caracteres.',
                'preco.required' => 'Informe o preço.',
                'preco.numeric' => 'O preço precisa ser um número (ex: 10,50).',
                'preco.min' => 'O preço não pode ser negativo.',
                'custo.required' => 'Informe quanto você pagou por unidade.',
                'custo.numeric' => 'O custo precisa ser um número (ex: 10,50).',
                'custo.min' => 'O custo não pode ser negativo.',
                'categoria_id.required' => 'Escolha a categoria.',
                'categoria_id.integer' => 'Escolha uma categoria da lista.',
                'descricao.max' => 'A descrição pode ter no máximo 1000 caracteres.',
            ]
        );
    }

    // Erro de regra (produto não encontrado, saldo insuficiente...) vira uma resposta normal do assistente
    private function responder(callable $acao, bool $aguardaConfirmacao = false, bool $alterouEstoque = false): JsonResponse
    {
        try {
            $resposta = $acao();
        } catch (\DomainException|\InvalidArgumentException $erro) {
            return response()->json(['resposta' => $erro->getMessage(), 'erro' => true, 'aguardaConfirmacao' => false, 'alterouEstoque' => false]);
        }

        return response()->json([
            'resposta' => $resposta,
            'erro' => false,
            'aguardaConfirmacao' => $aguardaConfirmacao,
            'alterouEstoque' => $alterouEstoque,
        ]);
    }
}
