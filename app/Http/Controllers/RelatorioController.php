<?php

namespace App\Http\Controllers;

use App\Jobs\GerarRelatorioPdf;
use App\Models\HistoricoProduto;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RelatorioController extends Controller
{
    private const SESSAO = 'relatorio';

    public function index(Request $request)
    {
        $emEstoque = $request->user()->produtos()
            ->where('quantidade', '>', 0)
            ->orderBy('nome')
            ->get();

        $selecionados = $this->selecionados($request);

        return view('relatorio.index', [
            'emEstoque' => $emEstoque,
            'selecionados' => $selecionados,
            'idsSelecionados' => $selecionados->pluck('id')->all(),
            'totalUnidades' => $selecionados->sum('quantidade'),
            'relatorios' => $request->user()->relatorios()->latest('id')->limit(5)->get(),
        ]);
    }

    public function adicionar(Request $request, int $id)
    {
        $produto = $request->user()->produtos()->findOrFail($id);

        if ($produto->quantidade <= 0) {
            return back()->withErrors(['relatorio' => "\"{$produto->nome}\" está sem estoque e não pode entrar no relatório."]);
        }

        if (in_array($produto->id, $this->ids($request))) {
            return back()->withErrors(['relatorio' => "\"{$produto->nome}\" já está no relatório. Não é possível adicionar o mesmo produto duas vezes."]);
        }

        $request->session()->put(self::SESSAO, [...$this->ids($request), $produto->id]);

        return back()->with('msg', "\"{$produto->nome}\" adicionado ao relatório.");
    }

    public function remover(Request $request, int $id)
    {
        $ids = array_values(array_diff($this->ids($request), [$id]));

        $request->session()->put(self::SESSAO, $ids);

        return back();
    }

    public function limpar(Request $request)
    {
        $request->session()->forget(self::SESSAO);

        return back()->with('msg', 'Relatório limpo.');
    }

    public function gerar(Request $request)
    {
        $dados = $request->validate(
            [
                'nome_arquivo' => 'nullable|string|max:60',
                'cliente' => 'nullable|string|max:80',
                'titulo' => 'nullable|string|max:80',
                'observacao' => 'nullable|string|max:300',
            ],
            [
                'nome_arquivo.max' => 'O nome do arquivo pode ter no máximo 60 caracteres.',
                'cliente.max' => 'O nome do cliente pode ter no máximo 80 caracteres.',
                'titulo.max' => 'O título pode ter no máximo 80 caracteres.',
                'observacao.max' => 'A observação pode ter no máximo 300 caracteres.',
            ]
        );

        // Busca de novo no banco: produto excluído some e a quantidade é sempre a atual
        $produtos = $this->selecionados($request);

        if ($produtos->isEmpty()) {
            return back()->withErrors(['relatorio' => 'Adicione pelo menos um produto com estoque antes de gerar o PDF.']);
        }

        $relatorio = $request->user()->relatorios()->create([
            'nome_arquivo' => Str::slug($dados['nome_arquivo'] ?? '') ?: 'relatorio-estoque-'.now(HistoricoProduto::FUSO)->format('d-m-Y'),
            'titulo' => $dados['titulo'] ?? 'Relatório de Estoque',
            'cliente' => $dados['cliente'] ?? null,
            'observacao' => $dados['observacao'] ?? null,
            'itens' => $produtos->pluck('id')->all(),
        ]);

        GerarRelatorioPdf::dispatch($relatorio);

        return back()->with('msg', 'Seu PDF está sendo gerado. Ele aparece em "Relatórios gerados" assim que ficar pronto.');
    }

    public function baixar(Request $request, int $id)
    {
        $relatorio = $request->user()->relatorios()->findOrFail($id);

        abort_unless($relatorio->estaPronto() && Storage::exists($relatorio->caminho), 404);

        return Storage::download($relatorio->caminho, $relatorio->nome_arquivo.'.pdf');
    }

    // A tela pergunta de tempos em tempos se o PDF já ficou pronto
    public function status(Request $request, int $id)
    {
        $relatorio = $request->user()->relatorios()->findOrFail($id);

        return response()->json(['status' => $relatorio->status]);
    }

    private function ids(Request $request): array
    {
        return array_map('intval', $request->session()->get(self::SESSAO, []));
    }

    // Produtos escolhidos que ainda existem, são do usuário e têm estoque, na ordem em que foram adicionados
    private function selecionados(Request $request): Collection
    {
        $ids = $this->ids($request);

        if (empty($ids)) {
            return collect();
        }

        $produtos = $request->user()->produtos()
            ->whereIn('id', $ids)
            ->where('quantidade', '>', 0)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->filter(fn (int $id) => $produtos->has($id))
            ->map(fn (int $id) => $produtos[$id])
            ->values();
    }
}
