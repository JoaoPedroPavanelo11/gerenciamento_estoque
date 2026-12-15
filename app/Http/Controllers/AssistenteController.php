<?php

namespace App\Http\Controllers;

use App\Assistente\Aplicacao\CancelarComando;
use App\Assistente\Aplicacao\ConfirmarComando;
use App\Assistente\Aplicacao\ProporComando;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// O chat da lateral do estoque. As respostas são JSON, lidas pelo assistente.js
class AssistenteController extends Controller
{
    public function mensagem(Request $request, ProporComando $propor): JsonResponse
    {
        $dados = $request->validate(
            ['mensagem' => 'required|string|max:500'],
            [
                'mensagem.required' => 'Escreva o que você quer fazer.',
                'mensagem.max' => 'A mensagem pode ter no máximo 500 caracteres.',
            ]
        );

        return $this->responder(fn () => $propor->executar($request->user()->id, $dados['mensagem']), aguardaConfirmacao: true);
    }

    public function confirmar(Request $request, ConfirmarComando $confirmar): JsonResponse
    {
        return $this->responder(fn () => $confirmar->executar($request->user()->id), alterouEstoque: true);
    }

    public function cancelar(CancelarComando $cancelar): JsonResponse
    {
        return $this->responder(fn () => $cancelar->executar());
    }

    // Erro de regra (produto não encontrado, saldo insuficiente...) vira uma resposta normal do chat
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
