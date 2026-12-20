<?php

namespace App\Http\Controllers\Api;

use App\Estoque\Aplicacao\RegistrarEntrada;
use App\Estoque\Aplicacao\RegistrarSaida;
use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\SaldoInsuficiente;
use App\Http\Controllers\Controller;
use App\Models\Movimentacao;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Mesmos casos de uso da tela: a regra de saldo e de custo médio continua num lugar só
class MovimentacaoController extends Controller
{
    public function store(Request $request, int $id, RegistrarEntrada $entrada, RegistrarSaida $saida)
    {
        $produto = $request->user()->produtos()->findOrFail($id);

        $tipo = $request->input('tipo');

        $dados = $request->validate([
            'tipo' => ['required', Rule::in([Movimentacao::ENTRADA, Movimentacao::SAIDA])],
            'quantidade' => 'required|integer|min:1|max:1000000',
            'motivo' => ['required', Rule::in(array_keys(Movimentacao::motivosManuais($tipo === Movimentacao::SAIDA ? Movimentacao::SAIDA : Movimentacao::ENTRADA)))],
            'valor_unitario' => 'nullable|numeric|min:0',
            'observacao' => 'nullable|string|max:255',
        ]);

        $valor = isset($dados['valor_unitario']) ? (float) $dados['valor_unitario'] : null;
        $observacao = $dados['observacao'] ?? 'Registrado pela API';
        $motivo = Motivo::from($dados['motivo']);

        try {
            $movimentacao = $tipo === Movimentacao::ENTRADA
                ? $entrada->executar($produto->id, (int) $dados['quantidade'], $motivo, $valor, $observacao)
                : $saida->executar($produto->id, (int) $dados['quantidade'], $motivo, $valor, $observacao);
        } catch (SaldoInsuficiente $erro) {
            throw ValidationException::withMessages(['quantidade' => $erro->getMessage()]);
        }

        return response()->json([
            'produto_id' => $movimentacao->produtoId,
            'tipo' => $movimentacao->tipo->value,
            'motivo' => $movimentacao->motivo->value,
            'quantidade' => $movimentacao->quantidade,
            'saldo_anterior' => $movimentacao->saldoAnterior,
            'saldo_atual' => $movimentacao->saldoPosterior,
        ], 201);
    }
}
