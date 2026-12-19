<?php

namespace App\Jobs;

use App\Models\HistoricoProduto;
use App\Models\Relatorio;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DocumentoPdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GerarRelatorioPdf implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public Relatorio $relatorio) {}

    public function handle(): void
    {
        $produtos = $this->produtosEmEstoque();
        $emissao = $this->relatorio->created_at->timezone(HistoricoProduto::FUSO);

        $pdf = Pdf::loadView('relatorio.pdf', [
            'produtos' => $produtos,
            'totalProdutos' => $produtos->count(),
            'totalUnidades' => $produtos->sum('quantidade'),
            'emissao' => $emissao->locale('pt_BR'),
            'titulo' => $this->relatorio->titulo,
            'cliente' => $this->relatorio->cliente,
            'observacao' => $this->relatorio->observacao,
            'empresa' => $this->relatorio->usuario->nome,
        ])->setPaper('a4');

        $this->numerarPaginas($pdf);

        $caminho = "relatorios/{$this->relatorio->id}.pdf";
        Storage::put($caminho, $pdf->output());

        $this->relatorio->status = Relatorio::PRONTO;
        $this->relatorio->caminho = $caminho;
        $this->relatorio->save();
    }

    public function failed(?Throwable $erro): void
    {
        $this->relatorio->status = Relatorio::FALHOU;
        $this->relatorio->save();
    }

    // Busca de novo no banco: entre o pedido e a geração o produto pode ter sido vendido ou excluído
    private function produtosEmEstoque(): Collection
    {
        $ids = $this->relatorio->itens;

        $produtos = $this->relatorio->usuario->produtos()
            ->whereIn('id', $ids)
            ->where('quantidade', '>', 0)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->filter(fn (int $id) => $produtos->has($id))
            ->map(fn (int $id) => $produtos[$id])
            ->values();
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
}
