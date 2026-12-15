<?php

namespace App\Http\Controllers;

use App\Estoque\Aplicacao\AjustarEstoque;
use App\Estoque\Aplicacao\RegistrarEntrada;
use App\Estoque\Aplicacao\RegistrarSaida;
use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\SaldoInsuficiente;
use App\Models\Movimentacao;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MovimentacaoController extends Controller
{
    // Tela do produto: saldo, formulário de entrada/saída/ajuste e o extrato
    public function index(Request $request, int $id)
    {
        $produto = $request->user()->produtos()->findOrFail($id);

        $extrato = $produto->movimentacoes()->orderByDesc('id')->paginate(15);

        // Lucro de todas as saídas que tiveram valor de venda informado
        $lucroTotal = $produto->movimentacoes()
            ->where('tipo', Movimentacao::SAIDA)
            ->whereNotNull('valor_unitario')
            ->get()
            ->sum(fn (Movimentacao $movimentacao) => $movimentacao->lucro());

        return view('movimentacoes.index', [
            'produto' => $produto,
            'extrato' => $extrato,
            'lucroTotal' => $lucroTotal,
            'motivosEntrada' => Movimentacao::motivosManuais(Movimentacao::ENTRADA),
            'motivosSaida' => Movimentacao::motivosManuais(Movimentacao::SAIDA),
        ]);
    }

    public function store(Request $request, int $id, RegistrarEntrada $entrada, RegistrarSaida $saida, AjustarEstoque $ajuste)
    {
        $produto = $request->user()->produtos()->findOrFail($id);

        $dados = $this->validar($request);
        $quantidade = (int) $dados['quantidade'];
        $observacao = $dados['observacao'] ?? null;

        try {
            $movimentacao = match ($dados['tipo']) {
                'entrada' => $entrada->executar($produto->id, $quantidade, Motivo::from($dados['motivo']), $this->numeroOuNulo($dados['custo_unitario'] ?? null), $observacao),
                'saida' => $saida->executar($produto->id, $quantidade, Motivo::from($dados['motivo']), $this->numeroOuNulo($dados['valor_unitario'] ?? null), $observacao),
                'ajuste' => $ajuste->executar($produto->id, $quantidade, $observacao),
            };
        } catch (SaldoInsuficiente|\InvalidArgumentException $erro) {
            throw ValidationException::withMessages(['quantidade' => $erro->getMessage()]);
        }

        $mensagem = $movimentacao
            ? 'Movimentação registrada. Saldo atual: '.$movimentacao->saldoPosterior.' un.'
            : 'O saldo contado já é igual ao do sistema, nada foi alterado.';

        return redirect("/produtos/{$produto->id}/movimentacoes")->with('msg', $mensagem);
    }

    private function validar(Request $request): array
    {
        $request->merge([
            'custo_unitario' => $this->precoParaNumero($request->input('custo_unitario')),
            'valor_unitario' => $this->precoParaNumero($request->input('valor_unitario')),
        ]);

        $tipo = $request->input('tipo');

        // Entrada e saída usam motivos diferentes. No ajuste o motivo é sempre "ajuste"
        $motivosValidos = match ($tipo) {
            'entrada' => array_keys(Movimentacao::motivosManuais(Movimentacao::ENTRADA)),
            'saida' => array_keys(Movimentacao::motivosManuais(Movimentacao::SAIDA)),
            default => [],
        };

        return $request->validate(
            [
                'tipo' => ['required', Rule::in(['entrada', 'saida', 'ajuste'])],
                // No ajuste a quantidade é o total contado na prateleira, então pode ser 0
                'quantidade' => ['required', 'integer', $tipo === 'ajuste' ? 'min:0' : 'min:1', 'max:1000000'],
                'motivo' => [Rule::requiredIf($tipo !== 'ajuste'), 'nullable', Rule::in($motivosValidos)],
                'custo_unitario' => ['nullable', 'numeric', 'min:0'],
                'valor_unitario' => ['nullable', 'numeric', 'min:0'],
                'observacao' => ['nullable', 'string', 'max:255'],
            ],
            [
                'tipo.required' => 'Escolha entrada, saída ou ajuste.',
                'quantidade.required' => 'Informe a quantidade.',
                'quantidade.integer' => 'A quantidade precisa ser um número inteiro.',
                'quantidade.min' => $tipo === 'ajuste' ? 'O saldo contado não pode ser negativo.' : 'A quantidade precisa ser maior que zero.',
                'motivo.required' => 'Escolha o motivo.',
                'motivo.in' => 'Motivo inválido.',
                'custo_unitario.numeric' => 'O custo precisa ser um valor válido (ex: 10,50).',
                'valor_unitario.numeric' => 'O valor de venda precisa ser um valor válido (ex: 10,50).',
                'observacao.max' => 'A observação pode ter no máximo 255 caracteres.',
            ]
        );
    }

    private function numeroOuNulo(mixed $valor): ?float
    {
        return $valor === null || $valor === '' ? null : (float) $valor;
    }
}
