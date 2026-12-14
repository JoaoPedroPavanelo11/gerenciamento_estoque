<?php

namespace App\Http\Controllers;

use App\Models\HistoricoProduto;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DocumentoPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        $emissao = now(HistoricoProduto::FUSO);

        $nomeArquivo = Str::slug($dados['nome_arquivo'] ?? '') ?: 'relatorio-estoque-' . $emissao->format('d-m-Y');

        $pdf = Pdf::loadView('relatorio.pdf', [
            'produtos' => $produtos,
            'totalProdutos' => $produtos->count(),
            'totalUnidades' => $produtos->sum('quantidade'),
            'emissao' => $emissao->locale('pt_BR'),
            'titulo' => $dados['titulo'] ?? 'Relatório de Estoque',
            'cliente' => $dados['cliente'] ?? null,
            'observacao' => $dados['observacao'] ?? null,
            'empresa' => $request->user()->nome,
        ])->setPaper('a4');

        $this->numerarPaginas($pdf);

        return $pdf->download($nomeArquivo . '.pdf');
    }

    // "Página X de Y" no canto inferior direito. Só dá para saber o total de páginas depois de montar o PDF
    private function numerarPaginas(DocumentoPdf $pdf): void
    {
        $pdf->render();

        $canvas = $pdf->getCanvas();
        $fonte = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans');
        $texto = 'Página {PAGE_NUM} de {PAGE_COUNT}';
        $largura = $pdf->getDomPDF()->getFontMetrics()->getTextWidth('Página 0 de 0', $fonte, 6);

        $canvas->page_text($canvas->get_width() - 42 - $largura, $canvas->get_height() - 26, $texto, $fonte, 6, [0.6, 0.6, 0.6]);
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
